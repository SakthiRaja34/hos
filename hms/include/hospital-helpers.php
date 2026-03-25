<?php

require_once __DIR__ . '/config.php';

function hms_appointment_schema_available()
{
    static $checked = null;

    if ($checked !== null) {
        return $checked;
    }

    try {
        $stmt = hms_pdo()->query("SHOW COLUMNS FROM appointment LIKE 'tokenNumber'");
        $checked = (bool) $stmt->fetch();
    } catch (Exception $exception) {
        $checked = false;
    }

    return $checked;
}

function hms_extended_history_schema_available()
{
    static $checked = null;

    if ($checked !== null) {
        return $checked;
    }

    try {
        $stmt = hms_pdo()->query("SHOW COLUMNS FROM tblmedicalhistory LIKE 'Diagnosis'");
        $checked = (bool) $stmt->fetch();
    } catch (Exception $exception) {
        $checked = false;
    }

    return $checked;
}

function hms_modules_schema_available()
{
    static $checked = null;

    if ($checked !== null) {
        return $checked;
    }

    try {
        $stmt = hms_pdo()->query("SHOW TABLES LIKE 'billing'");
        $checked = (bool) $stmt->fetch();
    } catch (Exception $exception) {
        $checked = false;
    }

    return $checked;
}

function hms_generate_default_slots()
{
    $slots = array();
    $startHour = 9;
    $endHour = 17;

    for ($hour = $startHour; $hour < $endHour; $hour++) {
        foreach (array(0, 30) as $minute) {
            $slotTime = sprintf('%02d:%02d:00', $hour, $minute);
            $slots[] = array(
                'slot_time' => $slotTime,
                'slot_label' => date('g:i A', strtotime($slotTime)),
            );
        }
    }

    return $slots;
}

function hms_get_doctor_slot_inventory($doctorId, $appointmentDate)
{
    $pdo = hms_pdo();
    $doctorId = (int) $doctorId;

    if (hms_modules_schema_available()) {
        $scheduleStmt = $pdo->prepare(
            "SELECT id, slotTime, slotLabel, maxBookings, isAvailable
             FROM doctor_schedule_slots
             WHERE doctorId = :doctor_id
               AND (scheduleDate = :schedule_date OR scheduleDate IS NULL)
             ORDER BY slotTime ASC"
        );
        $scheduleStmt->execute(array(
            ':doctor_id' => $doctorId,
            ':schedule_date' => $appointmentDate,
        ));
        $rows = $scheduleStmt->fetchAll();
    } else {
        $rows = array();
    }

    if (!$rows) {
        $rows = array();
        foreach (hms_generate_default_slots() as $slot) {
            $rows[] = array(
                'id' => null,
                'slotTime' => $slot['slot_time'],
                'slotLabel' => $slot['slot_label'],
                'maxBookings' => 1,
                'isAvailable' => 1,
            );
        }
    }

    $bookedStmt = $pdo->prepare(
        "SELECT appointmentTime, COUNT(*) AS bookedCount
         FROM appointment
         WHERE doctorId = :doctor_id
           AND appointmentDate = :appointment_date
           AND userStatus = 1
           AND doctorStatus = 1
         GROUP BY appointmentTime"
    );
    $bookedStmt->execute(array(
        ':doctor_id' => $doctorId,
        ':appointment_date' => $appointmentDate,
    ));

    $bookedLookup = array();
    foreach ($bookedStmt->fetchAll() as $row) {
        $bookedLookup[$row['appointmentTime']] = (int) $row['bookedCount'];
    }

    $slotInventory = array();
    foreach ($rows as $row) {
        $timeKey = $row['slotTime'] ?: date('H:i:s', strtotime($row['slotLabel']));
        $maxBookings = max(1, (int) $row['maxBookings']);
        $bookedCount = isset($bookedLookup[$timeKey]) ? $bookedLookup[$timeKey] : 0;
        $remaining = max(0, $maxBookings - $bookedCount);

        $slotInventory[] = array(
            'id' => $row['id'],
            'time' => $timeKey,
            'label' => $row['slotLabel'] ?: date('g:i A', strtotime($timeKey)),
            'capacity' => $maxBookings,
            'booked' => $bookedCount,
            'remaining' => $remaining,
            'isAvailable' => ((int) $row['isAvailable'] === 1) && $remaining > 0,
        );
    }

    return $slotInventory;
}

function hms_get_live_doctor_status($doctorId, $appointmentDate)
{
    $slots = hms_get_doctor_slot_inventory($doctorId, $appointmentDate);
    $available = 0;

    foreach ($slots as $slot) {
        if ($slot['isAvailable']) {
            $available++;
        }
    }

    if ($available === 0) {
        return array(
            'label' => 'Fully booked',
            'class' => 'danger',
            'available_slots' => 0,
            'total_slots' => count($slots),
        );
    }

    if ($available <= 3) {
        return array(
            'label' => 'Limited availability',
            'class' => 'warning',
            'available_slots' => $available,
            'total_slots' => count($slots),
        );
    }

    return array(
        'label' => 'Available now',
        'class' => 'success',
        'available_slots' => $available,
        'total_slots' => count($slots),
    );
}

function hms_get_next_token_number($doctorId, $appointmentDate)
{
    $stmt = hms_pdo()->prepare(
        "SELECT MAX(COALESCE(tokenNumber, 0)) AS maxToken
         FROM appointment
         WHERE doctorId = :doctor_id
           AND appointmentDate = :appointment_date"
    );
    $stmt->execute(array(
        ':doctor_id' => (int) $doctorId,
        ':appointment_date' => $appointmentDate,
    ));

    $maxToken = (int) $stmt->fetchColumn();

    return $maxToken + 1;
}

function hms_fetch_user_dashboard_stats($userId)
{
    $pdo = hms_pdo();
    $userId = (int) $userId;
    $schemaReady = hms_appointment_schema_available();

    $stats = array(
        'activeAppointments' => 0,
        'upcomingTokens' => 0,
        'prescriptions' => 0,
        'labReports' => 0,
    );

    if ($schemaReady) {
        $sql = "SELECT
                    SUM(CASE WHEN userStatus = 1 AND doctorStatus = 1 AND appointmentDate >= CURDATE() THEN 1 ELSE 0 END) AS activeAppointments,
                    SUM(CASE WHEN userStatus = 1 AND doctorStatus = 1 AND appointmentDate >= CURDATE() AND COALESCE(tokenNumber, 0) > 0 THEN 1 ELSE 0 END) AS upcomingTokens
                FROM appointment
                WHERE userId = :user_id";
    } else {
        $sql = "SELECT
                    SUM(CASE WHEN userStatus = 1 AND doctorStatus = 1 AND appointmentDate >= CURDATE() THEN 1 ELSE 0 END) AS activeAppointments,
                    0 AS upcomingTokens
                FROM appointment
                WHERE userId = :user_id";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array(':user_id' => $userId));
    $row = $stmt->fetch();
    if ($row) {
        $stats['activeAppointments'] = (int) $row['activeAppointments'];
        $stats['upcomingTokens'] = (int) $row['upcomingTokens'];
    }

    if (hms_extended_history_schema_available()) {
        $historyStmt = $pdo->prepare(
            "SELECT
                SUM(CASE WHEN COALESCE(MedicalPres, '') <> '' THEN 1 ELSE 0 END) AS prescriptions,
                SUM(CASE WHEN COALESCE(LabReportFile, '') <> '' THEN 1 ELSE 0 END) AS labReports
             FROM tblmedicalhistory
             WHERE PatientID IN (
                SELECT ID FROM tblpatient WHERE PatientEmail = (
                    SELECT email FROM users WHERE id = :user_id
                )
             )"
        );
        $historyStmt->execute(array(':user_id' => $userId));
        $historyRow = $historyStmt->fetch();
        if ($historyRow) {
            $stats['prescriptions'] = (int) $historyRow['prescriptions'];
            $stats['labReports'] = (int) $historyRow['labReports'];
        }
    }

    return $stats;
}

function hms_fetch_admin_analytics()
{
    $pdo = hms_pdo();
    $schemaReady = hms_appointment_schema_available();
    $analytics = array(
        'patientsToday' => 0,
        'bookingsToday' => 0,
        'revenueCollected' => 0,
        'emergencyBookings' => 0,
        'doctorPerformance' => array(),
        'dailyBookings' => array(),
    );

    if ($schemaReady) {
        $summarySql = "SELECT
                           SUM(CASE WHEN DATE(postingDate) = CURDATE() THEN 1 ELSE 0 END) AS bookingsToday,
                           SUM(CASE WHEN userStatus = 1 AND doctorStatus = 1 AND appointmentDate = CURDATE() THEN 1 ELSE 0 END) AS patientsToday,
                           SUM(CASE WHEN COALESCE(bookingPriority, 'normal') = 'emergency' THEN 1 ELSE 0 END) AS emergencyBookings,
                           SUM(CASE WHEN COALESCE(paymentStatus, '') IN ('paid', 'captured') THEN consultancyFees ELSE 0 END) AS revenueCollected
                       FROM appointment";
    } else {
        $summarySql = "SELECT
                           SUM(CASE WHEN DATE(postingDate) = CURDATE() THEN 1 ELSE 0 END) AS bookingsToday,
                           SUM(CASE WHEN userStatus = 1 AND doctorStatus = 1 AND appointmentDate = CURDATE() THEN 1 ELSE 0 END) AS patientsToday,
                           0 AS emergencyBookings,
                           0 AS revenueCollected
                       FROM appointment";
    }

    $summaryStmt = $pdo->query($summarySql);
    $summary = $summaryStmt->fetch();
    if ($summary) {
        $analytics['patientsToday'] = (int) $summary['patientsToday'];
        $analytics['bookingsToday'] = (int) $summary['bookingsToday'];
        $analytics['revenueCollected'] = (float) $summary['revenueCollected'];
        $analytics['emergencyBookings'] = (int) $summary['emergencyBookings'];
    }

    $doctorStmt = $pdo->query(
        "SELECT d.doctorName, COUNT(a.id) AS totalAppointments
         FROM doctors d
         LEFT JOIN appointment a
            ON a.doctorId = d.id
           AND a.userStatus = 1
           AND a.doctorStatus = 1
         GROUP BY d.id, d.doctorName
         ORDER BY totalAppointments DESC, d.doctorName ASC
         LIMIT 6"
    );
    $analytics['doctorPerformance'] = $doctorStmt->fetchAll();

    $dailyStmt = $pdo->query(
        "SELECT appointmentDate, COUNT(*) AS totalBookings
         FROM appointment
         WHERE appointmentDate >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         GROUP BY appointmentDate
         ORDER BY appointmentDate ASC"
    );
    $analytics['dailyBookings'] = $dailyStmt->fetchAll();

    return $analytics;
}

function hms_get_status_text($appointment)
{
    if ((int) $appointment['userStatus'] === 1 && (int) $appointment['doctorStatus'] === 1) {
        return 'Active';
    }
    if ((int) $appointment['userStatus'] === 0 && (int) $appointment['doctorStatus'] === 1) {
        return 'Cancelled by Patient';
    }
    if ((int) $appointment['userStatus'] === 1 && (int) $appointment['doctorStatus'] === 0) {
        return 'Cancelled by Doctor';
    }

    return 'Cancelled';
}
