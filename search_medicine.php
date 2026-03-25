<?php
session_start();
include_once('pharmacy-data.php');

$name = isset($_GET['name']) ? trim((string) $_GET['name']) : '';
$medicines = pharmacy_get_medicines($name);

if (!$medicines) {
    echo '<p class="empty-state">No medicines found.</p>';
    exit;
}

foreach ($medicines as $medicine) {
    echo '<div class="medicine-result">';
    echo '<strong>' . hms_e($medicine['name']) . '</strong>';
    echo '<span>Rs. ' . hms_e(number_format((float) $medicine['price'], 2)) . ' | Stock: ' . hms_e((string) $medicine['stock']) . '</span>';
    echo '</div>';
}
