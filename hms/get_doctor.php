<?php

require_once 'include/hospital-helpers.php';

$pdo = hms_pdo();

if (!empty($_POST['specilizationid'])) {
    $stmt = $pdo->prepare(
        "SELECT id, doctorName
         FROM doctors
         WHERE specilization = :specilization
         ORDER BY doctorName ASC"
    );
    $stmt->execute(array(':specilization' => trim($_POST['specilizationid'])));

    echo '<option value="">Select Doctor</option>';
    foreach ($stmt->fetchAll() as $doctor) {
        echo '<option value="' . hms_e($doctor['id']) . '">' . hms_e($doctor['doctorName']) . '</option>';
    }
    exit;
}

if (!empty($_POST['doctor'])) {
    $stmt = $pdo->prepare(
        "SELECT id, doctorName, docFees
         FROM doctors
         WHERE id = :doctor_id
         LIMIT 1"
    );
    $stmt->execute(array(':doctor_id' => (int) $_POST['doctor']));
    $doctor = $stmt->fetch();

    if ($doctor) {
        echo '<option value="' . hms_e($doctor['docFees']) . '">' . hms_e($doctor['docFees']) . '</option>';
    }
    exit;
}
