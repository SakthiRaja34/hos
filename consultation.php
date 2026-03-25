<?php
include_once('hms/include/config.php');

$pageTitle = 'Consultation | HMS';
$activePage = 'consultation';
$doctors = array();

try {
    $doctors = hms_pdo()->query(
        "SELECT doctorName, specilization, docFees
         FROM doctors
         ORDER BY doctorName ASC
         LIMIT 6"
    )->fetchAll();
} catch (Throwable $exception) {
    $doctors = array();
}

include('navbar.php');
?>
<main class="service-page-wrap">
    <section class="service-hero service-hero-consultation" data-aos="fade-up">
        <div class="service-hero-copy">
            <span class="service-kicker">Doctor Consultation</span>
            <h1>Book appointments with specialist doctors.</h1>
            <p>Find the right doctor, check specialization, and continue directly to the HMS booking flow.</p>
            <div class="hero-actions">
                <a href="hms/book-appointment.php" class="btn-main">Book Appointment</a>
                <a href="index.php#doctors" class="btn-outline service-outline-dark">View Doctors</a>
            </div>
        </div>
    </section>

    <section class="service-content-section">
        <div class="section-head" data-aos="fade-up">
            <h2>Available Doctors</h2>
            <p>Live doctor information pulled from your HMS database.</p>
        </div>
        <div class="service-detail-grid">
            <?php if ($doctors): ?>
                <?php foreach ($doctors as $index => $doctor): ?>
                    <article class="service-detail-card" data-aos="fade-up" data-aos-delay="<?php echo (int) ($index * 80); ?>">
                        <div class="service-detail-icon"><i class="fas fa-user-md"></i></div>
                        <h3><?php echo hms_e($doctor['doctorName']); ?></h3>
                        <p><?php echo hms_e($doctor['specilization']); ?></p>
                        <span class="service-meta">Consultation Fee: Rs. <?php echo hms_e($doctor['docFees']); ?></span>
                        <a href="hms/book-appointment.php" class="service-inline-link">Book Now</a>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <article class="service-detail-card" data-aos="fade-up">
                    <div class="service-detail-icon"><i class="fas fa-user-md"></i></div>
                    <h3>Doctor list unavailable</h3>
                    <p>Start MySQL and import the HMS database to show live doctor records here.</p>
                    <a href="hms/book-appointment.php" class="service-inline-link">Open Booking</a>
                </article>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php include('footer.php'); ?>
