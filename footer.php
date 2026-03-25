    <footer>
        <div class="footer-shell">
            <div class="footer-brand">
                <div class="footer-logo"><i class="fas fa-heartbeat"></i></div>
                <div>
                    <h3>HMS</h3>
                    <p>Modern hospital workflows for appointments, diagnostics, pharmacy support, and urgent care access.</p>
                </div>
            </div>
            <div class="footer-links">
                <a href="index.php#home"><i class="fas fa-angle-right"></i> Home</a>
                <a href="consultation.php"><i class="fas fa-angle-right"></i> Consultation</a>
                <a href="pharmacy.php"><i class="fas fa-angle-right"></i> Pharmacy</a>
                <a href="lab.php"><i class="fas fa-angle-right"></i> Lab Tests</a>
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
            var menuToggle = document.querySelector('.menu-toggle');
            var navLinks = document.querySelector('.nav-links');

            function onScroll() {
                if (!navbar) {
                    return;
                }
                if (window.scrollY > 20) {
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
    </script>
</body>
</html>
