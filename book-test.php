<?php
session_start();
include_once('site-data.php');

$pageTitle = 'Book Lab Test | HMS';
$activePage = 'lab';

$testId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$selectedTest = lab_get_test_by_id($testId);
if (!$selectedTest) {
    $tests = lab_get_tests();
    $selectedTest = $tests ? reset($tests) : null;
}

$successMessage = '';
$errorMessage = '';

if (isset($_POST['book_lab_test']) && $selectedTest) {
    $appointmentDate = isset($_POST['appointment_date']) ? trim((string) $_POST['appointment_date']) : '';
    $timeSlot = isset($_POST['time_slot']) ? trim((string) $_POST['time_slot']) : '';
    $patientName = isset($_POST['patient_name']) ? trim((string) $_POST['patient_name']) : 'Guest';
    $patientPhone = isset($_POST['patient_phone']) ? trim((string) $_POST['patient_phone']) : '';

    if ($appointmentDate === '' || $timeSlot === '') {
        $errorMessage = 'Please select a booking date and time slot.';
    } else {
        lab_create_booking($selectedTest['id'], $appointmentDate, $timeSlot, $patientName, $patientPhone);
        $successMessage = 'Lab test booked successfully and saved to the database.';
    }
}

include('navbar.php');
?>
<main class="service-page-wrap book-test-page">
    <section class="service-hero payment-hero" data-aos="fade-up">
        <div class="service-hero-copy">
            <span class="service-kicker">Lab Booking</span>
            <h1>Confirm your diagnostic test in a few quick details.</h1>
            <p>Select a date and preferred slot to complete your lab test request.</p>
        </div>
    </section>

    <?php if ($successMessage): ?>
        <div class="alert-banner alert-success" data-aos="fade-up"><?php echo hms_e($successMessage); ?></div>
    <?php elseif ($errorMessage): ?>
        <div class="alert-banner alert-error" data-aos="fade-up"><?php echo hms_e($errorMessage); ?></div>
    <?php endif; ?>

    <?php if ($selectedTest): ?>
    <section class="pharmacy-module-grid payment-layout">
        <div class="pharmacy-panel" data-aos="fade-up">
            <div class="panel-head">
                <h2>Selected Test</h2>
                <p>Review your chosen lab service before booking.</p>
            </div>
            <div class="payment-total-card">
                <span><?php echo hms_e($selectedTest['testCategory']); ?></span>
                <strong>Rs. <?php echo hms_e(number_format((float) $selectedTest['price'], 2)); ?></strong>
            </div>
            <div class="lab-book-summary">
                <h3><?php echo hms_e($selectedTest['testName']); ?></h3>
                <p><?php echo hms_e(isset($selectedTest['description']) ? $selectedTest['description'] : 'Trusted hospital diagnostic support.'); ?></p>
            </div>
        </div>

        <div class="pharmacy-panel" data-aos="fade-up" data-aos-delay="100">
            <div class="panel-head">
                <h2>Book Test</h2>
                <p>Choose your preferred sample collection time.</p>
            </div>
            <form method="post" class="payment-form">
                <input class="lab-filter-select" type="text" name="patient_name" placeholder="Patient name">
                <input class="lab-filter-select" type="text" name="patient_phone" placeholder="Phone number">
                <input class="lab-filter-select" type="date" name="appointment_date" required>
                <select class="lab-filter-select" name="time_slot" required>
                    <option value="">Select Time Slot</option>
                    <option value="08:00 AM - 09:00 AM">08:00 AM - 09:00 AM</option>
                    <option value="10:00 AM - 11:00 AM">10:00 AM - 11:00 AM</option>
                    <option value="12:00 PM - 01:00 PM">12:00 PM - 01:00 PM</option>
                    <option value="03:00 PM - 04:00 PM">03:00 PM - 04:00 PM</option>
                </select>
                <button type="submit" class="btn-main payment-submit" name="book_lab_test">Confirm Booking</button>
            </form>
        </div>
    </section>
    <?php else: ?>
        <div class="alert-banner alert-error" data-aos="fade-up">No lab test is available right now. Please add tests in the database.</div>
    <?php endif; ?>
</main>
<?php include('footer.php'); ?>
