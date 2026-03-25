<?php
session_start();
include_once('pharmacy-data.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('success' => false));
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$attemptToken = isset($payload['attempt_token']) ? trim((string) $payload['attempt_token']) : '';
$reason = isset($payload['reason']) ? trim((string) $payload['reason']) : 'Payment failed.';

if ($attemptToken !== '') {
    pharmacy_mark_payment_attempt_failed($attemptToken, $reason);
}

echo json_encode(array('success' => true));
