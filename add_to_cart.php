<?php
session_start();
include_once('pharmacy-data.php');

$medicineId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$medicine = pharmacy_get_medicine_by_id($medicineId);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

if ($medicine) {
    $_SESSION['cart'][] = $medicineId;
}

header('Location: pharmacy.php');
exit;
