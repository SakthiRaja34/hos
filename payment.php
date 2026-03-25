<?php
session_start();
include_once('pharmacy-data.php');

$pageTitle = 'Payment | HMS';
$activePage = 'pharmacy';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

$cartItems = pharmacy_get_cart_items();
$cartTotal = pharmacy_get_cart_total($cartItems);
$paymentSuccess = '';
$paymentError = '';
$razorpayConfig = pharmacy_get_razorpay_config();

if (isset($_POST['place_cod_order'])) {
    $selectedMethod = isset($_POST['payment_method']) ? trim((string) $_POST['payment_method']) : '';

    if (!$cartItems) {
        $paymentError = 'Your cart is empty. Add medicines before continuing to payment.';
    } elseif ($selectedMethod !== 'Cash on Delivery') {
        $paymentError = 'Only Cash on Delivery can be completed directly on this page. UPI/Card requires verified gateway confirmation.';
    } else {
        $orderId = pharmacy_create_order($selectedMethod);

        if ($orderId) {
            $paymentSuccess = 'Order placed successfully. Payment will be collected on delivery.';
            $cartItems = array();
            $cartTotal = 0;
        } else {
            $paymentError = 'Unable to complete payment right now. Please try again.';
        }
    }
}

include('navbar.php');
?>
<main class="service-page-wrap payment-page">
    <section class="service-hero payment-hero" data-aos="fade-up">
        <div class="service-hero-copy">
            <span class="service-kicker">Secure Checkout</span>
            <h1>Complete your pharmacy payment in one clean step.</h1>
            <p>Review your order total, choose a payment method, and confirm your medicine purchase securely.</p>
        </div>
    </section>

    <?php if ($paymentSuccess || $paymentError): ?>
        <div class="alert-banner <?php echo $paymentError ? 'alert-error' : 'alert-success'; ?>" data-aos="fade-up">
            <?php echo hms_e($paymentError ?: $paymentSuccess); ?>
        </div>
    <?php endif; ?>

    <section class="pharmacy-module-grid payment-layout">
        <div class="pharmacy-panel payment-summary-panel" data-aos="fade-up">
            <div class="panel-head">
                <h2>Order Summary</h2>
                <p>Check selected medicines before final payment.</p>
            </div>

            <?php if ($cartItems): ?>
                <div class="cart-list payment-cart-list">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item">
                            <div>
                                <strong><?php echo hms_e($item['name']); ?></strong>
                                <span><?php echo hms_e(isset($item['category']) ? $item['category'] : 'General'); ?></span>
                            </div>
                            <span>Rs. <?php echo hms_e(number_format((float) $item['price'], 2)); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="payment-total-card">
                    <span>Total Payable</span>
                    <strong>Rs. <?php echo hms_e(number_format($cartTotal, 2)); ?></strong>
                </div>
            <?php else: ?>
                <p class="empty-state">Your cart is empty. Return to pharmacy and add medicines to continue.</p>
                <div class="cart-actions">
                    <a class="btn-main" href="pharmacy.php">Back to Pharmacy</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="pharmacy-panel payment-form-panel" data-aos="fade-up" data-aos-delay="100">
            <div class="panel-head">
                <h2>Payment Method</h2>
                <p>Select how you want to pay for this pharmacy order. Success is shown only after backend verification.</p>
            </div>

            <?php if ($cartItems): ?>
                <form method="post" class="payment-form" id="paymentForm">
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="UPI" checked>
                        <span>
                            <strong>UPI</strong>
                            <small>Verified through gateway callback before marking payment as success</small>
                        </span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="Card">
                        <span>
                            <strong>Debit / Credit Card</strong>
                            <small>Only confirmed after payment verification</small>
                        </span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="Cash on Delivery">
                        <span>
                            <strong>Cash on Delivery</strong>
                            <small>Pay when medicines arrive at your address</small>
                        </span>
                    </label>

                    <div class="payment-note">
                        <i class="fas fa-shield-alt"></i>
                        <span>UPI/Card orders are created only after backend confirmation. Direct access to success is blocked.</span>
                    </div>

                    <div id="paymentStatusMessage" class="empty-state"></div>
                    <button type="submit" class="btn-main payment-submit" id="paymentSubmitBtn">Proceed Securely</button>
                </form>
                <?php if (!$razorpayConfig['enabled']): ?>
                    <p class="empty-state" style="margin-top:12px;">Razorpay test keys are not configured. Add `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET` in `hms/include/config.php` to enable UPI/Card test payments.</p>
                <?php endif; ?>
            <?php else: ?>
                <p class="empty-state">No payment needed yet. Add items to your cart first.</p>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php if ($cartItems): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    (function () {
        var form = document.getElementById('paymentForm');
        var submitButton = document.getElementById('paymentSubmitBtn');
        var statusMessage = document.getElementById('paymentStatusMessage');
        var razorpayEnabled = <?php echo $razorpayConfig['enabled'] ? 'true' : 'false'; ?>;

        function setStatus(message, isError) {
            if (!statusMessage) {
                return;
            }

            statusMessage.textContent = message || '';
            statusMessage.style.color = isError ? '#991b1b' : '#475569';
        }

        function getSelectedMethod() {
            var selected = form.querySelector('input[name="payment_method"]:checked');
            return selected ? selected.value : '';
        }

        function setLoading(isLoading) {
            submitButton.disabled = isLoading;
            submitButton.textContent = isLoading ? 'Processing...' : 'Proceed Securely';
        }

        async function initiateGatewayPayment(method) {
            setLoading(true);
            setStatus('Preparing secure payment...', false);

            try {
                var initiateResponse = await fetch('payment-initiate.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ payment_method: method })
                });
                var initiateData = await initiateResponse.json();

                if (!initiateResponse.ok || !initiateData.success) {
                    throw new Error(initiateData.message || 'Unable to initiate payment.');
                }

                if (!razorpayEnabled) {
                    throw new Error('Razorpay test mode is not configured on the server.');
                }

                var options = {
                    key: initiateData.key_id,
                    amount: Math.round(Number(initiateData.amount) * 100),
                    currency: 'INR',
                    name: 'HMS Pharmacy',
                    description: 'Medicine Order Payment',
                    order_id: initiateData.razorpay_order_id,
                    method: {
                        upi: true,
                        card: true,
                        netbanking: false,
                        wallet: false,
                        emi: false
                    },
                    config: {
                        display: {
                            blocks: {
                                preferred: {
                                    name: 'Pay using UPI or Card',
                                    instruments: [
                                        { method: 'upi' },
                                        { method: 'card' }
                                    ]
                                }
                            },
                            sequence: ['block.preferred'],
                            preferences: {
                                show_default_blocks: true
                            }
                        }
                    },
                    handler: async function (response) {
                        setStatus('Verifying payment...', false);

                        var verifyResponse = await fetch('payment-verify.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                attempt_token: initiateData.attempt_token,
                                razorpay_order_id: response.razorpay_order_id,
                                razorpay_payment_id: response.razorpay_payment_id,
                                razorpay_signature: response.razorpay_signature
                            })
                        });
                        var verifyData = await verifyResponse.json();

                        if (!verifyResponse.ok || !verifyData.success) {
                            throw new Error(verifyData.message || 'Payment verification failed.');
                        }

                        window.location.href = 'payment-success.php?token=' + encodeURIComponent(verifyData.token);
                    },
                    modal: {
                        ondismiss: async function () {
                            await fetch('payment-fail.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    attempt_token: initiateData.attempt_token,
                                    reason: 'Payment popup closed by user.'
                                })
                            });
                            setLoading(false);
                            setStatus('Payment was cancelled before completion.', true);
                        }
                    },
                    theme: { color: '#2563eb' }
                };

                var razorpay = new Razorpay(options);
                razorpay.on('payment.failed', async function () {
                    await fetch('payment-fail.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            attempt_token: initiateData.attempt_token,
                            reason: 'Gateway reported payment failure.'
                        })
                    });
                    setLoading(false);
                    setStatus('Payment failed. Please try again.', true);
                });
                razorpay.open();
            } catch (error) {
                setLoading(false);
                setStatus(error.message, true);
            }
        }

        form.addEventListener('submit', function (event) {
            var method = getSelectedMethod();

            if (method === 'Cash on Delivery') {
                submitButton.name = 'place_cod_order';
                return;
            }

            event.preventDefault();
            submitButton.removeAttribute('name');
            initiateGatewayPayment(method);
        });
    }());
</script>
<?php endif; ?>
<?php include('footer.php'); ?>
