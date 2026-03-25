<?php
session_start();
error_reporting(0);
require_once('../include/hospital-helpers.php');
if (strlen($_SESSION['id'] == 0)) {
    header('location:logout.php');
    exit;
}

$analytics = hms_fetch_admin_analytics();
$chartLabels = array();
$chartValues = array();
foreach ($analytics['dailyBookings'] as $dailyBooking) {
    $chartLabels[] = date('d M', strtotime($dailyBooking['appointmentDate']));
    $chartValues[] = (int) $dailyBooking['totalBookings'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin | Dashboard</title>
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
        .analytics-card {
            padding: 20px;
            border-radius: 14px;
            background: linear-gradient(170deg, #ffffff 0%, #eef7fb 100%);
            border: 1px solid #dce7f2;
            margin-bottom: 20px;
        }
        .analytics-card h2 {
            font-size: 28px;
            margin-bottom: 6px;
        }
        .analytics-card small {
            color: #6f7d90;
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
                            <h1 class="mainTitle">Admin | Dashboard</h1>
                        </div>
                        <ol class="breadcrumb">
                            <li><span>Admin</span></li>
                            <li class="active"><span>Dashboard</span></li>
                        </ol>
                    </div>
                </section>
                <div class="container-fluid container-fullw bg-white">
                    <div class="row">
                        <div class="col-sm-3">
                            <div class="analytics-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-primary"></i><i class="fa fa-calendar fa-stack-1x fa-inverse"></i></span>
                                <h2><?php echo (int) $analytics['patientsToday']; ?></h2>
                                <div>Patients Today</div>
                                <small>Confirmed visits for the current day.</small>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="analytics-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-success"></i><i class="fa fa-line-chart fa-stack-1x fa-inverse"></i></span>
                                <h2><?php echo (int) $analytics['bookingsToday']; ?></h2>
                                <div>Bookings Today</div>
                                <small>New bookings entering the system.</small>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="analytics-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-warning"></i><i class="fa fa-inr fa-stack-1x fa-inverse"></i></span>
                                <h2>Rs. <?php echo number_format($analytics['revenueCollected'], 0); ?></h2>
                                <div>Revenue Collected</div>
                                <small>Paid and captured appointment revenue.</small>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="analytics-card text-center">
                                <span class="fa-stack fa-2x"><i class="fa fa-square fa-stack-2x text-danger"></i><i class="fa fa-ambulance fa-stack-1x fa-inverse"></i></span>
                                <h2><?php echo (int) $analytics['emergencyBookings']; ?></h2>
                                <div>Emergency Bookings</div>
                                <small>Priority cases visible for triage.</small>
                            </div>
                        </div>
                        <div class="col-sm-8">
                            <div class="panel panel-white">
                                <div class="panel-heading">
                                    <h5 class="panel-title">Booking Trend</h5>
                                </div>
                                <div class="panel-body">
                                    <canvas id="bookingTrendChart" height="110"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="panel panel-white">
                                <div class="panel-heading">
                                    <h5 class="panel-title">Doctor Performance</h5>
                                </div>
                                <div class="panel-body">
                                    <?php foreach ($analytics['doctorPerformance'] as $doctorPerformance): ?>
                                        <div class="margin-bottom-10">
                                            <strong><?php echo hms_e($doctorPerformance['doctorName']); ?></strong>
                                            <span class="pull-right"><?php echo (int) $doctorPerformance['totalAppointments']; ?> appointments</span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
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
<script src="vendor/Chart.js/Chart.min.js"></script>
<script src="assets/js/main.js"></script>
<script src="assets/js/form-elements.js"></script>
<script>
    jQuery(document).ready(function() {
        Main.init();
        FormElements.init();

        var ctx = document.getElementById('bookingTrendChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($chartLabels); ?>,
                    datasets: [{
                        label: 'Bookings',
                        data: <?php echo json_encode($chartValues); ?>,
                        backgroundColor: 'rgba(54, 162, 235, 0.15)',
                        borderColor: '#2f7ed8',
                        borderWidth: 2,
                        pointBackgroundColor: '#2f7ed8',
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        yAxes: [{
                            ticks: {
                                beginAtZero: true,
                                precision: 0
                            }
                        }]
                    }
                }
            });
        }
    });
</script>
</body>
</html>
