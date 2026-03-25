<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'HMS';
$activePage = isset($activePage) ? $activePage : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="assets/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/fontawsom-all.min.css">
    <link rel="stylesheet" href="assets/css/landing-med.css">
    <link rel="stylesheet" href="assets/css/landing-overrides.css">
</head>
<body class="service-page-body">
    <nav class="navbar-main">
        <a href="index.php" class="logo">
            <span class="logo-icon"><i class="fas fa-heartbeat"></i></span>
            <span class="logo-copy">
                <strong>HMS</strong>
                <small>Smart Care Portal</small>
            </span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Toggle navigation">
            <i class="fas fa-bars"></i>
        </button>
        <ul class="nav-links">
            <li><a class="<?php echo $activePage === 'home' ? 'active' : ''; ?>" href="index.php#home">Home</a></li>
            <li><a class="<?php echo $activePage === 'consultation' ? 'active' : ''; ?>" href="consultation.php">Consultation</a></li>
            <li><a class="<?php echo $activePage === 'pharmacy' ? 'active' : ''; ?>" href="pharmacy.php">Pharmacy</a></li>
            <li><a class="<?php echo $activePage === 'lab' ? 'active' : ''; ?>" href="lab.php">Lab</a></li>
            <li><a class="<?php echo $activePage === 'emergency' ? 'active' : ''; ?>" href="emergency.php">Emergency</a></li>
        </ul>
        <div class="nav-actions">
            <button class="dark-toggle" type="button" onclick="toggleDark()" aria-label="Toggle dark mode">
                <i class="fas fa-moon"></i>
            </button>
            <a href="hms/book-appointment.php" class="nav-btn">Book Now</a>
        </div>
    </nav>
