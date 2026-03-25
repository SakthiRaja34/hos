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
$attemptToken = isset($payload['attempt_token']) ? trim((string) $payload['attempt_token']) : '';
$razorpayOrderId = isset($payload['razorpay_order_id']) ? trim((string) $payload['razorpay_order_id']) : '';
$razorpayPaymentId = isset($payload['razorpay_payment_id']) ? trim((string) $payload['razorpay_payment_id']) : '';
$razorpaySignature = isset($payload['razorpay_signature']) ? trim((string) $payload['razorpay_signature']) : '';

if ($attemptToken === '' || $razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => 'Payment verification payload is incomplete.'));
    exit;
}

if (!pharmacy_verify_razorpay_signature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)) {
    pharmacy_mark_payment_attempt_failed($attemptToken, 'Signature verification failed.');
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => 'Payment signature verification failed.'));
    exit;
}

$orderId = pharmacy_complete_verified_payment($attemptToken, $razorpayOrderId, $razorpayPaymentId, $razorpaySignature);
if (!$orderId) {
    http_response_code(409);
    echo json_encode(array('success' => false, 'message' => 'Payment could not be finalized.'));
    exit;
}

echo json_encode(array(
    'success' => true,
    'token' => $attemptToken,
    'order_id' => $orderId,
));
