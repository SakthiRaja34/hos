<?php
session_start();
include_once('site-data.php');

$pageTitle = 'Lab Tests | HMS';
$activePage = 'lab';

$labTests = lab_get_tests();

foreach ($labTests as $index => $test) {
    if (!isset($labTests[$index]['description'])) {
        $labTests[$index]['description'] = 'Trusted lab screening with clear result reporting.';
    }
    if (!isset($labTests[$index]['popular'])) {
        $labTests[$index]['popular'] = in_array($labTests[$index]['testCategory'], array('Blood', 'Scan'), true);
    }
}

$categories = array('All', 'Blood', 'Urine', 'Scan', 'Hormone');
$popularTests = array_values(array_filter($labTests, function ($test) {
    return !empty($test['popular']);
}));

$reportStatuses = lab_get_recent_reports(3);

include('navbar.php');
?>
<main class="service-page-wrap lab-page">
    <section class="service-hero service-hero-lab" data-aos="fade-up">
        <div class="service-hero-copy">
            <span class="service-kicker">Diagnostics</span>
            <h1>Search, book, and track lab tests with a cleaner patient-friendly flow.</h1>
            <p>Explore available tests, filter by category, and move into booking and report tracking without the incomplete placeholder state.</p>
            <div class="hero-actions">
                <a href="#lab-search" class="btn-main">Explore Tests</a>
                <a href="#lab-reports" class="btn-outline service-outline-dark">View Reports</a>
            </div>
        </div>
    </section>

    <section id="lab-search" class="service-content-section">
        <div class="section-head" data-aos="fade-up">
            <h2>Available Lab Tests</h2>
            <p>Search tests, browse categories, and book diagnostics in one place.</p>
        </div>

        <div class="lab-filter-bar" data-aos="fade-up">
            <div class="search-bar lab-search-bar">
                <i class="fas fa-search"></i>
                <input type="text" id="labSearch" placeholder="Search test..." onkeyup="filterLabTests()">
            </div>
            <select id="labCategory" class="lab-filter-select" onchange="filterLabTests()">
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo strtolower(hms_e($category)); ?>"><?php echo hms_e($category); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="lab-grid" id="labGrid">
            <?php foreach ($labTests as $index => $test): ?>
                <article
                    class="lab-card"
                    data-aos="fade-up"
                    data-aos-delay="<?php echo (int) (($index % 4) * 70); ?>"
                    data-name="<?php echo strtolower(hms_e($test['testName'])); ?>"
                    data-category="<?php echo strtolower(hms_e($test['testCategory'] ?: 'general')); ?>"
                >
                    <div class="lab-card-top">
                        <span class="lab-category"><?php echo hms_e($test['testCategory'] ?: 'General'); ?></span>
                        <span class="lab-price">Rs. <?php echo hms_e(number_format((float) $test['price'], 2)); ?></span>
                    </div>
                    <h3><?php echo hms_e($test['testName']); ?></h3>
                    <p><?php echo hms_e($test['description']); ?></p>
                    <a class="btn-main lab-book-btn" href="book-test.php?id=<?php echo (int) $test['id']; ?>">Book Test</a>
                </article>
            <?php endforeach; ?>
        </div>

        <p id="labEmptyState" class="lab-empty-state" style="display:none;">No tests available for this search. Please try another category.</p>
    </section>

    <section class="pharmacy-module-grid lab-module-grid">
        <div class="pharmacy-panel" data-aos="fade-up">
            <div class="panel-head">
                <h2>Categories</h2>
                <p>Quick navigation for common diagnostic groups.</p>
            </div>
            <div class="lab-category-list">
                <span>Blood Tests</span>
                <span>Urine Tests</span>
                <span>Scans</span>
                <span>Hormone Tests</span>
                <span>Health Packages</span>
            </div>
        </div>

        <div class="pharmacy-panel" data-aos="fade-up" data-aos-delay="100">
            <div class="panel-head">
                <h2>Popular Tests</h2>
                <p>Commonly booked tests patients look for most often.</p>
            </div>
            <div class="popular-test-list">
                <?php foreach (array_slice($popularTests, 0, 4) as $test): ?>
                    <div class="popular-test-item">
                        <strong><?php echo hms_e($test['testName']); ?></strong>
                        <span>Rs. <?php echo hms_e(number_format((float) $test['price'], 2)); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="lab-reports" class="pharmacy-module-grid lab-module-grid">
        <div class="pharmacy-panel" data-aos="fade-up">
            <div class="panel-head">
                <h2>Your Reports</h2>
                <p>See the latest report status for recently booked diagnostics.</p>
            </div>
            <div class="order-history lab-report-list">
                <?php foreach ($reportStatuses as $report): ?>
                    <div class="order-item">
                        <div>
                            <strong><?php echo hms_e($report['name']); ?></strong>
                            <span><?php echo hms_e($report['bookingDate'] . (!empty($report['timeSlot']) ? ' | ' . $report['timeSlot'] : '')); ?></span>
                        </div>
                        <div class="order-meta">
                            <span class="order-status"><?php echo hms_e(ucwords(str_replace('_', ' ', $report['status']))); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pharmacy-panel" data-aos="fade-up" data-aos-delay="100">
            <div class="panel-head">
                <h2>Download Reports</h2>
                <p>Access ready reports directly from this section.</p>
            </div>
            <div class="download-report-list">
                <?php foreach ($reportStatuses as $report): ?>
                    <div class="download-report-item">
                        <div>
                            <strong><?php echo hms_e($report['name']); ?></strong>
                            <span><?php echo hms_e(ucwords(str_replace('_', ' ', $report['status']))); ?></span>
                        </div>
                        <?php if (!empty($report['reportFile'])): ?>
                            <a class="table-action" href="<?php echo hms_e($report['reportFile']); ?>" download>Download Report</a>
                        <?php else: ?>
                            <span class="report-waiting">Awaiting Report</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<script>
    function filterLabTests() {
        var search = document.getElementById('labSearch').value.toLowerCase();
        var category = document.getElementById('labCategory').value;
        var cards = document.querySelectorAll('#labGrid .lab-card');
        var visibleCount = 0;

        cards.forEach(function (card) {
            var name = card.getAttribute('data-name') || '';
            var testCategory = card.getAttribute('data-category') || '';
            var matchesSearch = name.indexOf(search) !== -1;
            var matchesCategory = category === 'all' || testCategory === category;

            if (matchesSearch && matchesCategory) {
                card.style.display = '';
                visibleCount += 1;
            } else {
                card.style.display = 'none';
            }
        });

        document.getElementById('labEmptyState').style.display = visibleCount === 0 ? 'block' : 'none';
    }
</script>
<?php include('footer.php'); ?>
