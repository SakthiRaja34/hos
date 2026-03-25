<?php
include_once(__DIR__ . '/hms/include/config.php');

$GLOBALS['site_table_exists_cache'] = array();
$GLOBALS['site_column_exists_cache'] = array();

function site_table_exists($tableName)
{
    $cache = &$GLOBALS['site_table_exists_cache'];

    if (isset($cache[$tableName])) {
        return $cache[$tableName];
    }

    try {
        $stmt = hms_pdo()->prepare("SHOW TABLES LIKE :table_name");
        $stmt->execute(array(':table_name' => $tableName));
        $cache[$tableName] = (bool) $stmt->fetchColumn();
    } catch (Throwable $exception) {
        $cache[$tableName] = false;
    }

    return $cache[$tableName];
}

function site_column_exists($tableName, $columnName)
{
    $cache = &$GLOBALS['site_column_exists_cache'];
    $cacheKey = $tableName . '.' . $columnName;

    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    try {
        $stmt = hms_pdo()->prepare(
            "SELECT COUNT(*)
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = :schema_name
               AND TABLE_NAME = :table_name
               AND COLUMN_NAME = :column_name"
        );
        $stmt->execute(array(
            ':schema_name' => DB_NAME,
            ':table_name' => $tableName,
            ':column_name' => $columnName,
        ));
        $cache[$cacheKey] = ((int) $stmt->fetchColumn()) > 0;
    } catch (Throwable $exception) {
        $cache[$cacheKey] = false;
    }

    return $cache[$cacheKey];
}

function site_ensure_column($tableName, $columnName, $definition)
{
    if (site_column_exists($tableName, $columnName)) {
        return;
    }

    hms_pdo()->exec("ALTER TABLE `{$tableName}` ADD COLUMN `{$columnName}` {$definition}");
}

function site_reset_table_cache($tableName)
{
    unset($GLOBALS['site_table_exists_cache'][$tableName]);

    foreach (array_keys($GLOBALS['site_column_exists_cache']) as $cacheKey) {
        if (strpos($cacheKey, $tableName . '.') === 0) {
            unset($GLOBALS['site_column_exists_cache'][$cacheKey]);
        }
    }
}

function site_table_is_usable($tableName)
{
    try {
        hms_pdo()->query("SELECT 1 FROM `{$tableName}` LIMIT 1");
        return true;
    } catch (Throwable $exception) {
        return false;
    }
}

function site_recreate_table_if_broken($tableName, $createSql)
{
    $pdo = hms_pdo();

    if (!site_table_exists($tableName)) {
        $pdo->exec($createSql);
        return;
    }

    if (site_table_is_usable($tableName)) {
        return;
    }

    site_force_rebuild_table($tableName, $createSql);
}

function site_force_rebuild_table($tableName, $createSql)
{
    $pdo = hms_pdo();

    try {
        $pdo->exec("DROP TABLE IF EXISTS `{$tableName}`");
    } catch (Throwable $exception) {
    }

    site_reset_table_cache($tableName);

    $createSql = preg_replace('/CREATE TABLE IF NOT EXISTS/i', 'CREATE TABLE', $createSql, 1);
    $pdo->exec($createSql);
    site_reset_table_cache($tableName);
}

function site_repair_front_table($tableName)
{
    $tableDefinitions = array(
        'medicines' =>
            "CREATE TABLE IF NOT EXISTS medicines (
                id INT NOT NULL AUTO_INCREMENT,
                name VARCHAR(150) NOT NULL,
                category VARCHAR(100) DEFAULT NULL,
                description TEXT DEFAULT NULL,
                price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                stock INT NOT NULL DEFAULT 0,
                status ENUM('active','inactive') NOT NULL DEFAULT 'active',
                createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'pharmacy_orders' =>
            "CREATE TABLE IF NOT EXISTS pharmacy_orders (
                id INT NOT NULL AUTO_INCREMENT,
                orderNumber VARCHAR(50) NOT NULL,
                customerName VARCHAR(120) DEFAULT 'Guest',
                customerPhone VARCHAR(30) DEFAULT NULL,
                totalAmount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                paymentMethod VARCHAR(50) DEFAULT NULL,
                status ENUM('Pending','Paid','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
                createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_pharmacy_order_number (orderNumber)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'pharmacy_order_items' =>
            "CREATE TABLE IF NOT EXISTS pharmacy_order_items (
                id INT NOT NULL AUTO_INCREMENT,
                orderId INT NOT NULL,
                medicineId INT NOT NULL,
                medicineName VARCHAR(150) NOT NULL,
                price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                quantity INT NOT NULL DEFAULT 1,
                createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_pharmacy_order_items_orderId (orderId)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'pharmacy_prescriptions' =>
            "CREATE TABLE IF NOT EXISTS pharmacy_prescriptions (
                id INT NOT NULL AUTO_INCREMENT,
                patientName VARCHAR(120) DEFAULT 'Guest',
                fileName VARCHAR(255) NOT NULL,
                filePath VARCHAR(255) NOT NULL,
                uploadedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'prescription_medicines' =>
            "CREATE TABLE IF NOT EXISTS prescription_medicines (
                id INT NOT NULL AUTO_INCREMENT,
                prescriptionId INT NOT NULL,
                medicineName VARCHAR(150) NOT NULL,
                dosage VARCHAR(100) NOT NULL,
                timing VARCHAR(100) NOT NULL,
                createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_prescription_medicines_prescriptionId (`prescriptionId`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'lab_tests' =>
            "CREATE TABLE IF NOT EXISTS lab_tests (
                id INT NOT NULL AUTO_INCREMENT,
                testName VARCHAR(150) NOT NULL,
                testCategory VARCHAR(100) DEFAULT NULL,
                price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                description TEXT DEFAULT NULL,
                status ENUM('active','inactive') NOT NULL DEFAULT 'active',
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'lab_bookings' =>
            "CREATE TABLE IF NOT EXISTS lab_bookings (
                id INT NOT NULL AUTO_INCREMENT,
                patientId INT NOT NULL DEFAULT 0,
                appointmentId INT DEFAULT NULL,
                testId INT NOT NULL,
                bookingDate DATE NOT NULL,
                timeSlot VARCHAR(80) DEFAULT NULL,
                patientName VARCHAR(150) DEFAULT 'Guest',
                patientPhone VARCHAR(30) DEFAULT NULL,
                notes TEXT DEFAULT NULL,
                status ENUM('booked','sample_collected','processing','completed') NOT NULL DEFAULT 'booked',
                reportFile VARCHAR(255) DEFAULT NULL,
                createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        'pharmacy_payment_attempts' =>
            "CREATE TABLE IF NOT EXISTS pharmacy_payment_attempts (
                id INT NOT NULL AUTO_INCREMENT,
                attemptToken VARCHAR(80) NOT NULL,
                paymentMethod VARCHAR(40) NOT NULL,
                amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                cartSnapshot LONGTEXT NOT NULL,
                status ENUM('initiated','success','failed') NOT NULL DEFAULT 'initiated',
                gatewayOrderId VARCHAR(120) DEFAULT NULL,
                gatewayPaymentId VARCHAR(120) DEFAULT NULL,
                gatewaySignature VARCHAR(255) DEFAULT NULL,
                orderId INT DEFAULT NULL,
                failureReason VARCHAR(255) DEFAULT NULL,
                createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                verifiedAt DATETIME DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_pharmacy_payment_attempt_token (attemptToken)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );

    if (!isset($tableDefinitions[$tableName])) {
        return false;
    }

    site_force_rebuild_table($tableName, $tableDefinitions[$tableName]);
    return true;
}

function site_seed_medicines()
{
    if (!site_table_is_usable('medicines')) {
        return;
    }

    $count = (int) hms_pdo()->query("SELECT COUNT(*) FROM `medicines`")->fetchColumn();
    if ($count > 0) {
        return;
    }

    $rows = array(
        array('Paracetamol 650mg', 'Pain Relief', 35.00, 120, 'Fever and mild pain relief tablets'),
        array('Amoxicillin 500mg', 'Antibiotic', 120.00, 42, 'Common antibiotic used for bacterial infections'),
        array('Vitamin D3 Capsules', 'Supplement', 210.00, 75, 'Daily vitamin support for bone health'),
        array('Cough Syrup 100ml', 'Cold and Flu', 95.00, 31, 'Soothing syrup for cough relief'),
        array('Insulin Pen Refill', 'Diabetes Care', 560.00, 18, 'Prescription diabetes support refill'),
        array('BP Monitor Strips', 'Monitoring', 180.00, 50, 'Monitoring strips for blood pressure care'),
    );

    $stmt = hms_pdo()->prepare(
        "INSERT INTO medicines (name, category, price, stock, description)
         VALUES (:name, :category, :price, :stock, :description)"
    );

    foreach ($rows as $row) {
        $stmt->execute(array(
            ':name' => $row[0],
            ':category' => $row[1],
            ':price' => $row[2],
            ':stock' => $row[3],
            ':description' => $row[4],
        ));
    }
}

function site_seed_lab_tests()
{
    if (!site_table_is_usable('lab_tests')) {
        return;
    }

    $count = (int) hms_pdo()->query("SELECT COUNT(*) FROM `lab_tests`")->fetchColumn();
    if ($count > 0) {
        return;
    }

    $rows = array(
        array('Complete Blood Count', 'Blood', 300.00, 'Checks red cells, white cells, and platelets.'),
        array('Fasting Blood Sugar', 'Blood', 200.00, 'Measures glucose levels after fasting.'),
        array('Thyroid Profile', 'Hormone', 650.00, 'Screens thyroid function and hormone balance.'),
        array('Urine Routine Test', 'Urine', 180.00, 'Basic urine screening for infection and kidney health.'),
        array('Liver Function Test', 'Blood', 720.00, 'Evaluates liver enzymes and protein markers.'),
        array('Chest X-Ray', 'Scan', 900.00, 'Quick imaging for chest and lung evaluation.'),
        array('Vitamin D Test', 'Blood', 850.00, 'Detects vitamin D deficiency levels.'),
        array('Ultrasound Abdomen', 'Scan', 1400.00, 'Imaging for abdominal organs and structures.'),
    );

    $stmt = hms_pdo()->prepare(
        "INSERT INTO lab_tests (testName, testCategory, price, description, status)
         VALUES (:name, :category, :price, :description, 'active')"
    );

    foreach ($rows as $row) {
        $stmt->execute(array(
            ':name' => $row[0],
            ':category' => $row[1],
            ':price' => $row[2],
            ':description' => $row[3],
        ));
    }
}

function site_ensure_front_tables()
{
    static $done = false;

    if ($done) {
        return;
    }

    $pdo = hms_pdo();

    $medicinesCreateSql =
        "CREATE TABLE IF NOT EXISTS medicines (
            id INT NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) NOT NULL,
            category VARCHAR(100) DEFAULT NULL,
            description TEXT DEFAULT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            stock INT NOT NULL DEFAULT 0,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    site_recreate_table_if_broken('medicines', $medicinesCreateSql);

    $pharmacyOrdersCreateSql =
        "CREATE TABLE IF NOT EXISTS pharmacy_orders (
            id INT NOT NULL AUTO_INCREMENT,
            orderNumber VARCHAR(50) NOT NULL,
            customerName VARCHAR(120) DEFAULT 'Guest',
            customerPhone VARCHAR(30) DEFAULT NULL,
            totalAmount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            paymentMethod VARCHAR(50) DEFAULT NULL,
            status ENUM('Pending','Paid','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
            createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_pharmacy_order_number (orderNumber)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    site_recreate_table_if_broken('pharmacy_orders', $pharmacyOrdersCreateSql);

    $pharmacyOrderItemsCreateSql =
        "CREATE TABLE IF NOT EXISTS pharmacy_order_items (
            id INT NOT NULL AUTO_INCREMENT,
            orderId INT NOT NULL,
            medicineId INT NOT NULL,
            medicineName VARCHAR(150) NOT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            quantity INT NOT NULL DEFAULT 1,
            createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_pharmacy_order_items_orderId (orderId)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    site_recreate_table_if_broken('pharmacy_order_items', $pharmacyOrderItemsCreateSql);

    $pharmacyPrescriptionsCreateSql =
        "CREATE TABLE IF NOT EXISTS pharmacy_prescriptions (
            id INT NOT NULL AUTO_INCREMENT,
            patientName VARCHAR(120) DEFAULT 'Guest',
            fileName VARCHAR(255) NOT NULL,
            filePath VARCHAR(255) NOT NULL,
            uploadedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    site_recreate_table_if_broken('pharmacy_prescriptions', $pharmacyPrescriptionsCreateSql);

    site_ensure_column('pharmacy_prescriptions', 'patientName', 'VARCHAR(120) DEFAULT \'Guest\' AFTER `id`');

    $prescriptionMedicinesCreateSql =
        "CREATE TABLE IF NOT EXISTS prescription_medicines (
            id INT NOT NULL AUTO_INCREMENT,
            prescriptionId INT NOT NULL,
            medicineName VARCHAR(150) NOT NULL,
            dosage VARCHAR(100) NOT NULL,
            timing VARCHAR(100) NOT NULL,
            createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_prescription_medicines_prescriptionId (`prescriptionId`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    site_recreate_table_if_broken('prescription_medicines', $prescriptionMedicinesCreateSql);

    $pharmacyPaymentAttemptsCreateSql =
        "CREATE TABLE IF NOT EXISTS pharmacy_payment_attempts (
            id INT NOT NULL AUTO_INCREMENT,
            attemptToken VARCHAR(80) NOT NULL,
            paymentMethod VARCHAR(40) NOT NULL,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            cartSnapshot LONGTEXT NOT NULL,
            status ENUM('initiated','success','failed') NOT NULL DEFAULT 'initiated',
            gatewayOrderId VARCHAR(120) DEFAULT NULL,
            gatewayPaymentId VARCHAR(120) DEFAULT NULL,
            gatewaySignature VARCHAR(255) DEFAULT NULL,
            orderId INT DEFAULT NULL,
            failureReason VARCHAR(255) DEFAULT NULL,
            createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            verifiedAt DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_pharmacy_payment_attempt_token (attemptToken)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    site_recreate_table_if_broken('pharmacy_payment_attempts', $pharmacyPaymentAttemptsCreateSql);

    $labTestsCreateSql =
        "CREATE TABLE IF NOT EXISTS lab_tests (
            id INT NOT NULL AUTO_INCREMENT,
            testName VARCHAR(150) NOT NULL,
            testCategory VARCHAR(100) DEFAULT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            description TEXT DEFAULT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (site_table_exists('lab_tests') && site_table_is_usable('lab_tests')) {
        site_ensure_column('lab_tests', 'description', 'TEXT DEFAULT NULL AFTER `price`');
    } else {
        site_recreate_table_if_broken('lab_tests', $labTestsCreateSql);
    }

    $labBookingsCreateSql =
        "CREATE TABLE IF NOT EXISTS lab_bookings (
            id INT NOT NULL AUTO_INCREMENT,
            patientId INT NOT NULL DEFAULT 0,
            appointmentId INT DEFAULT NULL,
            testId INT NOT NULL,
            bookingDate DATE NOT NULL,
            timeSlot VARCHAR(80) DEFAULT NULL,
            patientName VARCHAR(150) DEFAULT 'Guest',
            patientPhone VARCHAR(30) DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            status ENUM('booked','sample_collected','processing','completed') NOT NULL DEFAULT 'booked',
            reportFile VARCHAR(255) DEFAULT NULL,
            createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!site_table_exists('lab_bookings') || !site_table_is_usable('lab_bookings')) {
        site_recreate_table_if_broken('lab_bookings', $labBookingsCreateSql);
    } else {
        site_ensure_column('lab_bookings', 'timeSlot', 'VARCHAR(80) DEFAULT NULL AFTER `bookingDate`');
        site_ensure_column('lab_bookings', 'patientName', 'VARCHAR(150) DEFAULT \'Guest\' AFTER `timeSlot`');
        site_ensure_column('lab_bookings', 'patientPhone', 'VARCHAR(30) DEFAULT NULL AFTER `patientName`');
        site_ensure_column('lab_bookings', 'notes', 'TEXT DEFAULT NULL AFTER `patientPhone`');
    }

    site_seed_medicines();
    site_seed_lab_tests();

    $done = true;
}

function lab_get_tests()
{
    site_ensure_front_tables();
    return hms_pdo()->query(
        "SELECT id, testName, testCategory, price, description, status
         FROM lab_tests
         WHERE status = 'active'
         ORDER BY testName ASC"
    )->fetchAll();
}

function lab_get_test_by_id($testId)
{
    site_ensure_front_tables();
    $stmt = hms_pdo()->prepare(
        "SELECT id, testName, testCategory, price, description
         FROM lab_tests
         WHERE id = :id
         LIMIT 1"
    );
    $stmt->execute(array(':id' => (int) $testId));
    return $stmt->fetch();
}

function lab_create_booking($testId, $bookingDate, $timeSlot, $patientName = 'Guest', $patientPhone = '', $notes = '')
{
    site_ensure_front_tables();

    $stmt = hms_pdo()->prepare(
        "INSERT INTO lab_bookings (patientId, testId, bookingDate, timeSlot, patientName, patientPhone, notes, status)
         VALUES (0, :test_id, :booking_date, :time_slot, :patient_name, :patient_phone, :notes, 'booked')"
    );
    $stmt->execute(array(
        ':test_id' => (int) $testId,
        ':booking_date' => $bookingDate,
        ':time_slot' => $timeSlot,
        ':patient_name' => $patientName !== '' ? $patientName : 'Guest',
        ':patient_phone' => $patientPhone,
        ':notes' => $notes,
    ));

    return (int) hms_pdo()->lastInsertId();
}

function lab_get_recent_reports($limit = 3)
{
    site_ensure_front_tables();

    $stmt = hms_pdo()->prepare(
        "SELECT lb.id, lt.testName AS name, lb.bookingDate, lb.timeSlot, lb.status, lb.reportFile
         FROM lab_bookings lb
         INNER JOIN lab_tests lt ON lt.id = lb.testId
         ORDER BY lb.id DESC
         LIMIT :limit_rows"
    );
    $stmt->bindValue(':limit_rows', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
