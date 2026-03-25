<?php
include_once('hms/include/config.php');

if (isset($_POST['submit'])) {
    $name = trim($_POST['fullname']);
    $email = trim($_POST['emailid']);
    $mobileno = trim($_POST['mobileno']);
    $description = trim($_POST['description']);

    if ($name && $email && $mobileno && $description) {
        $stmt = hms_pdo()->prepare(
            "INSERT INTO tblcontactus(fullname, email, contactno, message)
             VALUES (:fullname, :email, :contactno, :message)"
        );
        $stmt->execute(array(
            ':fullname' => $name,
            ':email' => $email,
            ':contactno' => $mobileno,
            ':message' => $description,
        ));

        echo "<script>alert('Your information successfully submitted');</script>";
        echo "<script>window.location.href='index.php'</script>";
        exit;
    }
}

$contactStmt = hms_pdo()->query("SELECT * FROM tblpage WHERE PageType='contactus' LIMIT 1");
$contactPage = $contactStmt->fetch();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>HMS | Hospital Management System</title>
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
<body>
    <div id="loader">
        <div class="loader-inner">
            <span class="loader-ring"></span>
            <strong>Loading HMS...</strong>
        </div>
    </div>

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
            <li><a href="#home">Home</a></li>
            <li><a href="#services">Services</a></li>
            <li><a href="#doctors">Doctors</a></li>
            <li><a href="#gallery">Gallery</a></li>
            <li><a href="#contact">Contact</a></li>
        </ul>
        <div class="nav-actions">
            <button class="dark-toggle" type="button" onclick="toggleDark()" aria-label="Toggle dark mode">
                <i class="fas fa-moon"></i>
            </button>
            <a href="hms/book-appointment.php" class="nav-btn">Book Now</a>
        </div>
    </nav>

    <section id="home" class="hero">
        <div class="hero-particle hero-particle-one"></div>
        <div class="hero-particle hero-particle-two"></div>
        <div class="hero-particle hero-particle-three"></div>
        <div class="hero-left reveal-up">
            <span class="hero-tag"><i class="fas fa-heartbeat"></i> Trusted digital care for modern hospitals</span>
            <h1>Your Health, Our Priority</h1>
            <p>Book appointments, access medical records, and find the best doctors easily.</p>
            <div class="search-bar" data-aos="fade-up">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search doctors...">
            </div>
            <div class="hero-actions">
                <a href="hms/book-appointment.php" class="btn-main">Book Appointment</a>
                <a href="#services" class="btn-outline">Our Services</a>
            </div>
            <div class="hero-feature-strip" data-aos="fade-up" data-aos-delay="120">
                <div class="hero-feature-card">
                    <span class="hero-feature-icon"><i class="fas fa-user-md"></i></span>
                    <div>
                        <strong>50+ Experts</strong>
                        <span>Specialists across departments</span>
                    </div>
                </div>
                <div class="hero-feature-card">
                    <span class="hero-feature-icon"><i class="fas fa-ambulance"></i></span>
                    <div>
                        <strong>24/7 Response</strong>
                        <span>Emergency care without delays</span>
                    </div>
                </div>
                <div class="hero-feature-card">
                    <span class="hero-feature-icon"><i class="fas fa-notes-medical"></i></span>
                    <div>
                        <strong>Digital Records</strong>
                        <span>Simple patient access and tracking</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="services" class="services section-animate">
        <div class="section-head">
            <span class="section-kicker">Core Services</span>
            <h2>Our Services</h2>
            <p>Everything patients need in one place for faster and smoother hospital access.</p>
        </div>
        <div class="service-box">
            <a href="consultation.php" class="card-box service-link reveal-up" data-aos="fade-up">
                <div class="card-icon"><i class="fas fa-stethoscope"></i></div>
                <h3>Consultation</h3>
                <p>Book specialist and general physician visits in a few clicks.</p>
                <span class="service-cta">Open Page <i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="pharmacy.php" class="card-box service-link reveal-up reveal-delay-1" data-aos="zoom-in" data-aos-delay="100">
                <div class="card-icon"><i class="fas fa-pills"></i></div>
                <h3>Pharmacy</h3>
                <p>Manage prescriptions and medicine support more easily.</p>
                <span class="service-cta">Open Page <i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="lab.php" class="card-box service-link reveal-up reveal-delay-2" data-aos="fade-up" data-aos-delay="200">
                <div class="card-icon"><i class="fas fa-vial"></i></div>
                <h3>Lab Tests</h3>
                <p>Track diagnostics, reports, and test scheduling online.</p>
                <span class="service-cta">Open Page <i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="emergency.php" class="card-box service-link reveal-up reveal-delay-3" data-aos="zoom-in" data-aos-delay="300">
                <div class="card-icon"><i class="fas fa-ambulance"></i></div>
                <h3>Emergency</h3>
                <p>Quick-response support for urgent patient care needs.</p>
                <span class="service-cta">Open Page <i class="fas fa-arrow-right"></i></span>
            </a>
        </div>
    </section>

    <section class="stats" data-aos="fade-up">
        <div><i class="fas fa-user-md"></i><strong>50+</strong><span>Doctors</span></div>
        <div><i class="fas fa-hospital-user"></i><strong>1000+</strong><span>Patients</span></div>
        <div><i class="fas fa-vials"></i><strong>20+</strong><span>Labs</span></div>
    </section>

    <section id="doctors" class="doctors section-animate">
        <div class="section-head">
            <span class="section-kicker">Specialist Team</span>
            <h2>Our Doctors</h2>
            <p>Experienced specialists ready to support modern patient care.</p>
        </div>
        <div class="doctor-grid">
            <div class="doctor-card reveal-up" data-aos="fade-up">
                <img src="assets/images/doctor.jpg" alt="Doctor">
                <h3>Dr. Raj</h3>
                <p>Cardiologist</p>
            </div>
            <div class="doctor-card reveal-up reveal-delay-1" data-aos="fade-up" data-aos-delay="120">
                <img src="assets/images/why.jpg" alt="Doctor team">
                <h3>Dr. Meera</h3>
                <p>Neurologist</p>
            </div>
            <div class="doctor-card reveal-up reveal-delay-2" data-aos="fade-up" data-aos-delay="240">
                <img src="assets/images/patient.jpg" alt="Doctor support">
                <h3>Dr. Arjun</h3>
                <p>General Physician</p>
            </div>
        </div>
    </section>

    <section id="gallery" class="gallery section-animate">
        <div class="section-head">
            <span class="section-kicker">Care Spaces</span>
            <h2>Hospital Gallery</h2>
            <p>A quick look at our care environment and medical facilities.</p>
        </div>
        <div class="gallery-grid">
            <img src="assets/images/gallery/gallery_01.jpg" alt="Hospital gallery 1">
            <img src="assets/images/gallery/gallery_02.jpg" alt="Hospital gallery 2">
            <img src="assets/images/gallery/gallery_03.jpg" alt="Hospital gallery 3">
            <img src="assets/images/gallery/gallery_04.jpg" alt="Hospital gallery 4">
        </div>
    </section>

    <section class="logins section-animate">
        <div class="section-head">
            <span class="section-kicker">Access Portals</span>
            <h2>Login Portal</h2>
            <p>Select the right login for administration, doctors, or patients.</p>
        </div>
        <div class="login-box">
            <div class="login-card reveal-up" data-aos="fade-up">
                <div class="card-icon"><i class="fas fa-hospital"></i></div>
                <h3>Admin</h3>
                <a href="hms/admin">Login</a>
            </div>
            <div class="login-card reveal-up reveal-delay-1" data-aos="fade-up" data-aos-delay="120">
                <div class="card-icon"><i class="fas fa-user-md"></i></div>
                <h3>Doctor</h3>
                <a href="hms/doctor">Login</a>
            </div>
            <div class="login-card reveal-up reveal-delay-2" data-aos="fade-up" data-aos-delay="240">
                <div class="card-icon"><i class="fas fa-procedures"></i></div>
                <h3>Patient</h3>
                <a href="hms/user-login.php">Login</a>
            </div>
        </div>
    </section>

    <section class="testimonials section-animate">
        <div class="section-head">
            <span class="section-kicker">Patient Stories</span>
            <h2>What Patients Say</h2>
            <p>Real feedback helps new patients trust the care journey.</p>
        </div>
        <div class="testimonial-grid">
            <div class="testimonial" data-aos="fade-up">
                <div class="testimonial-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <p>"Great service and doctors. The appointment process was smooth and fast."</p>
                <h4>- Kumar</h4>
            </div>
            <div class="testimonial" data-aos="fade-up" data-aos-delay="120">
                <div class="testimonial-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <p>"The staff were supportive and the records system made everything easy."</p>
                <h4>- Priya</h4>
            </div>
            <div class="testimonial" data-aos="fade-up" data-aos-delay="240">
                <div class="testimonial-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <p>"Clean experience, quick updates, and professional care from start to finish."</p>
                <h4>- Arvind</h4>
            </div>
        </div>
    </section>

    <section id="contact" class="contact section-animate">
        <div class="section-head">
            <span class="section-kicker">Contact & Visit</span>
            <h2>Find Us</h2>
            <p>Visit our hospital or send us a quick message.</p>
        </div>
        <div class="contact-layout">
            <div class="map-wrap">
                <iframe width="100%" height="300" src="https://maps.google.com/maps?q=13.0827,80.2707&output=embed" allowfullscreen="" loading="lazy"></iframe>
                <p class="address-line">Chennai, India</p>
                <?php if ($contactPage): ?>
                    <p class="contact-meta"><?php echo hms_e($contactPage['MobileNumber']); ?> | <?php echo hms_e($contactPage['Email']); ?></p>
                <?php endif; ?>
                <div class="contact-badges">
                    <span><i class="fas fa-phone-alt"></i> Fast support</span>
                    <span><i class="fas fa-clock"></i> 24/7 assistance</span>
                </div>
            </div>
            <form method="post" class="contact-form">
                <input type="text" name="fullname" placeholder="Your Name" required>
                <input type="email" name="emailid" placeholder="Your Email" required>
                <input type="text" name="mobileno" placeholder="Your Mobile Number" required>
                <textarea name="description" rows="5" placeholder="Write your message" required></textarea>
                <button type="submit" name="submit" class="btn-main">Send Message</button>
            </form>
        </div>
    </section>

    <footer>
        <div class="footer-shell">
            <div class="footer-brand">
                <div class="footer-logo"><i class="fas fa-heartbeat"></i></div>
                <div>
                    <h3>HMS</h3>
                    <p>Modern hospital access with consultations, diagnostics, pharmacy support, and patient-first digital care.</p>
                </div>
            </div>
            <div class="footer-links">
                <a href="#services"><i class="fas fa-angle-right"></i> Services</a>
                <a href="#doctors"><i class="fas fa-angle-right"></i> Doctors</a>
                <a href="#contact"><i class="fas fa-angle-right"></i> Contact</a>
            </div>
            <div class="footer-social">
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
        <p class="footer-copy">&copy; 2026 HMS | All Rights Reserved</p>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        (function () {
            var navbar = document.querySelector('.navbar-main');
            var sections = document.querySelectorAll('.section-animate');
            var menuToggle = document.querySelector('.menu-toggle');
            var navLinks = document.querySelector('.nav-links');

            function onScroll() {
                if (!navbar) {
                    return;
                }
                if (window.scrollY > 40) {
                    navbar.classList.add('navbar-scrolled');
                } else {
                    navbar.classList.remove('navbar-scrolled');
                }
            }

            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });

            if (menuToggle && navLinks) {
                menuToggle.addEventListener('click', function () {
                    navLinks.classList.toggle('show');
                });
            }

            if ('IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('in-view');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.18 });

                sections.forEach(function (section) {
                    observer.observe(section);
                });
            } else {
                sections.forEach(function (section) {
                    section.classList.add('in-view');
                });
            }

            if (window.AOS) {
                AOS.init({
                    duration: 800,
                    once: true,
                    offset: 80
                });
            }
        }());

        function toggleDark() {
            document.body.classList.toggle('dark');
        }

        window.onload = function () {
            var loader = document.getElementById('loader');
            if (loader) {
                loader.classList.add('hide');
                window.setTimeout(function () {
                    loader.style.display = 'none';
                }, 400);
            }
        };
    </script>
</body>
</html>
