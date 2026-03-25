<?php
session_start();
require_once('include/hospital-helpers.php');

if (strlen($_SESSION['id'] == 0)) {
    header('location:logout.php');
    exit;
}

$pdo = hms_pdo();
$schemaReady = hms_appointment_schema_available();
$message = '';

if (isset($_GET['cancel'], $_GET['id'])) {
    $cancelStmt = $pdo->prepare(
        "UPDATE appointment
         SET userStatus = 0
         WHERE id = :appointment_id AND userId = :user_id"
    );
    $cancelStmt->execute(array(
        ':appointment_id' => (int) $_GET['id'],
        ':user_id' => (int) $_SESSION['id'],
    ));
    $message = 'Your appointment was cancelled.';
}

$selectFields = "doctors.doctorName AS docname, appointment.*";
if (!$schemaReady) {
    $selectFields .= ", 'normal' AS bookingPriority, NULL AS tokenNumber, NULL AS paymentStatus, NULL AS paymentMethod, NULL AS invoiceNumber";
}

$historyStmt = $pdo->prepare(
    "SELECT {$selectFields}
     FROM appointment
     JOIN doctors ON doctors.id = appointment.doctorId
     WHERE appointment.userId = :user_id
     ORDER BY appointment.appointmentDate DESC, appointment.appointmentTime DESC"
);
$historyStmt->execute(array(':user_id' => (int) $_SESSION['id']));
$appointments = $historyStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>User | Appointment History</title>
    <link href="http://fonts.googleapis.com/css?family=Lato:300,400,400italic,600,700|Raleway:300,400,500,600,700|Crete+Round:400italic" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="vendor/themify-icons/themify-icons.min.css">
    <link href="vendor/animate.css/animate.min.css" rel="stylesheet" media="screen">
    <link href="vendor/perfect-scrollbar/perfect-scrollbar.min.css" rel="stylesheet" media="screen">
    <link href="vendor/switchery/switchery.min.css" rel="stylesheet" media="screen">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/plugins.css">
    <link rel="stylesheet" href="assets/css/themes/theme-1.css" id="skin_color" />
</head>
<body>
<div id="app">
<?php include('include/sidebar.php'); ?>
    <div class="app-content">
<?php include('include/header.php'); ?>
        <div class="main-content">
            <div class="wrap-content container" id="container">
                <section id="page-title">
                    <div class="row">
                        <div class="col-sm-8">
                            <h1 class="mainTitle">User | Appointment History</h1>
                        </div>
                        <ol class="breadcrumb">
                            <li><span>User</span></li>
                            <li class="active"><span>Appointment History</span></li>
                        </ol>
                    </div>
                </section>

                <div class="container-fluid container-fullw bg-white">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo hms_e($message); ?></div>
                    <?php endif; ?>

                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Doctor</th>
                                <th>Visit Slot</th>
                                <th>Priority</th>
                                <th>Token</th>
                                <th>Fee</th>
                                <th>Payment</th>
                                <th>Invoice</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = 1; ?>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo hms_e($appointment['docname']); ?><br><small><?php echo hms_e($appointment['doctorSpecialization']); ?></small></td>
                                    <td><?php echo hms_e(date('d M Y', strtotime($appointment['appointmentDate']))); ?><br><small><?php echo hms_e(date('g:i A', strtotime($appointment['appointmentTime']))); ?></small></td>
                                    <td><span class="label label-<?php echo $appointment['bookingPriority'] === 'emergency' ? 'danger' : ($appointment['bookingPriority'] === 'priority' ? 'warning' : 'default'); ?>"><?php echo hms_e(ucfirst($appointment['bookingPriority'])); ?></span></td>
                                    <td><?php echo $appointment['tokenNumber'] ? hms_e($appointment['tokenNumber']) : '-'; ?></td>
                                    <td>Rs. <?php echo hms_e($appointment['consultancyFees']); ?></td>
                                    <td><?php echo $appointment['paymentMethod'] ? hms_e(strtoupper($appointment['paymentMethod']) . ' / ' . ucfirst($appointment['paymentStatus'])) : 'Pending'; ?></td>
                                    <td><?php echo $appointment['invoiceNumber'] ? hms_e($appointment['invoiceNumber']) : '-'; ?></td>
                                    <td><?php echo hms_e(hms_get_status_text($appointment)); ?></td>
                                    <td>
                                        <?php if ((int) $appointment['userStatus'] === 1 && (int) $appointment['doctorStatus'] === 1): ?>
                                            <a href="appointment-history.php?id=<?php echo (int) $appointment['id']; ?>&cancel=update" onClick="return confirm('Are you sure you want to cancel this appointment?')" class="btn btn-primary btn-xs">Cancel</a>
                                        <?php else: ?>
                                            Cancelled
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php include('include/footer.php'); ?>
<?php include('include/setting.php'); ?>
</div>
<script src="vendor/jquery/jquery.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.min.js"></script>
<script src="vendor/modernizr/modernizr.js"></script>
<script src="vendor/jquery-cookie/jquery.cookie.js"></script>
<script src="vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>
<script src="vendor/switchery/switchery.min.js"></script>
<script src="assets/js/main.js"></script>
<script src="assets/js/form-elements.js"></script>
<script>
    jQuery(document).ready(function() {
        Main.init();
        FormElements.init();
    });
</script>
</body>
</html>
