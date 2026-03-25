<?php
session_start();
include_once('pharmacy-data.php');

$pageTitle = 'Pharmacy | HMS';
$activePage = 'pharmacy';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

$alertMessage = '';
$alertType = 'success';
$uploadMessage = '';

if (isset($_POST['upload'])) {
    $patientName = trim(isset($_POST['patient_name']) ? (string) $_POST['patient_name'] : '');
    $prescriptionMedicines = pharmacy_normalize_prescription_medicines(
        isset($_POST['medicine_name']) ? $_POST['medicine_name'] : array(),
        isset($_POST['dosage']) ? $_POST['dosage'] : array(),
        isset($_POST['timing']) ? $_POST['timing'] : array()
    );

    if (!empty($_FILES['prescription']['name']) && is_uploaded_file($_FILES['prescription']['tmp_name'])) {
        $originalName = basename((string) $_FILES['prescription']['name']);
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '-', $originalName);
        $targetName = time() . '-' . $safeName;
        $targetPath = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $targetName;

        if (move_uploaded_file($_FILES['prescription']['tmp_name'], $targetPath)) {
            if (pharmacy_save_prescription($patientName, $safeName, 'uploads/' . $targetName, $prescriptionMedicines)) {
                $uploadMessage = 'Prescription and medicines saved successfully.';
            } else {
                $uploadMessage = 'Prescription saved file upload, but database save failed. Please try again.';
                $alertType = 'error';
            }
        } else {
            $uploadMessage = 'Prescription upload failed. Please try again.';
            $alertType = 'error';
        }
    } else {
        $uploadMessage = 'Please choose a prescription file before uploading.';
        $alertType = 'error';
    }
}

$medicines = pharmacy_get_medicines();
$cartItems = pharmacy_get_cart_items();
$cartTotal = pharmacy_get_cart_total($cartItems);

$orderHistory = pharmacy_get_order_history();
$prescriptions = pharmacy_get_prescriptions(5);

include('navbar.php');
?>
<main class="service-page-wrap pharmacy-page">
    <section class="service-hero service-hero-pharmacy" data-aos="fade-up">
        <div class="service-hero-copy">
            <span class="service-kicker">Pharmacy Support</span>
            <h1>Manage medicines, uploads, and orders in one place.</h1>
            <p>A mini pharmacy system with medicine search, stock visibility, cart actions, prescription upload, and order history.</p>
            <div class="hero-actions">
                <a href="#medicine-search" class="btn-main">Search Medicines</a>
                <a href="#cart-section" class="btn-outline service-outline-dark">View Cart</a>
            </div>
            <div class="hero-mini-stats">
                <div><strong><?php echo count($medicines); ?></strong><span>Medicines listed</span></div>
                <div><strong><?php echo count($cartItems); ?></strong><span>Items in cart</span></div>
                <div><strong><?php echo count($orderHistory); ?></strong><span>Recent orders</span></div>
            </div>
        </div>
    </section>

    <?php if ($alertMessage || $uploadMessage): ?>
        <div class="alert-banner <?php echo $alertType === 'error' ? 'alert-error' : 'alert-success'; ?>" data-aos="fade-up">
            <?php echo hms_e($alertMessage ?: $uploadMessage); ?>
        </div>
    <?php endif; ?>

    <section class="service-content-section">
        <div class="section-head" data-aos="fade-up">
            <h2>Pharmacy Services</h2>
            <p>Useful features that make the pharmacy page feel closer to a real hospital workflow.</p>
        </div>
        <div class="service-detail-grid pharmacy-feature-grid">
            <article class="service-detail-card pharmacy-feature-card" data-aos="fade-up">
                <div class="service-detail-icon"><i class="fas fa-search"></i></div>
                <div>
                    <h3>Medicine Search</h3>
                    <p>Search medicines instantly and surface pricing information without leaving the page.</p>
                </div>
            </article>
            <article class="service-detail-card pharmacy-feature-card" data-aos="fade-up" data-aos-delay="100">
                <div class="service-detail-icon"><i class="fas fa-cart-plus"></i></div>
                <div>
                    <h3>Cart and Order Flow</h3>
                    <p>Add medicines into a simple cart and place a pharmacy order with status tracking.</p>
                </div>
            </article>
            <article class="service-detail-card pharmacy-feature-card" data-aos="fade-up" data-aos-delay="200">
                <div class="service-detail-icon"><i class="fas fa-file-upload"></i></div>
                <div>
                    <h3>Prescription Upload</h3>
                    <p>Upload prescription files for pharmacist review and better medication verification.</p>
                </div>
            </article>
        </div>
    </section>

    <section id="medicine-search" class="pharmacy-module-grid">
        <div class="pharmacy-panel" data-aos="fade-up">
            <div class="panel-head">
                <h2>Medicine Search</h2>
                <p>Search medicine names and get instant AJAX results.</p>
            </div>
            <div class="panel-chip-row">
                <span class="panel-chip">Live search</span>
                <span class="panel-chip">Quick pricing</span>
                <span class="panel-chip">Stock aware</span>
            </div>
            <div class="search-bar pharmacy-search-bar">
                <i class="fas fa-search"></i>
                <input type="text" id="search" placeholder="Search medicine..." onkeyup="searchMedicine()">
            </div>
            <div id="medicineList" class="medicine-list">
                <?php foreach (array_slice($medicines, 0, 4) as $medicine): ?>
                    <div class="medicine-result">
                        <strong><?php echo hms_e($medicine['name']); ?></strong>
                        <span>Rs. <?php echo hms_e(number_format((float) $medicine['price'], 2)); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pharmacy-panel" data-aos="fade-up" data-aos-delay="100">
            <div class="panel-head">
                <h2>Prescription Upload</h2>
                <p>Upload scanned prescriptions or images, then add the prescribed medicines below.</p>
            </div>
            <div class="panel-chip-row">
                <span class="panel-chip">JPG / PNG / PDF</span>
                <span class="panel-chip">Quick review</span>
                <span class="panel-chip">Medicine mapping</span>
            </div>
            <form method="post" enctype="multipart/form-data" class="upload-form" id="prescriptionUploadForm">
                <input type="text" name="patient_name" placeholder="Patient name" required>
                <input type="file" name="prescription" id="prescriptionFileInput" accept=".jpg,.jpeg,.png,.pdf" required>
                <div id="prescriptionMedicineSection" class="prescription-medicine-section">
                    <div class="panel-head prescription-subhead">
                        <h3>Add Medicines</h3>
                        <p>Enter tablet name, dosage, and timing for each medicine in the prescription.</p>
                    </div>
                    <div id="prescriptionMedicineRows" class="prescription-medicine-rows">
                        <div class="prescription-medicine-row">
                            <input type="text" name="medicine_name[]" placeholder="Tablet name">
                            <input type="text" name="dosage[]" placeholder="Dosage">
                            <input type="text" name="timing[]" placeholder="Timing">
                            <button type="button" class="table-action prescription-remove-btn" onclick="removeMedicineRow(this)">Remove</button>
                        </div>
                    </div>
                    <button type="button" class="btn-outline prescription-add-btn" onclick="addMedicineRow()">Add Medicine</button>
                </div>
                <button name="upload" class="btn-main" type="submit">Upload Prescription</button>
            </form>
            <?php if ($prescriptions): ?>
                <div class="upload-history">
                    <?php foreach (array_slice($prescriptions, 0, 3) as $prescription): ?>
                        <div class="upload-item">
                            <div>
                                <strong><?php echo hms_e($prescription['name']); ?></strong>
                                <span><?php echo hms_e(isset($prescription['patientName']) ? $prescription['patientName'] : 'Guest'); ?></span>
                            </div>
                            <span><?php echo hms_e((string) $prescription['medicineCount']); ?> medicines | <?php echo hms_e($prescription['uploadedAt']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="service-content-section">
        <div class="section-head" data-aos="fade-up">
            <h2>Available Medicines</h2>
            <p>Stock display, pricing, and quick add-to-cart controls.</p>
        </div>
        <div class="table-wrap" data-aos="fade-up">
            <table class="medicine-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($medicines as $medicine): ?>
                        <tr>
                            <td><?php echo hms_e($medicine['name']); ?></td>
                            <td><?php echo hms_e(isset($medicine['category']) ? $medicine['category'] : 'General'); ?></td>
                            <td>Rs. <?php echo hms_e(number_format((float) $medicine['price'], 2)); ?></td>
                            <td><?php echo hms_e((string) $medicine['stock']); ?></td>
                            <td><a class="table-action" href="add_to_cart.php?id=<?php echo (int) $medicine['id']; ?>">Add to Cart</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="cart-section" class="pharmacy-module-grid">
        <div class="pharmacy-panel" data-aos="fade-up">
            <div class="panel-head">
                <h2>Your Cart</h2>
                <p>Review selected medicines before placing an order.</p>
            </div>
            <?php if ($cartItems): ?>
                <div class="cart-list">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item">
                            <strong><?php echo hms_e($item['name']); ?></strong>
                            <span>Rs. <?php echo hms_e(number_format((float) $item['price'], 2)); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="cart-total">Total: Rs. <?php echo hms_e(number_format($cartTotal, 2)); ?></div>
                <div class="cart-actions">
                    <a class="btn-main" href="payment.php">Proceed to Payment</a>
                </div>
            <?php else: ?>
                <p class="empty-state">Your cart is empty. Add medicines from the table above.</p>
            <?php endif; ?>
        </div>

        <div class="pharmacy-panel" data-aos="fade-up" data-aos-delay="100">
            <div class="panel-head">
                <h2>Order History</h2>
                <p>Recent pharmacy orders with status updates.</p>
            </div>
            <?php if ($orderHistory): ?>
                <div class="order-history">
                    <?php foreach ($orderHistory as $order): ?>
                        <div class="order-item">
                            <div>
                                <strong>Order ID: <?php echo hms_e((string) $order['id']); ?></strong>
                                <span>Rs. <?php echo hms_e(number_format((float) $order['amount'], 2)); ?></span>
                            </div>
                            <div class="order-meta">
                                <span><?php echo hms_e(isset($order['createdAt']) ? $order['createdAt'] : date('Y-m-d H:i:s')); ?></span>
                                <span class="order-status"><?php echo hms_e(isset($order['status']) ? $order['status'] : 'Pending'); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-state">No orders yet. Place your first pharmacy order to see history here.</p>
            <?php endif; ?>
        </div>
    </section>
</main>
<script>
    function searchMedicine() {
        var input = document.getElementById('search').value;
        fetch('search_medicine.php?name=' + encodeURIComponent(input))
            .then(function (response) {
                return response.text();
            })
            .then(function (data) {
                document.getElementById('medicineList').innerHTML = data;
            });
    }

    function addMedicineRow() {
        var container = document.getElementById('prescriptionMedicineRows');
        if (!container) {
            return;
        }

        var row = document.createElement('div');
        row.className = 'prescription-medicine-row';
        row.innerHTML =
            '<input type="text" name="medicine_name[]" placeholder="Tablet name">' +
            '<input type="text" name="dosage[]" placeholder="Dosage">' +
            '<input type="text" name="timing[]" placeholder="Timing">' +
            '<button type="button" class="table-action prescription-remove-btn" onclick="removeMedicineRow(this)">Remove</button>';
        container.appendChild(row);
    }

    function removeMedicineRow(button) {
        var rows = document.querySelectorAll('.prescription-medicine-row');
        if (rows.length > 1) {
            button.parentNode.remove();
        }
    }

    (function () {
        var fileInput = document.getElementById('prescriptionFileInput');
        var medicineSection = document.getElementById('prescriptionMedicineSection');

        function toggleMedicineSection() {
            if (!fileInput || !medicineSection) {
                return;
            }

            if (fileInput.files && fileInput.files.length > 0) {
                medicineSection.classList.add('is-visible');
            } else {
                medicineSection.classList.remove('is-visible');
            }
        }

        if (fileInput) {
            fileInput.addEventListener('change', toggleMedicineSection);
            toggleMedicineSection();
        }
    }());
</script>
<?php include('footer.php'); ?>
