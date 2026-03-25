(function () {
    function initShell() {
        var navbar = document.querySelector('.navbar-main');
        var menuToggle = document.querySelector('.menu-toggle');
        var navLinks = document.querySelector('.nav-links');
        var darkToggle = document.querySelector('.dark-toggle');
        var pageName = document.body.getAttribute('data-page');
        var activeLink = document.querySelector('.nav-links a[data-page="' + pageName + '"]');

        if (activeLink) {
            activeLink.classList.add('active');
        }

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

        if (darkToggle) {
            darkToggle.addEventListener('click', function () {
                document.body.classList.toggle('dark');
            });
        }

        if (window.AOS) {
            window.AOS.init({
                duration: 800,
                once: true,
                offset: 80
            });
        }
    }

    function loadPartial(selector, path) {
        var target = document.querySelector(selector);
        if (!target) {
            return Promise.resolve();
        }

        return fetch(path)
            .then(function (response) {
                return response.text();
            })
            .then(function (html) {
                target.innerHTML = html;
            });
    }

    Promise.all([
        loadPartial('[data-include="navbar"]', 'navbar.html'),
        loadPartial('[data-include="footer"]', 'footer.html')
    ]).then(initShell);
}());
