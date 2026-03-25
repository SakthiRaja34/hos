<?php
session_start();
error_reporting(0);
include('include/checklogin.php');
require_once('include/hospital-helpers.php');
check_login();

$pdo = hms_pdo();
$historyExtended = hms_extended_history_schema_available();
$viewId = isset($_GET['viewid']) ? (int) $_GET['viewid'] : 0;

$patientStmt = $pdo->prepare("SELECT * FROM tblpatient WHERE ID = :patient_id");
$patientStmt->execute(array(':patient_id' => $viewId));
$patient = $patientStmt->fetch();

$historySelect = "ID, PatientID, BloodPressure, BloodSugar, Weight, Temperature, MedicalPres, CreationDate";
if ($historyExtended) {
    $historySelect .= ", Diagnosis, LabReportFile, Notes";
}

$historyStmt = $pdo->prepare("SELECT {$historySelect} FROM tblmedicalhistory WHERE PatientID = :patient_id ORDER BY CreationDate DESC");
$historyStmt->execute(array(':patient_id' => $viewId));
$medicalHistory = $historyStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Users | Medical History</title>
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
<h1 class="mainTitle">Users | Medical History</h1>
</div>
<ol class="breadcrumb">
<li><span>Users</span></li>
<li class="active"><span>View Medical History</span></li>
</ol>
</div>
</section>
<div class="container-fluid container-fullw bg-white">
<div class="row">
<div class="col-md-12">
<h5 class="over-title margin-bottom-15">Patient <span class="text-bold">Record</span></h5>

<?php if ($patient): ?>
<table border="1" class="table table-bordered">
 <tr align="center">
<td colspan="4" style="font-size:20px;color:blue">Patient Details</td></tr>
  <tr>
    <th>Patient Name</th>
    <td><?php echo hms_e($patient['PatientName']); ?></td>
    <th>Patient Email</th>
    <td><?php echo hms_e($patient['PatientEmail']); ?></td>
  </tr>
  <tr>
    <th>Patient Mobile Number</th>
    <td><?php echo hms_e($patient['PatientContno']); ?></td>
    <th>Patient Address</th>
    <td><?php echo hms_e($patient['PatientAdd']); ?></td>
  </tr>
  <tr>
    <th>Patient Gender</th>
    <td><?php echo hms_e($patient['PatientGender']); ?></td>
    <th>Patient Age</th>
    <td><?php echo hms_e($patient['PatientAge']); ?></td>
  </tr>
  <tr>
    <th>Patient Medical History</th>
    <td><?php echo hms_e($patient['PatientMedhis']); ?></td>
    <th>Patient Reg Date</th>
    <td><?php echo hms_e($patient['CreationDate']); ?></td>
  </tr>
</table>
<?php endif; ?>

<table class="table table-bordered">
  <tr align="center">
   <th colspan="<?php echo $historyExtended ? '9' : '7'; ?>">Electronic Medical Record Timeline</th>
  </tr>
  <tr>
    <th>#</th>
    <th>Blood Pressure</th>
    <th>Weight</th>
    <th>Blood Sugar</th>
    <th>Temperature</th>
    <?php if ($historyExtended): ?><th>Diagnosis</th><?php endif; ?>
    <th>Prescription</th>
    <?php if ($historyExtended): ?><th>Lab Report</th><?php endif; ?>
    <th>Visit Date</th>
  </tr>
  <?php $count = 1; ?>
  <?php foreach ($medicalHistory as $history): ?>
      <tr>
        <td><?php echo $count++; ?></td>
        <td><?php echo hms_e($history['BloodPressure']); ?></td>
        <td><?php echo hms_e($history['Weight']); ?></td>
        <td><?php echo hms_e($history['BloodSugar']); ?></td>
        <td><?php echo hms_e($history['Temperature']); ?></td>
        <?php if ($historyExtended): ?><td><?php echo hms_e($history['Diagnosis']); ?></td><?php endif; ?>
        <td><?php echo nl2br(hms_e($history['MedicalPres'])); ?></td>
        <?php if ($historyExtended): ?>
            <td>
                <?php if (!empty($history['LabReportFile'])): ?>
                    <a href="<?php echo hms_e($history['LabReportFile']); ?>" target="_blank">Open report</a>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
        <?php endif; ?>
        <td><?php echo hms_e($history['CreationDate']); ?></td>
      </tr>
      <?php if ($historyExtended && !empty($history['Notes'])): ?>
          <tr>
            <td></td>
            <td colspan="<?php echo $historyExtended ? '8' : '6'; ?>"><strong>Doctor Notes:</strong> <?php echo hms_e($history['Notes']); ?></td>
          </tr>
      <?php endif; ?>
  <?php endforeach; ?>
</table>

</div>
</div>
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
