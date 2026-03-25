<?php
include_once(__DIR__ . '/site-data.php');

function pharmacy_get_medicines($search = '')
{
    site_ensure_front_tables();

    $search = trim((string) $search);
    $sql = "SELECT id, name, price, stock, category, description
            FROM medicines
            WHERE status = 'active'";
    $params = array();

    if ($search !== '') {
        $sql .= " AND name LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY name ASC";

    try {
        $stmt = hms_pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $exception) {
        site_repair_front_table('medicines');
        site_seed_medicines();

        $stmt = hms_pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}

function pharmacy_get_medicine_by_id($medicineId)
{
    site_ensure_front_tables();

    $stmt = hms_pdo()->prepare(
        "SELECT id, name, price, stock, category, description
         FROM medicines
         WHERE id = :medicine_id
           AND status = 'active'
         LIMIT 1"
    );
    $stmt->execute(array(':medicine_id' => (int) $medicineId));
    return $stmt->fetch();
}

function pharmacy_get_order_history()
{
    site_ensure_front_tables();

    $stmt = hms_pdo()->query(
        "SELECT po.id,
                po.orderNumber,
                po.totalAmount AS amount,
                po.status,
                po.paymentMethod,
                po.createdAt,
                COUNT(poi.id) AS itemCount
         FROM pharmacy_orders po
         LEFT JOIN pharmacy_order_items poi ON poi.orderId = po.id
         GROUP BY po.id, po.orderNumber, po.totalAmount, po.status, po.paymentMethod, po.createdAt
         ORDER BY po.id DESC
         LIMIT 5"
    );

    return $stmt->fetchAll();
}

function pharmacy_get_prescriptions($limit = 5)
{
    site_ensure_front_tables();

    $stmt = hms_pdo()->prepare(
        "SELECT pp.id,
                pp.patientName,
                pp.fileName AS name,
                pp.filePath AS path,
                pp.uploadedAt,
                COUNT(pm.id) AS medicineCount
         FROM pharmacy_prescriptions pp
         LEFT JOIN prescription_medicines pm ON pm.prescriptionId = pp.id
         GROUP BY pp.id, pp.patientName, pp.fileName, pp.filePath, pp.uploadedAt
         ORDER BY pp.id DESC
         LIMIT :limit_rows"
    );
    $stmt->bindValue(':limit_rows', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function pharmacy_save_prescription($patientName, $fileName, $filePath, $medicineRows = array())
{
    site_ensure_front_tables();

    $pdo = hms_pdo();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO pharmacy_prescriptions (patientName, fileName, filePath)
             VALUES (:patient_name, :file_name, :file_path)"
        );
        $stmt->execute(array(
            ':patient_name' => $patientName !== '' ? $patientName : 'Guest',
            ':file_name' => $fileName,
            ':file_path' => $filePath,
        ));

        $prescriptionId = (int) $pdo->lastInsertId();

        if ($medicineRows) {
            $medicineStmt = $pdo->prepare(
                "INSERT INTO prescription_medicines (prescriptionId, medicineName, dosage, timing)
                 VALUES (:prescription_id, :medicine_name, :dosage, :timing)"
            );

            foreach ($medicineRows as $row) {
                $medicineName = trim(isset($row['medicine_name']) ? (string) $row['medicine_name'] : '');
                $dosage = trim(isset($row['dosage']) ? (string) $row['dosage'] : '');
                $timing = trim(isset($row['timing']) ? (string) $row['timing'] : '');

                if ($medicineName === '' || $dosage === '' || $timing === '') {
                    continue;
                }

                $medicineStmt->execute(array(
                    ':prescription_id' => $prescriptionId,
                    ':medicine_name' => $medicineName,
                    ':dosage' => $dosage,
                    ':timing' => $timing,
                ));
            }
        }

        $pdo->commit();
        return $prescriptionId;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return false;
    }
}

function pharmacy_normalize_prescription_medicines($medicineNames, $dosages, $timings)
{
    $rows = array();
    $count = max(count((array) $medicineNames), count((array) $dosages), count((array) $timings));

    for ($index = 0; $index < $count; $index++) {
        $rows[] = array(
            'medicine_name' => isset($medicineNames[$index]) ? trim((string) $medicineNames[$index]) : '',
            'dosage' => isset($dosages[$index]) ? trim((string) $dosages[$index]) : '',
            'timing' => isset($timings[$index]) ? trim((string) $timings[$index]) : '',
        );
    }

    return array_values(array_filter($rows, function ($row) {
        return $row['medicine_name'] !== '' || $row['dosage'] !== '' || $row['timing'] !== '';
    }));
}

function pharmacy_get_cart_items()
{
    $cartItems = array();

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return $cartItems;
    }

    foreach ($_SESSION['cart'] as $medicineId) {
        $medicine = pharmacy_get_medicine_by_id($medicineId);
        if ($medicine) {
            $cartItems[] = $medicine;
        }
    }

    return $cartItems;
}

function pharmacy_get_cart_total($cartItems = null)
{
    $totalAmount = 0.0;
    $items = is_array($cartItems) ? $cartItems : pharmacy_get_cart_items();

    foreach ($items as $medicine) {
        $totalAmount += isset($medicine['price']) ? (float) $medicine['price'] : 0;
    }

    return $totalAmount;
}

function pharmacy_get_razorpay_config()
{
    $keyId = defined('RAZORPAY_KEY_ID') && RAZORPAY_KEY_ID !== ''
        ? trim((string) RAZORPAY_KEY_ID)
        : (getenv('RAZORPAY_KEY_ID') ? trim((string) getenv('RAZORPAY_KEY_ID')) : '');

    $keySecret = defined('RAZORPAY_KEY_SECRET') && RAZORPAY_KEY_SECRET !== ''
        ? trim((string) RAZORPAY_KEY_SECRET)
        : (getenv('RAZORPAY_KEY_SECRET') ? trim((string) getenv('RAZORPAY_KEY_SECRET')) : '');

    return array(
        'key_id' => $keyId,
        'key_secret' => $keySecret,
        'enabled' => $keyId !== '' && $keySecret !== '',
        'curl_enabled' => function_exists('curl_init'),
    );
}

function pharmacy_create_order_from_items($paymentMethod, $status, $cartItems)
{
    site_ensure_front_tables();

    if (!$cartItems) {
        return false;
    }

    $pdo = hms_pdo();
    $orderNumber = 'PHR-' . date('YmdHis') . '-' . mt_rand(100, 999);

    $pdo->beginTransaction();

    try {
        $orderStmt = $pdo->prepare(
            "INSERT INTO pharmacy_orders (orderNumber, customerName, totalAmount, paymentMethod, status)
             VALUES (:order_number, 'Guest', :total_amount, :payment_method, :status)"
        );
        $orderStmt->execute(array(
            ':order_number' => $orderNumber,
            ':total_amount' => number_format(pharmacy_get_cart_total($cartItems), 2, '.', ''),
            ':payment_method' => $paymentMethod,
            ':status' => $paymentMethod === 'Cash on Delivery' ? 'Pending' : 'Paid',
        ));

        $orderId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            "INSERT INTO pharmacy_order_items (orderId, medicineId, medicineName, price, quantity)
             VALUES (:order_id, :medicine_id, :medicine_name, :price, 1)"
        );

        foreach ($cartItems as $item) {
            $itemStmt->execute(array(
                ':order_id' => $orderId,
                ':medicine_id' => (int) $item['id'],
                ':medicine_name' => $item['name'],
                ':price' => $item['price'],
            ));
        }

        $pdo->commit();
        return $orderId;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return false;
    }
}

function pharmacy_create_order($paymentMethod = 'Cash on Delivery')
{
    $cartItems = pharmacy_get_cart_items();
    $status = $paymentMethod === 'Cash on Delivery' ? 'Pending' : 'Paid';
    $orderId = pharmacy_create_order_from_items($paymentMethod, $status, $cartItems);

    if ($orderId) {
        $_SESSION['cart'] = array();
    }

    return $orderId;
}

function pharmacy_create_payment_attempt($paymentMethod)
{
    site_ensure_front_tables();

    $cartItems = pharmacy_get_cart_items();
    if (!$cartItems) {
        return false;
    }

    $attemptToken = bin2hex(random_bytes(16));
    $amount = number_format(pharmacy_get_cart_total($cartItems), 2, '.', '');
    $cartSnapshot = json_encode(array_values($cartItems));

    $stmt = hms_pdo()->prepare(
        "INSERT INTO pharmacy_payment_attempts (attemptToken, paymentMethod, amount, cartSnapshot, status)
         VALUES (:attempt_token, :payment_method, :amount, :cart_snapshot, 'initiated')"
    );
    $stmt->execute(array(
        ':attempt_token' => $attemptToken,
        ':payment_method' => $paymentMethod,
        ':amount' => $amount,
        ':cart_snapshot' => $cartSnapshot,
    ));

    return array(
        'token' => $attemptToken,
        'amount' => (float) $amount,
        'items' => $cartItems,
    );
}

function pharmacy_get_payment_attempt($attemptToken)
{
    site_ensure_front_tables();

    $stmt = hms_pdo()->prepare(
        "SELECT *
         FROM pharmacy_payment_attempts
         WHERE attemptToken = :attempt_token
         LIMIT 1"
    );
    $stmt->execute(array(':attempt_token' => $attemptToken));
    return $stmt->fetch();
}

function pharmacy_mark_payment_attempt_failed($attemptToken, $reason)
{
    $stmt = hms_pdo()->prepare(
        "UPDATE pharmacy_payment_attempts
         SET status = 'failed',
             failureReason = :failure_reason,
             verifiedAt = NOW()
         WHERE attemptToken = :attempt_token
           AND status = 'initiated'"
    );
    $stmt->execute(array(
        ':failure_reason' => $reason,
        ':attempt_token' => $attemptToken,
    ));
}

function pharmacy_update_payment_attempt_gateway_order($attemptToken, $gatewayOrderId)
{
    $stmt = hms_pdo()->prepare(
        "UPDATE pharmacy_payment_attempts
         SET gatewayOrderId = :gateway_order_id
         WHERE attemptToken = :attempt_token
           AND status = 'initiated'"
    );
    $stmt->execute(array(
        ':gateway_order_id' => $gatewayOrderId,
        ':attempt_token' => $attemptToken,
    ));
}

function pharmacy_create_razorpay_order($attemptToken, $amount)
{
    $config = pharmacy_get_razorpay_config();
    if (!$config['enabled']) {
        return false;
    }

    if (!$config['curl_enabled']) {
        return array('error' => 'PHP cURL extension is not enabled in XAMPP.');
    }

    $payload = json_encode(array(
        'amount' => (int) round(((float) $amount) * 100),
        'currency' => 'INR',
        'receipt' => $attemptToken,
        'payment_capture' => 1,
    ));

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, $config['key_id'] . ':' . $config['key_secret']);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
    ));

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode < 200 || $httpCode >= 300 || !$response) {
        return array(
            'error' => $curlError !== '' ? $curlError : 'Razorpay order API returned an invalid response.',
            'http_code' => $httpCode,
        );
    }

    $data = json_decode($response, true);
    if (!is_array($data) || empty($data['id'])) {
        return array('error' => 'Unable to parse Razorpay order response.');
    }

    pharmacy_update_payment_attempt_gateway_order($attemptToken, $data['id']);
    return $data;
}

function pharmacy_verify_razorpay_signature($orderId, $paymentId, $signature)
{
    $config = pharmacy_get_razorpay_config();
    if (!$config['enabled']) {
        return false;
    }

    $generated = hash_hmac('sha256', $orderId . '|' . $paymentId, $config['key_secret']);
    return hash_equals($generated, $signature);
}

function pharmacy_complete_verified_payment($attemptToken, $gatewayOrderId, $gatewayPaymentId, $gatewaySignature)
{
    site_ensure_front_tables();

    $attempt = pharmacy_get_payment_attempt($attemptToken);
    if (!$attempt || $attempt['status'] !== 'initiated') {
        return false;
    }

    if (!empty($attempt['gatewayOrderId']) && $attempt['gatewayOrderId'] !== $gatewayOrderId) {
        pharmacy_mark_payment_attempt_failed($attemptToken, 'Gateway order mismatch.');
        return false;
    }

    $cartItems = json_decode((string) $attempt['cartSnapshot'], true);
    if (!is_array($cartItems) || !$cartItems) {
        pharmacy_mark_payment_attempt_failed($attemptToken, 'Cart snapshot missing.');
        return false;
    }

    $orderId = pharmacy_create_order_from_items($attempt['paymentMethod'], 'Paid', $cartItems);
    if (!$orderId) {
        pharmacy_mark_payment_attempt_failed($attemptToken, 'Order creation failed.');
        return false;
    }

    $stmt = hms_pdo()->prepare(
        "UPDATE pharmacy_payment_attempts
         SET status = 'success',
             gatewayOrderId = :gateway_order_id,
             gatewayPaymentId = :gateway_payment_id,
             gatewaySignature = :gateway_signature,
             orderId = :order_id,
             verifiedAt = NOW()
         WHERE attemptToken = :attempt_token
           AND status = 'initiated'"
    );
    $stmt->execute(array(
        ':gateway_order_id' => $gatewayOrderId,
        ':gateway_payment_id' => $gatewayPaymentId,
        ':gateway_signature' => $gatewaySignature,
        ':order_id' => $orderId,
        ':attempt_token' => $attemptToken,
    ));

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['cart'] = array();
        $_SESSION['verified_payment_token'] = $attemptToken;
    }

    return $orderId;
}
