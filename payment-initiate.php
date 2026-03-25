<?php
session_start();
include_once('pharmacy-data.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('success' => false, 'message' => 'Method not allowed.'));
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$paymentMethod = isset($payload['payment_method']) ? trim((string) $payload['payment_method']) : '';
$allowedMethods = array('UPI', 'Card');

if (!in_array($paymentMethod, $allowedMethods, true)) {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => 'Invalid payment method.'));
    exit;
}

$cartItems = pharmacy_get_cart_items();
if (!$cartItems) {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => 'Your cart is empty.'));
    exit;
}

$razorpayConfig = pharmacy_get_razorpay_config();
if (!$razorpayConfig['enabled']) {
    http_response_code(500);
    echo json_encode(array('success' => false, 'message' => 'Razorpay test mode is not configured. Add RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in hms/include/config.php.'));
    exit;
}

$attempt = pharmacy_create_payment_attempt($paymentMethod);
if (!$attempt) {
    http_response_code(500);
    echo json_encode(array('success' => false, 'message' => 'Unable to create payment attempt.'));
    exit;
}

$razorpayOrder = pharmacy_create_razorpay_order($attempt['token'], $attempt['amount']);
if (!is_array($razorpayOrder) || empty($razorpayOrder['id'])) {
    $failureReason = is_array($razorpayOrder) && isset($razorpayOrder['error'])
        ? $razorpayOrder['error']
        : 'Unable to create Razorpay order.';
    pharmacy_mark_payment_attempt_failed($attempt['token'], $failureReason);
    http_response_code(502);
    echo json_encode(array('success' => false, 'message' => $failureReason));
    exit;
}

echo json_encode(array(
    'success' => true,
    'attempt_token' => $attempt['token'],
    'amount' => $attempt['amount'],
    'key_id' => $razorpayConfig['key_id'],
    'razorpay_order_id' => $razorpayOrder['id'],
));
