# Razorpay Test Mode Setup

## 1. Add Razorpay test keys

Open:

`C:\xampp\htdocs\hos\hms\include\config.php`

Update:

```php
define('RAZORPAY_KEY_ID', 'rzp_test_your_key_id');
define('RAZORPAY_KEY_SECRET', 'your_test_key_secret');
```

## 2. Enable PHP cURL in XAMPP

Open your XAMPP PHP config:

`C:\xampp\php\php.ini`

Find this line:

```ini
;extension=curl
```

Change it to:

```ini
extension=curl
```

Then restart Apache from XAMPP Control Panel.

## 3. Use test mode only

In Razorpay dashboard:

- Switch to `Test Mode`
- Copy test `Key ID`
- Copy test `Key Secret`

## 4. Payment flow in this project

- `payment.php` starts the secure checkout
- `payment-initiate.php` creates a payment attempt and Razorpay order
- `payment-verify.php` verifies the Razorpay signature in PHP
- `payment-fail.php` marks cancelled/failed attempts
- `payment-success.php` only opens after verified backend success

## 5. Important security rule

Never show payment success on button click.

Show success only after:

- Razorpay returns payment details
- PHP verifies the signature
- Backend marks the attempt as `success`

## 6. Common mistakes

- Missing `RAZORPAY_KEY_ID`
- Missing `RAZORPAY_KEY_SECRET`
- `curl` disabled in XAMPP
- Using live keys in test mode
- Redirecting to success page without backend verification
