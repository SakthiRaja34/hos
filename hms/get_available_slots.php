<?php

require_once 'include/hospital-helpers.php';

header('Content-Type: application/json');

$doctorId = isset($_POST['doctorId']) ? (int) $_POST['doctorId'] : 0;
$appointmentDate = isset($_POST['appointmentDate']) ? trim($_POST['appointmentDate']) : '';

if ($doctorId <= 0 || !$appointmentDate) {
    echo json_encode(array(
        'success' => false,
        'message' => 'Doctor and appointment date are required.',
    ));
    exit;
}

$status = hms_get_live_doctor_status($doctorId, $appointmentDate);
$slots = hms_get_doctor_slot_inventory($doctorId, $appointmentDate);

$options = '<option value="">Select time slot</option>';
foreach ($slots as $slot) {
    $disabled = $slot['isAvailable'] ? '' : ' disabled';
    $suffix = $slot['isAvailable']
        ? ' (' . $slot['remaining'] . ' left)'
        : ' (Booked)';
    $options .= '<option value="' . hms_e($slot['time']) . '"' . $disabled . ' data-label="' . hms_e($slot['label']) . '">'
        . hms_e($slot['label'] . $suffix)
        . '</option>';
}

echo json_encode(array(
    'success' => true,
    'status' => $status,
    'options' => $options,
));
