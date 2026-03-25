<?php
session_start();
error_reporting(0);
include("include/config.php");
if (isset($_POST['submit'])) {
    $puname = $_POST['username'];
    $ppwd = md5($_POST['password']);
    $ret = mysqli_query($con, "SELECT * FROM users WHERE email='$puname' and password='$ppwd'");
    $num = mysqli_fetch_array($ret);
    if ($num > 0) {
        $_SESSION['login'] = $_POST['username'];
        $_SESSION['id'] = $num['id'];
        $pid = $num['id'];
        $uip = $_SERVER['REMOTE_ADDR'];
        $status = 1;
        mysqli_query($con, "insert into userlog(uid,username,userip,status) values('$pid','$puname','$uip','$status')");
        header("location:dashboard.php");
        exit;
    } else {
        $_SESSION['login'] = $_POST['username'];
        $uip = $_SERVER['REMOTE_ADDR'];
        $status = 0;
        mysqli_query($con, "insert into userlog(username,userip,status) values('$puname','$uip','$status')");
        echo "<script>alert('Invalid username or password');</script>";
        echo "<script>window.location.href='user-login.php'</script>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Patient Login</title>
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
                radial-gradient(circle at top left, rgba(20, 184, 166, 0.18), transparent 28%),
                radial-gradient(circle at bottom right, rgba(14, 165, 233, 0.18), transparent 32%),
                linear-gradient(135deg, #07111f 0%, #0d2038 46%, #0a6c82 100%);
            display: flex;
            align-items: stretch;
            justify-content: center;
            padding: 0;
        }
        .patient-login-shell {
            width: 100%;
            min-height: 100vh;
            margin: 0 auto;
            padding: 0;
        }
        .patient-login-card {
            min-height: 100vh;
            overflow: hidden;
            border-radius: 0;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: none;
        }
        .patient-login-card .row {
            min-height: 100vh;
            display: flex;
            flex-wrap: wrap;
        }
        .patient-login-brand {
            position: relative;
            min-height: 100vh;
            padding: 56px 48px;
            color: #fff;
            background:
                linear-gradient(160deg, rgba(8, 16, 29, 0.88), rgba(18, 111, 145, 0.72)),
                url('assets/images/images.jpg') center/cover no-repeat;
        }
        .patient-login-brand:after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(7, 17, 31, 0.05), rgba(7, 17, 31, 0.55));
        }
        .patient-login-brand > * {
            position: relative;
            z-index: 1;
        }
        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.18);
            font-size: 13px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .patient-login-brand h1 {
            color: #fff;
            font-size: 2.55rem;
            line-height: 1.08;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .patient-login-brand p {
            color: rgba(255, 255, 255, 0.82);
            font-size: 0.94rem;
            line-height: 1.75;
            max-width: 420px;
        }
        .patient-login-highlights {
            margin-top: 28px;
        }
        .patient-login-highlights li {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 14px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            font-size: 0.94rem;
        }
        .patient-login-highlights span {
            width: 34px;
            height: 34px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.14);
            color: #67e8f9;
        }
        .patient-login-panel {
            min-height: 100vh;
            padding: 48px 44px;
            background: linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .patient-login-top {
            margin-bottom: 22px;
        }
        .patient-login-top .back-link {
            color: #0f766e;
            font-weight: 600;
            margin-bottom: 18px;
            display: inline-block;
        }
        .patient-login-top h2 {
            font-size: 1.95rem;
            color: #0f172a;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .patient-login-top p {
            color: #64748b;
            font-size: 0.92rem;
        }
        .patient-form-shell {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            padding: 24px;
            box-shadow: 0 16px 42px rgba(15, 23, 42, 0.08);
        }
        .patient-form-shell legend {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f172a;
            border: 0;
            margin-bottom: 10px;
        }
        .patient-form-shell .intro-copy {
            color: #64748b;
            margin-bottom: 20px;
            font-size: 0.92rem;
        }
        .patient-form-shell .form-group {
            margin-bottom: 14px;
        }
        .patient-form-shell .input-icon {
            position: relative;
            display: block;
        }
        .patient-form-shell .input-icon i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #0ea5e9;
            font-size: 15px;
        }
        .patient-form-shell .form-control {
            height: 52px;
            border-radius: 14px;
            border: 1px solid #d7e3f0;
            background: #f8fbff;
            box-shadow: none;
            padding-left: 48px;
            font-size: 14px;
        }
        .patient-form-shell .form-control:focus {
            border-color: #38bdf8;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.12);
        }
        .patient-login-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 8px;
            flex-wrap: wrap;
        }
        .patient-login-actions a,
        .patient-register-box a {
            color: #0f766e;
            font-weight: 600;
        }
        .patient-login-actions .btn {
            border: 0;
            border-radius: 999px;
            padding: 12px 24px;
            font-weight: 600;
            font-size: 14px;
            background: linear-gradient(135deg, #0ea5e9, #14b8a6);
            box-shadow: 0 16px 35px rgba(14, 165, 233, 0.24);
        }
        .patient-register-box {
            margin-top: 18px;
            padding: 14px 16px;
            border-radius: 16px;
            background: linear-gradient(135deg, #f0fdfa, #eff6ff);
            border: 1px solid #d9f3f1;
            color: #475569;
            font-size: 0.92rem;
        }
        .patient-login-footer {
            margin-top: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            color: #64748b;
            font-size: 12px;
        }
        .patient-login-footer strong {
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.9rem;
        }
        .patient-login-footer .status-tag {
            padding: 8px 16px;
            border-radius: 999px;
            background: #ecfeff;
            color: #0f766e;
            font-weight: 600;
            font-size: 0.88rem;
        }
        .login-error-copy {
            color: #dc2626;
            font-weight: 600;
            display: block;
            margin-top: 8px;
        }
        @media (max-width: 991px) {
            .patient-login-brand,
            .patient-login-panel {
                min-height: auto;
                padding: 36px 28px;
            }
            .patient-login-shell,
            .patient-login-card,
            .patient-login-card .row {
                min-height: 100vh;
            }
            .patient-login-brand h1 {
                font-size: 2.4rem;
            }
        }
        @media (max-width: 575px) {
            body.login {
                padding: 0;
            }
            .patient-form-shell {
                padding: 22px 18px;
            }
            .patient-login-panel,
            .patient-login-brand {
                padding: 28px 18px;
            }
            .patient-login-top h2 {
                font-size: 1.85rem;
            }
            .patient-login-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .patient-login-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body class="login">
    <div class="patient-login-shell">
        <div class="patient-login-card">
            <div class="row no-margin">
                <div class="col-lg-6 no-padding">
                    <div class="patient-login-brand">
                        <div class="brand-pill">
                            <i class="fa fa-heartbeat"></i>
                            <span>Patient care portal</span>
                        </div>
                        <h1>Patient Login for Faster Access to Care</h1>
                        <p>Sign in to manage appointments, check medical records, review history, and stay connected with a modern hospital management experience.</p>
                        <ul class="patient-login-highlights">
                            <li><span><i class="fa fa-calendar-check-o"></i></span> Book and track appointments with ease</li>
                            <li><span><i class="fa fa-file-text-o"></i></span> Access records, prescriptions, and updates</li>
                            <li><span><i class="fa fa-user-circle-o"></i></span> Keep your complete patient journey in one place</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-6 no-padding">
                    <div class="patient-login-panel">
                        <div class="patient-login-top">
                            <a href="../index.php" class="back-link"><i class="fa fa-arrow-left"></i> Back to homepage</a>
                            <h2>HMS Patient Login</h2>
                            <p>Welcome back. Use your patient account to continue.</p>
                        </div>

                        <div class="patient-form-shell">
                            <form class="form-login" method="post">
                                <fieldset>
                                    <legend>Sign in to your account</legend>
                                    <p class="intro-copy">
                                        Enter your registered email and password to continue.
                                        <span class="login-error-copy"><?php echo $_SESSION['errmsg']; ?><?php echo $_SESSION['errmsg'] = ""; ?></span>
                                    </p>

                                    <div class="form-group">
                                        <span class="input-icon">
                                            <input type="email" class="form-control" name="username" placeholder="Patient email" required>
                                            <i class="fa fa-envelope"></i>
                                        </span>
                                    </div>

                                    <div class="form-group">
                                        <span class="input-icon">
                                            <input type="password" class="form-control" name="password" placeholder="Password" required>
                                            <i class="fa fa-lock"></i>
                                        </span>
                                    </div>

                                    <div class="patient-login-actions">
                                        <a href="forgot-password.php">Forgot Password?</a>
                                        <button type="submit" class="btn btn-primary" name="submit">
                                            Login <i class="fa fa-arrow-circle-right"></i>
                                        </button>
                                    </div>

                                    <div class="patient-register-box">
                                        Don't have an account yet?
                                        <a href="registration.php">Create an account</a>
                                    </div>
                                </fieldset>
                            </form>

                            <div class="patient-login-footer">
                                <strong>Hospital Management System</strong>
                                <span class="status-tag">Secure Patient Access</span>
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
