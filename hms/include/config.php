<?php
define('DB_SERVER', 'localhost');
define('DB_SERVER_FALLBACK', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hms');
define('DB_PORT', 3306);

/*
|--------------------------------------------------------------------------
| Razorpay Test Mode
|--------------------------------------------------------------------------
| Add your Razorpay test keys here for local XAMPP development.
| Example:
| define('RAZORPAY_KEY_ID', 'rzp_test_xxxxxxxxxxxx');
| define('RAZORPAY_KEY_SECRET', 'xxxxxxxxxxxxxxxx');
*/
if (!defined('RAZORPAY_KEY_ID')) {
    define('RAZORPAY_KEY_ID', '');
}

if (!defined('RAZORPAY_KEY_SECRET')) {
    define('RAZORPAY_KEY_SECRET', '');
}

mysqli_report(MYSQLI_REPORT_OFF);

function hms_connect_mysqli()
{
    $hosts = array(DB_SERVER, DB_SERVER_FALLBACK);

    foreach ($hosts as $host) {
        try {
            $connection = @mysqli_connect($host, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            if ($connection instanceof mysqli) {
                mysqli_set_charset($connection, 'utf8mb4');
                return $connection;
            }
        } catch (Throwable $exception) {
        }
    }

    return false;
}

function hms_render_db_error()
{
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Database Connection Error</title>';
    echo '<style>body{font-family:Arial,sans-serif;background:#f5f7fb;padding:40px;color:#1f2d3d}.card{max-width:760px;margin:0 auto;background:#fff;border:1px solid #d7e1ec;border-radius:12px;padding:28px;box-shadow:0 10px 30px rgba(0,0,0,.06)}code{background:#eef3f8;padding:2px 6px;border-radius:4px}li{margin:8px 0}</style>';
    echo '</head><body><div class="card">';
    echo '<h2>Database connection failed</h2>';
    echo '<p>The Hospital Management System could not connect to MySQL on <code>localhost:3306</code>.</p>';
    echo '<p>Check these items in XAMPP:</p>';
    echo '<ol><li>Start <strong>Apache</strong> and <strong>MySQL</strong> in the XAMPP Control Panel.</li><li>Confirm the database named <code>hms</code> exists.</li><li>Import <code>hms.sql</code> if the database has not been created yet.</li><li>If MySQL uses a different port, update <code>DB_PORT</code> in the config files.</li></ol>';
    echo '</div></body></html>';
    exit;
}

$con = hms_connect_mysqli();
if (!$con) {
    hms_render_db_error();
}

function hms_pdo()
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    );

    $hosts = array(DB_SERVER, DB_SERVER_FALLBACK);
    foreach ($hosts as $host) {
        try {
            $dsn = 'mysql:host=' . $host . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        } catch (Throwable $exception) {
            $pdo = null;
        }
    }

    hms_render_db_error();

    return $pdo;
}

function hms_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
