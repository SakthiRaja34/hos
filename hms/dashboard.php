<?php
session_start();
include('include/checklogin.php');
require_once('include/hospital-helpers.php');
check_login();

$stats = hms_fetch_user_dashboard_stats((int) $_SESSION['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>User | Dashboard</title>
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
    <style>
        .modern-stat-card {
            padding: 22px;
            border-radius: 14px;
            background: linear-gradient(160deg, #ffffff 0%, #eef6ff 100%);
            border: 1px solid #dbe7f5;
            margin-bottom: 20px;
            min-height: 180px;
        }
        .modern-stat-card h2 {
            margin-top: 10px;
            font-size: 30px;
        }
    </style>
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
                            <h1 class="mainTitle">User | Dashboard</h1>
                        </div>
                        <ol class="breadcrumb">
                            <li><span>User</span></li>
                            <li class="active"><span>Dashboard</span></li>
                        </ol>
                    </div>
                </section>
                <div class="container-fluid container-fullw bg-white">
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="modern-stat-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-primary"></i><i class="fa fa-calendar-check-o fa-stack-1x fa-inverse"></i></span>
                                <h2><?php echo (int) $stats['activeAppointments']; ?></h2>
                                <h4>Upcoming Appointments</h4>
                                <p>Track your confirmed visits and the next scheduled consultation.</p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="modern-stat-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-success"></i><i class="fa fa-ticket fa-stack-1x fa-inverse"></i></span>
                                <h2><?php echo (int) $stats['upcomingTokens']; ?></h2>
                                <h4>Live Tokens</h4>
                                <p>Queue tokens give the app a real hospital workflow for same-day handling.</p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="modern-stat-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-info"></i><i class="fa fa-file-text fa-stack-1x fa-inverse"></i></span>
                                <h2><?php echo (int) $stats['prescriptions']; ?></h2>
                                <h4>Prescriptions in EMR</h4>
                                <p>Past prescriptions and visit notes can grow into a richer electronic record.</p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="modern-stat-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-warning"></i><i class="fa fa-flask fa-stack-1x fa-inverse"></i></span>
                                <h2><?php echo (int) $stats['labReports']; ?></h2>
                                <h4>Lab Reports</h4>
                                <p>Lab report uploads can be linked to treatment history and follow-up care.</p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="modern-stat-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-primary"></i><i class="fa fa-user fa-stack-1x fa-inverse"></i></span>
                                <h4>My Profile</h4>
                                <p class="links cl-effect-1"><a href="edit-profile.php">Update Profile</a></p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="modern-stat-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-danger"></i><i class="fa fa-heartbeat fa-stack-1x fa-inverse"></i></span>
                                <h4>Book Smart Appointment</h4>
                                <p class="links cl-effect-1"><a href="book-appointment.php">Choose doctor, slot, priority, and payment</a></p>
                            </div>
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
