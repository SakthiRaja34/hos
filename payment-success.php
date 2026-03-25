<?php
session_start();
include_once('pharmacy-data.php');

$token = isset($_GET['token']) ? trim((string) $_GET['token']) : '';
$allowedToken = isset($_SESSION['verified_payment_token']) ? (string) $_SESSION['verified_payment_token'] : '';
$attempt = $token !== '' ? pharmacy_get_payment_attempt($token) : false;

if ($token === '' || $allowedToken === '' || !hash_equals($allowedToken, $token) || !$attempt || $attempt['status'] !== 'success') {
    header('Location: payment.php');
    exit;
}

$pageTitle = 'Payment Success | HMS';
$activePage = 'pharmacy';
include('navbar.php');
unset($_SESSION['verified_payment_token']);
?>
<main class="service-page-wrap payment-page">
    <section class="service-hero payment-hero" data-aos="fade-up">
        <div class="service-hero-copy">
            <span class="service-kicker">Payment Verified</span>
            <h1>Your payment has been confirmed securely.</h1>
            <p>The order was created only after backend verification of the gateway response.</p>
        </div>
    </section>

    <div class="alert-banner alert-success" data-aos="fade-up">
        Payment successful. Order ID: <?php echo hms_e((string) $attempt['orderId']); ?>
    </div>

    <section class="pharmacy-module-grid payment-layout">
        <div class="pharmacy-panel" data-aos="fade-up">
            <div class="panel-head">
                <h2>Payment Summary</h2>
                <p>Your verified transaction details are shown below.</p>
            </div>
            <div class="cart-list payment-cart-list">
                <div class="cart-item">
                    <div>
                        <strong>Method</strong>
                        <span><?php echo hms_e($attempt['paymentMethod']); ?></span>
                    </div>
                    <span>Rs. <?php echo hms_e(number_format((float) $attempt['amount'], 2)); ?></span>
                </div>
                <div class="cart-item">
                    <div>
                        <strong>Gateway Payment ID</strong>
                        <span><?php echo hms_e((string) $attempt['gatewayPaymentId']); ?></span>
                    </div>
                </div>
            </div>
            <div class="cart-actions">
                <a class="btn-main" href="pharmacy.php">Back to Pharmacy</a>
            </div>
        </div>
    </section>
</main>
<?php include('footer.php'); ?>
