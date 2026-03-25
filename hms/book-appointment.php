<?php
session_start();
include('include/checklogin.php');
require_once('include/hospital-helpers.php');

check_login();

$pdo = hms_pdo();
$schemaReady = hms_appointment_schema_available();
$modulesReady = hms_modules_schema_available();
$successMessage = '';
$errorMessage = '';

if (isset($_POST['submit'])) {
    $specialization = trim($_POST['Doctorspecialization']);
    $doctorId = (int) $_POST['doctor'];
    $userId = (int) $_SESSION['id'];
    $fees = (int) $_POST['fees'];
    $appointmentDate = trim($_POST['appdate']);
    $appointmentTime = trim($_POST['apptime']);
    $appointmentPriority = isset($_POST['booking_priority']) ? trim($_POST['booking_priority']) : 'normal';
    $appointmentNotes = trim($_POST['appointment_notes']);
    $paymentMethod = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : 'pay_later';

    $allowedPriorities = array('normal', 'priority', 'emergency');
    $allowedPaymentMethods = array('pay_later', 'razorpay', 'stripe');

    if (!in_array($appointmentPriority, $allowedPriorities, true)) {
        $appointmentPriority = 'normal';
    }

    if (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
        $paymentMethod = 'pay_later';
    }

    $today = date('Y-m-d');
    if (!$specialization || $doctorId <= 0 || !$appointmentDate || !$appointmentTime) {
        $errorMessage = 'Please complete the doctor, date, and time slot fields.';
    } elseif ($appointmentDate < $today) {
        $errorMessage = 'Please choose a current or future date.';
    } else {
        $slotInventory = hms_get_doctor_slot_inventory($doctorId, $appointmentDate);
        $selectedSlot = null;

        foreach ($slotInventory as $slot) {
            if ($slot['time'] === $appointmentTime) {
                $selectedSlot = $slot;
                break;
            }
        }

        if (!$selectedSlot || !$selectedSlot['isAvailable']) {
            $errorMessage = 'That slot is no longer available. Please pick another one.';
        } else {
            try {
                $pdo->beginTransaction();

                $tokenNumber = $schemaReady ? hms_get_next_token_number($doctorId, $appointmentDate) : null;
                $paymentStatus = $paymentMethod === 'pay_later' ? 'pending' : 'captured';
                $invoiceNumber = $schemaReady ? 'INV-' . date('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT) : null;

                if ($schemaReady) {
                    $insertAppointment = $pdo->prepare(
                        "INSERT INTO appointment
                            (doctorSpecialization, doctorId, userId, consultancyFees, appointmentDate, appointmentTime, bookingPriority, tokenNumber, appointmentNotes, paymentStatus, paymentMethod, invoiceNumber, userStatus, doctorStatus)
                         VALUES
                            (:doctor_specialization, :doctor_id, :user_id, :consultancy_fees, :appointment_date, :appointment_time, :booking_priority, :token_number, :appointment_notes, :payment_status, :payment_method, :invoice_number, 1, 1)"
                    );
                    $insertAppointment->execute(array(
                        ':doctor_specialization' => $specialization,
                        ':doctor_id' => $doctorId,
                        ':user_id' => $userId,
                        ':consultancy_fees' => $fees,
                        ':appointment_date' => $appointmentDate,
                        ':appointment_time' => $appointmentTime,
                        ':booking_priority' => $appointmentPriority,
                        ':token_number' => $tokenNumber,
                        ':appointment_notes' => $appointmentNotes,
                        ':payment_status' => $paymentStatus,
                        ':payment_method' => $paymentMethod,
                        ':invoice_number' => $invoiceNumber,
                    ));
                } else {
                    $insertAppointment = $pdo->prepare(
                        "INSERT INTO appointment
                            (doctorSpecialization, doctorId, userId, consultancyFees, appointmentDate, appointmentTime, userStatus, doctorStatus)
                         VALUES
                            (:doctor_specialization, :doctor_id, :user_id, :consultancy_fees, :appointment_date, :appointment_time, 1, 1)"
                    );
                    $insertAppointment->execute(array(
                        ':doctor_specialization' => $specialization,
                        ':doctor_id' => $doctorId,
                        ':user_id' => $userId,
                        ':consultancy_fees' => $fees,
                        ':appointment_date' => $appointmentDate,
                        ':appointment_time' => $appointmentTime,
                    ));
                }

                $appointmentId = (int) $pdo->lastInsertId();

                if ($schemaReady && $modulesReady) {
                    $billNumber = 'BILL-' . date('Ymd') . '-' . str_pad((string) $appointmentId, 4, '0', STR_PAD_LEFT);
                    $billingStatus = $paymentMethod === 'pay_later' ? 'issued' : 'paid';
                    $billingStmt = $pdo->prepare(
                        "INSERT INTO billing
                            (appointmentId, patientId, doctorId, billNumber, consultationAmount, treatmentAmount, labAmount, discountAmount, taxAmount, totalAmount, status)
                         VALUES
                            (:appointment_id, :patient_id, :doctor_id, :bill_number, :consultation_amount, 0, 0, 0, 0, :total_amount, :status)"
                    );
                    $billingStmt->execute(array(
                        ':appointment_id' => $appointmentId,
                        ':patient_id' => $userId,
                        ':doctor_id' => $doctorId,
                        ':bill_number' => $billNumber,
                        ':consultation_amount' => $fees,
                        ':total_amount' => $fees,
                        ':status' => $billingStatus,
                    ));

                    $billingId = (int) $pdo->lastInsertId();

                    $paymentStmt = $pdo->prepare(
                        "INSERT INTO payments
                            (billingId, appointmentId, gateway, gatewayReference, amount, currency, status, paidAt)
                         VALUES
                            (:billing_id, :appointment_id, :gateway, :gateway_reference, :amount, 'INR', :status, :paid_at)"
                    );
                    $paymentStmt->execute(array(
                        ':billing_id' => $billingId,
                        ':appointment_id' => $appointmentId,
                        ':gateway' => $paymentMethod,
                        ':gateway_reference' => strtoupper($paymentMethod) . '-' . $appointmentId . '-' . date('His'),
                        ':amount' => $fees,
                        ':status' => $paymentMethod === 'pay_later' ? 'initiated' : 'captured',
                        ':paid_at' => $paymentMethod === 'pay_later' ? null : date('Y-m-d H:i:s'),
                    ));

                    $invoiceStmt = $pdo->prepare(
                        "INSERT INTO invoices (billingId, invoiceNumber, pdfPath, issuedAt)
                         VALUES (:billing_id, :invoice_number, :pdf_path, :issued_at)"
                    );
                    $invoiceStmt->execute(array(
                        ':billing_id' => $billingId,
                        ':invoice_number' => $invoiceNumber,
                        ':pdf_path' => 'exports/' . $invoiceNumber . '.pdf',
                        ':issued_at' => date('Y-m-d H:i:s'),
                    ));

                    $notificationStmt = $pdo->prepare(
                        "INSERT INTO notifications (userType, userId, channel, title, message, status)
                         VALUES ('patient', :user_id, 'system', :title, :message, 'queued')"
                    );
                    $notificationMessage = 'Appointment confirmed with token ' . $tokenNumber . ' for ' . date('d M Y', strtotime($appointmentDate)) . ' at ' . date('g:i A', strtotime($appointmentTime)) . '.';
                    $notificationStmt->execute(array(
                        ':user_id' => $userId,
                        ':title' => 'Appointment confirmation',
                        ':message' => $notificationMessage,
                    ));
                }

                $pdo->commit();
                $successMessage = 'Appointment booked successfully.';
                if ($schemaReady) {
                    $successMessage .= ' Token #' . $tokenNumber . ' has been assigned';
                    if ($invoiceNumber) {
                        $successMessage .= ' and invoice ' . $invoiceNumber . ' created';
                    }
                    $successMessage .= '.';
                }
            } catch (Exception $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errorMessage = 'Booking could not be completed. ' . $exception->getMessage();
            }
        }
    }
}

$specializations = $pdo->query("SELECT specilization FROM doctorspecilization ORDER BY specilization ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>User | Smart Appointment Booking</title>
    <link href="http://fonts.googleapis.com/css?family=Lato:300,400,400italic,600,700|Raleway:300,400,500,600,700|Crete+Round:400italic" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="vendor/themify-icons/themify-icons.min.css">
    <link href="vendor/animate.css/animate.min.css" rel="stylesheet" media="screen">
    <link href="vendor/perfect-scrollbar/perfect-scrollbar.min.css" rel="stylesheet" media="screen">
    <link href="vendor/switchery/switchery.min.css" rel="stylesheet" media="screen">
    <link href="vendor/bootstrap-touchspin/jquery.bootstrap-touchspin.min.css" rel="stylesheet" media="screen">
    <link href="vendor/select2/select2.min.css" rel="stylesheet" media="screen">
    <link href="vendor/bootstrap-datepicker/bootstrap-datepicker3.standalone.min.css" rel="stylesheet" media="screen">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="assets/css/plugins.css">
    <link rel="stylesheet" href="assets/css/themes/theme-1.css" id="skin_color" />
    <style>
        .booking-summary-card {
            border: 1px solid #dfe7ef;
            border-radius: 12px;
            padding: 18px;
            background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
            margin-bottom: 20px;
        }
        .slot-status {
            margin-top: 10px;
            font-size: 13px;
        }
        .slot-status .label {
            font-size: 12px;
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
                            <h1 class="mainTitle">User | Smart Appointment Booking</h1>
                        </div>
                        <ol class="breadcrumb">
                            <li><span>User</span></li>
                            <li class="active"><span>Book Appointment</span></li>
                        </ol>
                    </div>
                </section>

                <div class="container-fluid container-fullw bg-white">
                    <?php if (!$schemaReady): ?>
                        <div class="alert alert-warning">
                            Advanced booking, token, billing, and live slot features are ready in code. Run <strong>hms/hms_upgrade_2026.sql</strong> in your database to activate the new schema-backed modules.
                        </div>
                    <?php endif; ?>

                    <?php if ($successMessage): ?>
                        <div class="alert alert-success"><?php echo hms_e($successMessage); ?></div>
                    <?php endif; ?>

                    <?php if ($errorMessage): ?>
                        <div class="alert alert-danger"><?php echo hms_e($errorMessage); ?></div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-lg-8 col-md-12">
                            <div class="panel panel-white">
                                <div class="panel-heading">
                                    <h5 class="panel-title">Book Appointment With Real-Time Slots</h5>
                                </div>
                                <div class="panel-body">
                                    <form role="form" name="book" method="post">
                                        <div class="form-group">
                                            <label for="Doctorspecialization">Doctor Specialization</label>
                                            <select name="Doctorspecialization" id="Doctorspecialization" class="form-control" required="required">
                                                <option value="">Select specialization</option>
                                                <?php foreach ($specializations as $specialization): ?>
                                                    <option value="<?php echo hms_e($specialization['specilization']); ?>">
                                                        <?php echo hms_e($specialization['specilization']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label for="doctor">Doctor</label>
                                            <select name="doctor" class="form-control" id="doctor" required="required">
                                                <option value="">Select doctor</option>
                                            </select>
                                            <div class="slot-status" id="doctor-availability-status"></div>
                                        </div>

                                        <div class="form-group">
                                            <label for="fees">Consultancy Fee</label>
                                            <select name="fees" class="form-control" id="fees" required="required">
                                                <option value="">Select fee</option>
                                            </select>
                                        </div>

                                        <div class="row">
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label for="appdate">Date</label>
                                                    <input type="text" class="form-control datepicker" name="appdate" id="appdate" required="required" data-date-format="yyyy-mm-dd">
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label for="apptime">Available Time Slots</label>
                                                    <select class="form-control" name="apptime" id="apptime" required="required">
                                                        <option value="">Select time slot</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label for="booking_priority">Priority</label>
                                                    <select class="form-control" name="booking_priority" id="booking_priority">
                                                        <option value="normal">Normal</option>
                                                        <option value="priority">Priority</option>
                                                        <option value="emergency">Emergency</option>
                                                    </select>
                                                    <small class="text-muted">Emergency booking is highlighted for staff triage and queue handling.</small>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label for="payment_method">Payment</label>
                                                    <select class="form-control" name="payment_method" id="payment_method">
                                                        <option value="pay_later">Pay at Hospital</option>
                                                        <option value="razorpay">Razorpay (simulation-ready)</option>
                                                        <option value="stripe">Stripe (simulation-ready)</option>
                                                    </select>
                                                    <small class="text-muted">Gateway records and invoices are stored when the upgraded schema is installed.</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="appointment_notes">Symptoms / Notes</label>
                                            <textarea class="form-control" name="appointment_notes" id="appointment_notes" rows="4" placeholder="Describe symptoms, urgency, or booking notes"></textarea>
                                        </div>

                                        <button type="submit" name="submit" class="btn btn-primary">
                                            Confirm Booking
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-12">
                            <div class="booking-summary-card">
                                <h4>Industry-Level Flow</h4>
                                <p>Doctor selection now drives a live availability panel, slot-based booking, and queue token generation.</p>
                                <ul class="list-unstyled">
                                    <li><i class="fa fa-check text-success"></i> Real-time slot inventory</li>
                                    <li><i class="fa fa-check text-success"></i> Emergency priority tagging</li>
                                    <li><i class="fa fa-check text-success"></i> Hospital-style token numbers</li>
                                    <li><i class="fa fa-check text-success"></i> Billing, payment, and invoice hooks</li>
                                </ul>
                            </div>

                            <div class="booking-summary-card">
                                <h4>What Staff Sees</h4>
                                <p>Doctors and admins can use the new booking metadata to identify urgent visits, monitor load, and connect consultation fees to billing analytics.</p>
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
<script src="vendor/select2/select2.min.js"></script>
<script src="vendor/bootstrap-datepicker/bootstrap-datepicker.min.js"></script>
<script src="assets/js/main.js"></script>
<script src="assets/js/form-elements.js"></script>
<script>
    function loadDoctors() {
        var specialization = $('#Doctorspecialization').val();
        $('#doctor').html('<option value="">Loading doctors...</option>');
        $('#fees').html('<option value="">Select fee</option>');
        $('#apptime').html('<option value="">Select time slot</option>');
        $('#doctor-availability-status').html('');

        if (!specialization) {
            $('#doctor').html('<option value="">Select doctor</option>');
            return;
        }

        $.post('get_doctor.php', { specilizationid: specialization }, function(data) {
            $('#doctor').html(data);
        });
    }

    function loadDoctorFee() {
        var doctor = $('#doctor').val();
        $('#fees').html('<option value="">Loading fee...</option>');
        if (!doctor) {
            $('#fees').html('<option value="">Select fee</option>');
            return;
        }

        $.post('get_doctor.php', { doctor: doctor }, function(data) {
            $('#fees').html(data);
            loadSlots();
        });
    }

    function loadSlots() {
        var doctorId = $('#doctor').val();
        var appointmentDate = $('#appdate').val();

        $('#apptime').html('<option value="">Select time slot</option>');
        $('#doctor-availability-status').html('');

        if (!doctorId || !appointmentDate) {
            return;
        }

        $.post('get_available_slots.php', { doctorId: doctorId, appointmentDate: appointmentDate }, function(response) {
            if (!response.success) {
                $('#doctor-availability-status').html('<span class="text-danger">' + response.message + '</span>');
                return;
            }

            $('#apptime').html(response.options);
            $('#doctor-availability-status').html(
                '<span class="label label-' + response.status.class + '">' + response.status.label + '</span> ' +
                '<span class="text-muted">' + response.status.available_slots + ' of ' + response.status.total_slots + ' slots open</span>'
            );
        }, 'json');
    }

    jQuery(document).ready(function() {
        Main.init();
        FormElements.init();

        $('.datepicker').datepicker({
            format: 'yyyy-mm-dd',
            startDate: '0d',
            autoclose: true
        });

        $('#Doctorspecialization').on('change', loadDoctors);
        $('#doctor').on('change', loadDoctorFee);
        $('#appdate').on('change', loadSlots);
    });
</script>
</body>
</html>
