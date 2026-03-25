<?php
session_start();
error_reporting(0);
include("include/config.php");
if (isset($_POST['submit'])) {
    $uname = $_POST['username'];
    $upassword = $_POST['password'];

    $ret = mysqli_query($con, "SELECT * FROM admin WHERE username='$uname' and password='$upassword'");
    $num = mysqli_fetch_array($ret);
    if ($num > 0) {
        $_SESSION['login'] = $_POST['username'];
        $_SESSION['id'] = $num['id'];
        header("location:dashboard.php");
        exit;
    } else {
        $_SESSION['errmsg'] = "Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Login</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimum-scale=1.0, maximum-scale=1.0">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta content="" name="description" />
    <meta content="" name="author" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
        body.login {
            font-family: 'Poppins', Arial, sans-serif;
            min-height: 100vh;
            background:
                radial-gradient(circle at top right, rgba(251, 191, 36, 0.16), transparent 28%),
                radial-gradient(circle at bottom left, rgba(56, 189, 248, 0.16), transparent 30%),
                linear-gradient(135deg, #090f1a 0%, #121826 44%, #21355c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 0;
        }
        .admin-login-shell {
            width: 100%;
            max-width: 1180px;
            margin: 0 auto;
            padding: 0 15px;
        }
        .admin-login-card {
            overflow: hidden;
            border-radius: 34px;
            background:
                linear-gradient(90deg, rgba(255,255,255,0.08) 0 51%, rgba(255,255,255,0.98) 51% 100%);
            box-shadow: 0 35px 90px rgba(3, 10, 24, 0.42);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .admin-login-brand {
            position: relative;
            min-height: 640px;
            padding: 52px 44px;
            color: #fff;
            background:
                linear-gradient(160deg, rgba(10, 15, 27, 0.94), rgba(22, 35, 63, 0.82)),
                url('assets/images/images.jpg') center/cover no-repeat;
        }
        .admin-login-brand:after {
            content: "";
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at top left, rgba(255,255,255,0.08), transparent 26%),
                linear-gradient(180deg, rgba(7, 13, 24, 0.08), rgba(7, 13, 24, 0.72));
        }
        .admin-login-brand > * {
            position: relative;
            z-index: 1;
        }
        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 22px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.16);
            font-size: 13px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 28px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.14);
        }
        .admin-login-brand h1 {
            color: #fff;
            font-size: 3.15rem;
            line-height: 1.05;
            font-weight: 800;
            margin-bottom: 20px;
            max-width: 430px;
        }
        .admin-login-brand p {
            color: rgba(255, 255, 255, 0.82);
            font-size: 0.95rem;
            line-height: 1.8;
            max-width: 430px;
        }
        .admin-login-highlights {
            margin-top: 34px;
        }
        .admin-login-highlights li {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 16px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            font-size: 0.95rem;
        }
        .admin-login-highlights span {
            width: 42px;
            height: 42px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(180deg, rgba(255,255,255,0.12), rgba(255,255,255,0.06));
            color: #fcd34d;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.14);
        }
        .admin-login-panel {
            min-height: 640px;
            padding: 44px 40px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .admin-login-top {
            margin-bottom: 24px;
        }
        .admin-login-top .back-link {
            color: #1d4ed8;
            font-weight: 600;
            margin-bottom: 22px;
            display: inline-block;
            font-size: 1rem;
        }
        .admin-login-top h2 {
            font-size: 2.2rem;
            color: #0f172a;
            font-weight: 800;
            margin-bottom: 10px;
        }
        .admin-login-top p {
            color: #64748b;
            font-size: 0.96rem;
            max-width: 460px;
        }
        .admin-form-shell {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 26px;
            padding: 28px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }
        .admin-form-shell legend {
            font-size: 1.32rem;
            font-weight: 800;
            color: #0f172a;
            border: 0;
            margin-bottom: 10px;
        }
        .admin-form-shell .intro-copy {
            color: #64748b;
            margin-bottom: 22px;
            font-size: 0.94rem;
        }
        .admin-form-shell .form-group {
            margin-bottom: 16px;
        }
        .admin-form-shell .input-icon {
            position: relative;
            display: block;
        }
        .admin-form-shell .input-icon i {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #1d4ed8;
            font-size: 15px;
        }
        .admin-form-shell .form-control {
            height: 58px;
            border-radius: 18px;
            border: 1px solid #d7e3f0;
            background: #f8fbff;
            box-shadow: none;
            padding-left: 54px;
            font-size: 15px;
        }
        .admin-form-shell .form-control:focus {
            border-color: #60a5fa;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.14);
        }
        .admin-login-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .admin-login-actions .btn {
            border: 0;
            border-radius: 999px;
            padding: 13px 26px;
            font-weight: 700;
            font-size: 14px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            box-shadow: 0 18px 38px rgba(37, 99, 235, 0.22);
        }
        .admin-home-link {
            margin-top: 18px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #1d4ed8;
            font-size: 0.95rem;
        }
        .admin-login-footer {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            color: #64748b;
            font-size: 13px;
        }
        .admin-login-footer strong {
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.92rem;
        }
        .admin-login-footer .status-tag {
            padding: 10px 18px;
            border-radius: 999px;
            background: linear-gradient(135deg, #eff6ff, #eef2ff);
            color: #1d4ed8;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .admin-panel-meta {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-top: 24px;
        }
        .admin-panel-meta .meta-box {
            padding: 14px 14px;
            border-radius: 20px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(8px);
        }
        .admin-panel-meta strong {
            display: block;
            color: #fff;
            font-size: 1.05rem;
            margin-bottom: 4px;
        }
        .admin-panel-meta span {
            color: rgba(255,255,255,0.72);
            font-size: 0.8rem;
        }
        .login-error-copy {
            color: #dc2626;
            font-weight: 600;
            display: block;
            margin-top: 8px;
        }
        @media (max-width: 991px) {
            .admin-login-brand,
            .admin-login-panel {
                min-height: auto;
                padding: 36px 28px;
            }
            .admin-login-brand h1 {
                font-size: 2.4rem;
            }
            .admin-login-card {
                background: rgba(255,255,255,0.98);
            }
            .admin-panel-meta {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 575px) {
            .admin-form-shell {
                padding: 22px 18px;
            }
            .admin-login-panel,
            .admin-login-brand {
                padding: 28px 18px;
            }
            .admin-login-top h2 {
                font-size: 1.85rem;
            }
            .admin-login-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .admin-login-actions .btn {
                width: 100%;
            }
            .admin-login-shell {
                padding: 0 10px;
            }
        }
    </style>
</head>
<body class="login">
    <div class="admin-login-shell">
        <div class="admin-login-card">
            <div class="row no-margin">
                <div class="col-lg-6 no-padding">
                    <div class="admin-login-brand">
                        <div class="brand-pill">
                            <i class="fa fa-shield"></i>
                            <span>Admin control center</span>
                        </div>
                        <h1>Administrative Access for Hospital Operations</h1>
                        <p>Sign in to monitor appointments, supervise users, manage doctors, and keep the hospital management system running with full operational visibility.</p>
                        <ul class="admin-login-highlights">
                            <li><span><i class="fa fa-bar-chart"></i></span> Review system activity and analytics</li>
                            <li><span><i class="fa fa-users"></i></span> Manage users, doctors, and patient workflows</li>
                            <li><span><i class="fa fa-lock"></i></span> Centralized admin access to core modules</li>
                        </ul>
                        <div class="admin-panel-meta">
                            <div class="meta-box">
                                <strong>24/7</strong>
                                <span>Operational visibility</span>
                            </div>
                            <div class="meta-box">
                                <strong>Secure</strong>
                                <span>Role-based access</span>
                            </div>
                            <div class="meta-box">
                                <strong>Live</strong>
                                <span>System oversight</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 no-padding">
                    <div class="admin-login-panel">
                        <div class="admin-login-top">
                            <a href="../../index.php" class="back-link"><i class="fa fa-arrow-left"></i> Back to homepage</a>
                            <h2>Admin Login</h2>
                            <p>Use your administrator credentials to continue to the control dashboard.</p>
                        </div>

                        <div class="admin-form-shell">
                            <form class="form-login" method="post">
                                <fieldset>
                                    <legend>Sign in to your account</legend>
                                    <p class="intro-copy">
                                        Enter your admin username and password to continue.
                                        <span class="login-error-copy"><?php echo htmlentities($_SESSION['errmsg']); ?><?php echo htmlentities($_SESSION['errmsg'] = ""); ?></span>
                                    </p>

                                    <div class="form-group">
                                        <span class="input-icon">
                                            <input type="text" class="form-control" name="username" placeholder="Admin username" required>
                                            <i class="fa fa-user"></i>
                                        </span>
                                    </div>

                                    <div class="form-group">
                                        <span class="input-icon">
                                            <input type="password" class="form-control password" name="password" placeholder="Password" required>
                                            <i class="fa fa-lock"></i>
                                        </span>
                                    </div>

                                    <div class="admin-login-actions">
                                        <span class="text-muted">Authorized staff only</span>
                                        <button type="submit" class="btn btn-primary" name="submit">
                                            Login <i class="fa fa-arrow-circle-right"></i>
                                        </button>
                                    </div>

                                    <a href="../../index.php" class="admin-home-link">
                                        <i class="fa fa-home"></i> Back to Home Page
                                    </a>
                                </fieldset>
                            </form>

                            <div class="admin-login-footer">
                                <strong>Hospital Management System</strong>
                                <span class="status-tag">Protected Admin Access</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.min.js"></script>
    <script src="vendor/modernizr/modernizr.js"></script>
    <script src="vendor/jquery-cookie/jquery.cookie.js"></script>
    <script src="vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="vendor/switchery/switchery.min.js"></script>
    <script src="vendor/jquery-validation/jquery.validate.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/login.js"></script>
    <script>
        jQuery(document).ready(function() {
            Main.init();
            Login.init();
        });
    </script>
</body>
</html>
