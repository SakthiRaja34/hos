<?php
session_start();
include("include/config.php");
error_reporting(0);
if (isset($_POST['submit'])) {
    $uname = $_POST['username'];
    $dpassword = md5($_POST['password']);
    $ret = mysqli_query($con, "SELECT * FROM doctors WHERE docEmail='$uname' and password='$dpassword'");
    $num = mysqli_fetch_array($ret);
    if ($num > 0) {
        $_SESSION['dlogin'] = $_POST['username'];
        $_SESSION['id'] = $num['id'];
        $uid = $num['id'];
        $uip = $_SERVER['REMOTE_ADDR'];
        $status = 1;
        mysqli_query($con, "insert into doctorslog(uid,username,userip,status) values('$uid','$uname','$uip','$status')");
        header("location:dashboard.php");
        exit;
    } else {
        $uip = $_SERVER['REMOTE_ADDR'];
        $status = 0;
        mysqli_query($con, "insert into doctorslog(username,userip,status) values('$uname','$uip','$status')");
        echo "<script>alert('Invalid username or password');</script>";
        echo "<script>window.location.href='index.php'</script>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Doctor Login</title>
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
                radial-gradient(circle at top right, rgba(56, 189, 248, 0.20), transparent 30%),
                linear-gradient(135deg, #081120 0%, #0f1f36 52%, #0b5cab 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 0;
        }
        .doctor-login-shell {
            width: 100%;
            max-width: 1180px;
            margin: 0 auto;
            padding: 0 15px;
        }
        .doctor-login-card {
            overflow: hidden;
            border-radius: 30px;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 30px 80px rgba(3, 10, 24, 0.35);
        }
        .doctor-login-brand {
            position: relative;
            min-height: 640px;
            padding: 56px 48px;
            color: #fff;
            background:
                linear-gradient(160deg, rgba(7, 18, 36, 0.90), rgba(8, 81, 156, 0.78)),
                url('assets/images/images.jpg') center/cover no-repeat;
        }
        .doctor-login-brand:after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(17, 24, 39, 0.05), rgba(15, 23, 42, 0.55));
        }
        .doctor-login-brand > * {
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
            margin-bottom: 24px;
        }
        .doctor-login-brand h1 {
            color: #fff;
            font-size: 3.2rem;
            line-height: 1.08;
            font-weight: 700;
            margin-bottom: 18px;
        }
        .doctor-login-brand p {
            color: rgba(255, 255, 255, 0.82);
            font-size: 1rem;
            line-height: 1.9;
            max-width: 480px;
        }
        .doctor-login-highlights {
            margin-top: 42px;
        }
        .doctor-login-highlights li {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
        }
        .doctor-login-highlights span {
            width: 40px;
            height: 40px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.14);
            color: #67e8f9;
        }
        .doctor-login-panel {
            min-height: 640px;
            padding: 52px 46px;
            background: linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .doctor-login-top {
            margin-bottom: 30px;
        }
        .doctor-login-top .back-link {
            color: #0f766e;
            font-weight: 600;
            margin-bottom: 18px;
            display: inline-block;
        }
        .doctor-login-top h2 {
            font-size: 2.2rem;
            color: #0f172a;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .doctor-login-top p {
            color: #64748b;
            font-size: 0.98rem;
        }
        .doctor-form-shell {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 18px 50px rgba(15, 23, 42, 0.08);
        }
        .doctor-form-shell legend {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            border: 0;
            margin-bottom: 10px;
        }
        .doctor-form-shell .intro-copy {
            color: #64748b;
            margin-bottom: 26px;
        }
        .doctor-form-shell .form-group {
            margin-bottom: 18px;
        }
        .doctor-form-shell .input-icon {
            position: relative;
            display: block;
        }
        .doctor-form-shell .input-icon i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #0ea5e9;
            font-size: 15px;
        }
        .doctor-form-shell .form-control {
            height: 56px;
            border-radius: 16px;
            border: 1px solid #d7e3f0;
            background: #f8fbff;
            box-shadow: none;
            padding-left: 48px;
            font-size: 15px;
        }
        .doctor-form-shell .form-control:focus {
            border-color: #38bdf8;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.12);
        }
        .doctor-login-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 12px;
            flex-wrap: wrap;
        }
        .doctor-login-actions a {
            color: #0f766e;
            font-weight: 600;
        }
        .doctor-login-actions .btn {
            border: 0;
            border-radius: 999px;
            padding: 14px 28px;
            font-weight: 600;
            font-size: 15px;
            background: linear-gradient(135deg, #0ea5e9, #14b8a6);
            box-shadow: 0 16px 35px rgba(14, 165, 233, 0.24);
        }
        .doctor-login-footer {
            margin-top: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            color: #64748b;
            font-size: 13px;
        }
        .doctor-login-footer strong {
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .doctor-login-footer .status-tag {
            padding: 8px 14px;
            border-radius: 999px;
            background: #ecfeff;
            color: #0f766e;
            font-weight: 600;
        }
        .login-error-copy {
            color: #dc2626;
            font-weight: 600;
            display: block;
            margin-top: 8px;
        }
        @media (max-width: 991px) {
            .doctor-login-brand,
            .doctor-login-panel {
                min-height: auto;
                padding: 36px 28px;
            }
            .doctor-login-brand h1 {
                font-size: 2.4rem;
            }
        }
        @media (max-width: 575px) {
            .doctor-form-shell {
                padding: 22px 18px;
            }
            .doctor-login-panel,
            .doctor-login-brand {
                padding: 28px 18px;
            }
            .doctor-login-top h2 {
                font-size: 1.85rem;
            }
            .doctor-login-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .doctor-login-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body class="login">
    <div class="doctor-login-shell">
        <div class="doctor-login-card">
            <div class="row no-margin">
                <div class="col-lg-6 no-padding">
                    <div class="doctor-login-brand">
                        <div class="brand-pill">
                            <i class="fa fa-user-md"></i>
                            <span>Doctor workspace</span>
                        </div>
                        <h1>Doctor Login Portal for Faster Clinical Workflow</h1>
                        <p>Access appointments, patient records, medical history, and day-to-day hospital operations from one cleaner dashboard experience.</p>
                        <ul class="doctor-login-highlights">
                            <li><span><i class="fa fa-calendar-check-o"></i></span> Manage appointment schedules and tokens</li>
                            <li><span><i class="fa fa-file-text-o"></i></span> Review EMR notes and treatment history</li>
                            <li><span><i class="fa fa-line-chart"></i></span> Work inside a more modern hospital system</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-6 no-padding">
                    <div class="doctor-login-panel">
                        <div class="doctor-login-top">
                            <a href="../../index.php" class="back-link"><i class="fa fa-arrow-left"></i> Back to homepage</a>
                            <h2>HMS Doctor Login</h2>
                            <p>Sign in securely to continue to your doctor dashboard.</p>
                        </div>

                        <div class="doctor-form-shell">
                            <form class="form-login" method="post">
                                <fieldset>
                                    <legend>Sign in to your account</legend>
                                    <p class="intro-copy">
                                        Use your registered doctor email and password to continue.
                                        <span class="login-error-copy"><?php echo $_SESSION['errmsg']; ?><?php echo $_SESSION['errmsg'] = ""; ?></span>
                                    </p>

                                    <div class="form-group">
                                        <span class="input-icon">
                                            <input type="text" class="form-control" name="username" placeholder="Doctor email" required>
                                            <i class="fa fa-envelope"></i>
                                        </span>
                                    </div>

                                    <div class="form-group">
                                        <span class="input-icon">
                                            <input type="password" class="form-control password" name="password" placeholder="Password" required>
                                            <i class="fa fa-lock"></i>
                                        </span>
                                    </div>

                                    <div class="doctor-login-actions">
                                        <a href="forgot-password.php">Forgot Password?</a>
                                        <button type="submit" class="btn btn-primary" name="submit">
                                            Login <i class="fa fa-arrow-circle-right"></i>
                                        </button>
                                    </div>
                                </fieldset>
                            </form>

                            <div class="doctor-login-footer">
                                <strong>Hospital Management System</strong>
                                <span class="status-tag">Secure Doctor Access</span>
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
