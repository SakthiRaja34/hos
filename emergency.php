<?php
include_once('hms/include/config.php');

$pageTitle = 'Emergency | HMS';
$activePage = 'emergency';
include('navbar.php');
?>
<main class="service-page-wrap">
    <section class="service-hero service-hero-emergency" data-aos="fade-up">
        <div class="service-hero-copy">
            <span class="service-kicker">Emergency Care</span>
            <h1>Quick help when urgent care cannot wait.</h1>
            <p>Guide patients to emergency support, direct contacts, and priority booking routes in a calmer interface.</p>
            <div class="hero-actions">
                <a href="hms/book-appointment.php" class="btn-main">Book Emergency Visit</a>
                <a href="index.php#contact" class="btn-outline service-outline-dark">Contact Hospital</a>
            </div>
        </div>
    </section>

    <section class="service-content-section">
        <div class="section-head" data-aos="fade-up">
            <h2>Emergency Pathway</h2>
            <p>Clear actions help patients understand what to do first during urgent situations.</p>
        </div>
        <div class="service-detail-grid">
            <article class="service-detail-card" data-aos="fade-up">
                <div class="service-detail-icon"><i class="fas fa-phone-volume"></i></div>
                <h3>Call Support</h3>
                <p>Contact the hospital desk immediately for ambulance or urgent guidance.</p>
            </article>
            <article class="service-detail-card" data-aos="fade-up" data-aos-delay="100">
                <div class="service-detail-icon"><i class="fas fa-notes-medical"></i></div>
                <h3>Share Symptoms</h3>
                <p>Provide quick patient details, urgency level, and existing medical context.</p>
            </article>
            <article class="service-detail-card" data-aos="fade-up" data-aos-delay="200">
                <div class="service-detail-icon"><i class="fas fa-ambulance"></i></div>
                <h3>Fast Response</h3>
                <p>Route the patient toward emergency unit support or a priority consultation slot.</p>
            </article>
        </div>
    </section>
</main>
<?php include('footer.php'); ?>
