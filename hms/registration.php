<?php
session_start();
include_once('include/config.php');

$errorMessage = '';
$successMessage = '';
$formData = array(
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'dob' => '',
    'gender' => '',
    'address' => '',
    'blood_group' => '',
    'emergency_contact' => '',
);
$generatedPatientId = 'PAT' . random_int(1000, 9999);
$debugMode = isset($_GET['debug']) && $_GET['debug'] === '1';

function registration_user_columns()
{
    static $columns = null;

    if (is_array($columns)) {
        return $columns;
    }

    $columns = array();

    try {
        $result = mysqli_query($GLOBALS['con'], "SHOW COLUMNS FROM users");
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row['Field'];
        }
    } catch (Throwable $exception) {
        $columns = array('fullname', 'address', 'city', 'gender', 'email', 'password');
    }

    return $columns;
}

if (isset($_POST['submit'])) {
    foreach ($formData as $key => $value) {
        $formData[$key] = isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
    }

    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';

    if ($password !== $confirmPassword) {
        $errorMessage = 'Password and confirm password do not match.';
    } elseif ($formData['full_name'] === '' || $formData['phone'] === '' || $formData['address'] === '' || $formData['gender'] === '') {
        $errorMessage = 'Please fill in all required fields.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } else {
        if ($errorMessage === '') {
            $availableColumns = registration_user_columns();
            $insertData = array(
                'patient_id' => $generatedPatientId,
                'fullname' => $formData['full_name'],
                'address' => $formData['address'],
                'city' => $formData['address'],
                'gender' => $formData['gender'],
                'email' => $formData['email'],
                'password' => md5($password),
                'phone' => $formData['phone'],
                'dob' => $formData['dob'],
                'blood_group' => $formData['blood_group'],
                'emergency_contact' => $formData['emergency_contact'],
            );

            $fields = array();
            $placeholders = array();
            $values = array();

            foreach ($insertData as $column => $value) {
                if (in_array($column, $availableColumns, true)) {
                    $fields[] = $column;
                    $placeholders[] = '?';
                    $values[] = $value;
                }
            }

            if ($fields) {
                $emailCheck = mysqli_prepare(
                    $con,
                    "SELECT id FROM users WHERE email = ? LIMIT 1"
                );
                if ($emailCheck) {
                    mysqli_stmt_bind_param($emailCheck, 's', $formData['email']);
                    mysqli_stmt_execute($emailCheck);
                    mysqli_stmt_store_result($emailCheck);

                    if (mysqli_stmt_num_rows($emailCheck) > 0) {
                        $errorMessage = 'This email address is already registered.';
                    }

                    mysqli_stmt_close($emailCheck);
                }

                if ($errorMessage === '') {
                    $sql = "INSERT INTO users(" . implode(',', $fields) . ") VALUES(" . implode(',', $placeholders) . ")";
                    $statement = mysqli_prepare($con, $sql);

                    if ($statement) {
                        $types = str_repeat('s', count($values));
                        mysqli_stmt_bind_param($statement, $types, ...$values);
                        $query = mysqli_stmt_execute($statement);

                        if ($query) {
                            $userId = mysqli_insert_id($con);

                            $_SESSION['login'] = $formData['email'];
                            $_SESSION['id'] = $userId;
                            $_SESSION['name'] = $formData['full_name'];

                            $uip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
                            $status = 1;
                            $userLogStatement = mysqli_prepare(
                                $con,
                                "INSERT INTO userlog(uid, username, userip, status) VALUES(?, ?, ?, ?)"
                            );

                            if ($userLogStatement) {
                                mysqli_stmt_bind_param($userLogStatement, 'issi', $userId, $formData['email'], $uip, $status);
                                mysqli_stmt_execute($userLogStatement);
                                mysqli_stmt_close($userLogStatement);
                            }

                            header('Location: dashboard.php');
                            exit;
                        }

                        $errorMessage = 'Registration failed: ' . mysqli_stmt_error($statement);
                        mysqli_stmt_close($statement);
                    } else {
                        $errorMessage = 'Unable to prepare registration query: ' . mysqli_error($con);
                    }
                }
            } else {
                $errorMessage = 'No matching database fields were found for registration.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

	<head>
		<title>User Registration</title>
		
		<link href="http://fonts.googleapis.com/css?family=Lato:300,400,400italic,600,700|Raleway:300,400,500,600,700|Crete+Round:400italic" rel="stylesheet" type="text/css" />
		<link rel="stylesheet" href="vendor/bootstrap/css/bootstrap.min.css">
		<link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
		<link rel="stylesheet" href="vendor/themify-icons/themify-icons.min.css">
		<link href="vendor/animate.css/animate.min.css" rel="stylesheet" media="screen">
		<link href="vendor/perfect-scrollbar/perfect-scrollbar.min.css" rel="stylesheet" media="screen">
		<link href="vendor/switchery/switchery.min.css" rel="stylesheet" media="screen">
		<link rel="stylesheet" href="assets/css/styles.css">
		<link rel="stylesheet" href="assets/css/plugins.css">
		<link rel="stylesheet" href="assets/css/themes/theme-1.css" id="skin_color" />
		<link rel="stylesheet" href="assets/css/auth-modern.css" />
		
		<script type="text/javascript">
function validateRegistration()
{
 var passwordField = document.getElementById("pass");
 var confirmField = document.getElementById("cpass");
 var submitButton = document.getElementById("submit");

 if(passwordField.value !== confirmField.value)
{
alert("Passwords do not match");
confirmField.focus();
return false;
}
 if (submitButton) {
 submitButton.disabled = true;
 submitButton.innerHTML = 'Creating...';
 }
return true;
}

function checkPassword() {
 var pass = document.getElementById("pass");
 var msg = document.getElementById("passwordStrength");
 if (!pass || !msg) {
 return;
 }
 if (pass.value.length === 0) {
 msg.innerHTML = '';
 msg.className = 'field-note';
 } else if (pass.value.length < 6) {
 msg.innerHTML = 'Weak password';
 msg.className = 'field-note weak';
 } else {
 msg.innerHTML = 'Strong password';
 msg.className = 'field-note strong';
 }
}

function togglePassword(fieldId, toggleButton) {
 var field = document.getElementById(fieldId);
 if (!field) {
 return;
 }
 if (field.type === "password") {
 field.type = "text";
 toggleButton.innerHTML = '<i class="fa fa-eye-slash"></i>';
 } else {
 field.type = "password";
 toggleButton.innerHTML = '<i class="fa fa-eye"></i>';
 }
}

function validateEmailField(input) {
 if (!input) {
 return;
 }
 if (input.value.trim() === '') {
 input.classList.remove('field-valid', 'field-invalid');
 return;
 }
 if (input.value.indexOf('@') === -1) {
 input.classList.add('field-invalid');
 input.classList.remove('field-valid');
 } else {
 input.classList.add('field-valid');
 input.classList.remove('field-invalid');
 }
}
</script>
	</head>

	<body class="login auth-page">
		<div class="auth-shell">
			<div class="auth-backdrop auth-backdrop-one"></div>
			<div class="auth-backdrop auth-backdrop-two"></div>
			<div class="row auth-row-single">
				<div class="main-login auth-main-centered col-xs-12 col-sm-10 col-sm-offset-1 col-md-8 col-md-offset-2 col-lg-12 col-lg-offset-0">
					<div class="logo margin-top-30 auth-logo">
						<a href="../index.php"><h2>HMS | Patient Onboarding</h2></a>
					</div>

					<div class="box-register form-box">
						<?php if ($errorMessage): ?>
							<div class="auth-alert auth-alert-error"><?php echo hms_e($errorMessage); ?></div>
						<?php elseif ($successMessage): ?>
							<div class="auth-alert auth-alert-success"><?php echo hms_e($successMessage); ?></div>
						<?php endif; ?>
						<?php if ($debugMode && $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
							<div class="auth-alert auth-alert-success"><pre><?php print_r($_POST); ?></pre></div>
						<?php endif; ?>

						<form name="registration" id="registration" method="post" onsubmit="return validateRegistration();">
							<fieldset>
								<h3 class="auth-form-title">Create Your Care Profile</h3>
								<p class="section-copy">Set up your patient access in one guided form.</p>
								<div class="form-progress">
									<div class="step active">1</div>
									<div class="progress-line"></div>
									<div class="step active">2</div>
									<div class="progress-line"></div>
									<div class="step">3</div>
								</div>
								<div class="patient-id-chip">Assigned Patient ID: <strong><?php echo hms_e($generatedPatientId); ?></strong></div>

								<h4 class="form-section-title">Personal Snapshot</h4>
								<div class="form-grid">
									<div class="form-group">
										<span class="input-icon">
											<input type="text" class="form-control" name="full_name" placeholder="Full Name *" value="<?php echo hms_e($formData['full_name']); ?>" required>
											<i class="fa fa-user"></i>
										</span>
									</div>
									<div class="form-group">
										<span class="input-icon">
											<input type="email" class="form-control" name="email" id="email" onblur="userAvailability()" onkeyup="validateEmailField(this)" placeholder="Email *" value="<?php echo hms_e($formData['email']); ?>" required>
											<i class="fa fa-envelope"></i>
										</span>
										<span id="user-availability-status1" class="availability-note"></span>
									</div>
									<div class="form-group">
										<span class="input-icon">
											<input type="text" class="form-control" name="phone" placeholder="Phone Number *" value="<?php echo hms_e($formData['phone']); ?>" required>
											<i class="fa fa-phone"></i>
										</span>
									</div>
									<div class="form-group">
										<span class="input-icon">
											<input type="date" class="form-control" name="dob" value="<?php echo hms_e($formData['dob']); ?>" required>
											<i class="fa fa-calendar"></i>
										</span>
									</div>
								</div>

								<h4 class="form-section-title">Health Basics</h4>
								<div class="form-grid">
									<div class="form-group">
										<label class="block">Gender <span class="required-star">*</span></label>
										<select name="gender" class="form-control" required>
											<option value="">Select Gender</option>
											<option value="male" <?php echo $formData['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
											<option value="female" <?php echo $formData['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
										</select>
									</div>
									<div class="form-group form-group-stacked">
										<label class="block">Blood Group <span class="required-star">*</span></label>
										<span class="input-icon">
											<input type="text" class="form-control" name="blood_group" placeholder="Enter blood group" value="<?php echo hms_e($formData['blood_group']); ?>" title="Example: A+, B+, O-, AB+" required>
											<i class="fa fa-tint"></i>
										</span>
										<span class="field-note">Example: A+, B+, O-, AB+</span>
									</div>
								</div>

								<div class="form-group">
									<span class="input-icon">
										<textarea class="form-control auth-textarea" name="address" placeholder="Address *" required><?php echo hms_e($formData['address']); ?></textarea>
										<i class="fa fa-map-marker"></i>
									</span>
								</div>

								<div class="form-grid">
									<div class="form-group">
										<span class="input-icon">
											<input type="text" class="form-control" name="emergency_contact" placeholder="Emergency Contact *" value="<?php echo hms_e($formData['emergency_contact']); ?>" required>
											<i class="fa fa-ambulance"></i>
										</span>
									</div>
								</div>

								<h4 class="form-section-title">Secure Access</h4>
								<p class="section-copy">Choose a password for appointments, records, and support.</p>

								<div class="form-grid">
									<div class="form-group">
										<span class="input-icon password-wrap">
											<input type="password" class="form-control" id="pass" name="password" placeholder="Password *" onkeyup="checkPassword()" required>
											<i class="fa fa-lock"></i>
											<button type="button" class="password-toggle" onclick="togglePassword('pass', this)"><i class="fa fa-eye"></i></button>
										</span>
										<span id="passwordStrength" class="field-note"></span>
									</div>
									<div class="form-group">
										<span class="input-icon password-wrap">
											<input type="password" class="form-control" id="cpass" name="confirm_password" placeholder="Confirm Password *" required>
											<i class="fa fa-lock"></i>
											<button type="button" class="password-toggle" onclick="togglePassword('cpass', this)"><i class="fa fa-eye"></i></button>
										</span>
									</div>
								</div>

								<div class="form-group">
									<div class="checkbox clip-check check-primary">
										<input type="checkbox" id="agree" value="agree" checked="true" readonly="true">
										<label for="agree">I agree</label>
									</div>
								</div>

								<div class="form-endcap">
									<div class="form-endcap-copy">
										<h5>Why finish setup now?</h5>
										<p>Once registered, you can use one login for visits, follow-ups, and patient support.</p>
									</div>
									<div class="form-endcap-points">
										<span>Appointment ready</span>
										<span>Profile stored safely</span>
										<span>Faster check-in</span>
									</div>
								</div>

								<div class="form-actions">
									<p>
										Already have an account?
										<a href="user-login.php">Log-in</a>
									</p>
									<button type="submit" class="btn btn-primary" id="submit" name="submit">
										Create Account <i class="fa fa-arrow-circle-right"></i>
									</button>
								</div>
							</fieldset>
						</form>

						<div class="copyright">
							&copy; <span class="current-year"></span><span class="text-bold text-uppercase"> HMS</span>. <span>All rights reserved</span>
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
		
	<script>
function userAvailability() {
jQuery.ajax({
url: "check_availability.php",
data:'email='+$("#email").val(),
type: "POST",
success:function(data){
$("#user-availability-status1").html(data);
},
error:function (){}
});
}
</script>	
		
	</body>
</html>
