<?php
// https://uc.emartgalaxy.com/admin/routes-fares.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

$success = '';
$error = '';

// ✅ Add or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup_id = $_POST['pickup_id'];
    $drop_id = $_POST['drop_id'];
    $car_id = $_POST['car_id'];
    $category_id = $_POST['category_id'];
    $fare = $_POST['fare'];
    $status = $_POST['status'];
    $id = $_POST['id'] ?? '';

    // Check for duplicates
    $check = $pdo->prepare("SELECT id FROM routes_fares WHERE pickup_id = ? AND drop_id = ? AND car_id = ? AND agent_category_id = ?" . ($id ? " AND id != ?" : ""));
    $params = [$pickup_id, $drop_id, $car_id, $category_id];
    if ($id) $params[] = $id;
    $check->execute($params);

    if ($check->rowCount() > 0) {
        $error = "🚫 This fare route already exists.";
    } else {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE routes_fares SET pickup_id = ?, drop_id = ?, car_id = ?, agent_category_id = ?, fare = ?, status = ? WHERE id = ?");
            $stmt->execute([$pickup_id, $drop_id, $car_id, $category_id, $fare, $status, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO routes_fares (pickup_id, drop_id, car_id, agent_category_id, fare, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$pickup_id, $drop_id, $car_id, $category_id, $fare, $status]);
        }
        header("Location: routes-fares.php");
        exit;
    }
}

// ✅ Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pdo->prepare("DELETE FROM routes_fares WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: routes-fares.php?success=deleted");
    exit;
}

// ✅ Toggle Status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $stmt = $pdo->prepare("SELECT status FROM routes_fares WHERE id = ?");
    $stmt->execute([$_GET['toggle']]);
    $row = $stmt->fetch();
    if ($row) {
        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE routes_fares SET status = ? WHERE id = ?")->execute([$newStatus, $_GET['toggle']]);
        header("Location: routes-fares.php?success=toggled");
        exit;
    }
}

// ✅ Edit
$editMode = false;
$editData = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM routes_fares WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editData = $stmt->fetch();
    $editMode = true;
}

// Fetch data for dropdowns
$pickups = $pdo->query("SELECT id, name FROM pickup_locations WHERE status = 'active' ORDER BY name")->fetchAll();
$cars = $pdo->query("SELECT id, name FROM cars WHERE status = 'active' ORDER BY name")->fetchAll();
$categories = $pdo->query("SELECT * FROM agent_categories ORDER BY category_name")->fetchAll();

// Routes grouped by category
$routesGrouped = [];
foreach ($categories as $cat) {
    $stmt = $pdo->prepare("SELECT rf.*, p.name AS pickup, d.name AS dropoff, c.name AS car FROM routes_fares rf
        JOIN pickup_locations p ON rf.pickup_id = p.id
        JOIN drop_locations d ON rf.drop_id = d.id
        JOIN cars c ON rf.car_id = c.id
        WHERE rf.agent_category_id = ? ORDER BY rf.id DESC");
    $stmt->execute([$cat['id']]);
    $routesGrouped[$cat['category_name']] = $stmt->fetchAll();
}

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<div class="admin-main-content">
    <div class="container-fluid px-4">
        <div class="card border-0 shadow rounded-4 p-4">
            <h4 class="fw-bold text-primary mb-4">🛣️ <?= $editMode ? 'Edit Fare Route' : 'Add Route & Fare' ?></h4>

            <?php if ($success || isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= $success ?: ($_GET['success'] === 'deleted' ? '🗑️ Fare deleted.' : '🔁 Status toggled.') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" class="row g-4">
                <?php if ($editMode): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <?php endif; ?>
                <div class="col-md-4">
                    <label class="form-label">Pickup Location</label>
                    <select name="pickup_id" class="form-select select2" id="pickupSelect" required>
                        <option value="">Select Pickup</option>
                        <?php foreach ($pickups as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= ($editMode && $editData['pickup_id'] == $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Drop-off Location</label>
                    <select name="drop_id" class="form-select select2" id="dropSelect" required>
                        <option value="">Select Drop-off</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Car Type</label>
                    <select name="car_id" class="form-select select2" required>
                        <option value="">Select Car</option>
                        <?php foreach ($cars as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($editMode && $editData['car_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fare (SAR)</label>
                    <input type="number" step="0.01" name="fare" class="form-control" placeholder="0.00" required value="<?= $editMode ? htmlspecialchars($editData['fare']) : '' ?>" />
                </div>

                <div class="col-md-4">
                    <label class="form-label">Agent Category</label>
                    <select name="category_id" class="form-select select2" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($editMode && $editData['agent_category_id'] == $cat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="active" <?= ($editMode && $editData['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($editMode && $editData['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-12 text-end">
                    <button class="btn btn-<?= $editMode ? 'warning' : 'success' ?> px-4"><?= $editMode ? '✏️ Update Fare' : '➕ Save Fare' ?></button>
                    <?php if ($editMode): ?>
                        <a href="routes-fares.php" class="btn btn-secondary ms-2">❌ Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Tabs for Categories -->
        <ul class="nav nav-pills mt-5" id="categoryTab" role="tablist">
            <?php $i = 0; foreach ($routesGrouped as $catName => $routes): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $i === 0 ? 'active' : '' ?>" id="tab-<?= $i ?>" data-bs-toggle="pill" data-bs-target="#cat-<?= $i ?>" type="button" role="tab"><?= htmlspecialchars($catName) ?></button>
                </li>
            <?php $i++; endforeach; ?>
        </ul>

        <div class="tab-content" id="categoryTabContent">
            <?php $i = 0; foreach ($routesGrouped as $catName => $routes): ?>
                <div class="tab-pane fade <?= $i === 0 ? 'show active' : '' ?>" id="cat-<?= $i ?>" role="tabpanel">
                    <div class="card border-0 shadow rounded-4 p-4 mt-4">
                        <h5 class="fw-bold text-primary mb-3">📋 <?= htmlspecialchars($catName) ?> Fares</h5>
                        <input type="text" class="form-control mb-3 w-25 search-bar" id="searchBar-<?= $i ?>" placeholder="🔍 Search...">

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped small" id="fareTable-<?= $i ?>">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th><th>Pickup</th><th>Drop-off</th><th>Car</th><th>Fare</th><th>Status</th><th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($routes)): ?>
                                        <?php foreach ($routes as $r): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($r['id']) ?></td>
                                                <td><?= htmlspecialchars($r['pickup']) ?></td>
                                                <td><?= htmlspecialchars($r['dropoff']) ?></td>
                                                <td><?= htmlspecialchars($r['car']) ?></td>
                                                <td><strong>SAR <?= number_format($r['fare'], 2) ?></strong></td>
                                                <td>
                                                    <form method="get">
                                                        <input type="hidden" name="toggle" value="<?= $r['id'] ?>">
                                                        <label class="switch">
                                                            <input type="checkbox" onchange="this.form.submit()" <?= $r['status'] === 'active' ? 'checked' : '' ?>>
                                                            <span class="slider round"></span>
                                                        </label>
                                                    </form>
                                                </td>
                                                <td>
                                                    <a href="?edit=<?= $r['id'] ?>" class="btn btn-sm btn-warning">✏️</a>
                                                    <a href="?delete=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this fare?')">🗑</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No fares found for this category.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php $i++; endforeach; ?>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Initialize Select2
    $('.select2').select2({ width: '100%' });

    // HTML escape function
    function htmlspecialchars(str) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(str).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // Load drop-offs based on pickup selection
    function loadDropoffs(pickupId, selectedDropId = '') {
        if (!pickupId) {
            $('#dropSelect').html('<option value="">Select Pickup first</option>').prop('disabled', true);
            return;
        }

        $('#dropSelect').html('<option value="">Loading...</option>').prop('disabled', false);
        $.get('../admin/get-dropoffs.php', { pickup_id: pickupId }, function (data) {
            let optionsHtml = '<option value="">Select Drop-off</option>';
            if (Array.isArray(data)) {
                data.forEach(function(dropoff) {
                    optionsHtml += `<option value="${dropoff.id}">${htmlspecialchars(dropoff.name)}</option>`;
                });
            }
            $('#dropSelect').html(optionsHtml);
            if (selectedDropId) {
                $('#dropSelect').val(selectedDropId).trigger('change');
            }
            $('#dropSelect').select2({ width: '100%' });
        }, 'json').fail(function(jqXHR, textStatus, errorThrown) {
            $('#dropSelect').html('<option value="">Error loading drop-offs</option>');
            console.error('loadDropoffs: AJAX request failed or returned invalid JSON.', textStatus, errorThrown, jqXHR.responseText);
        });
    }

    // Initialize drop-offs for edit mode
    <?php if ($editMode && $editData): ?>
        loadDropoffs("<?= $editData['pickup_id'] ?>", "<?= $editData['drop_id'] ?>");
    <?php endif; ?>

    $('#pickupSelect').on('change', function () {
        let pid = $(this).val();
        loadDropoffs(pid);
    });

    // Search functionality for each tab
    document.querySelectorAll('.search-bar').forEach(searchBar => {
        const tabId = searchBar.id.replace('searchBar', 'cat');
        const tableId = searchBar.id.replace('searchBar', 'fareTable');
        const rows = document.querySelectorAll(`#${tableId} tbody tr`);

        if (!rows.length) {
            console.warn(`No rows found for table #${tableId}`);
            return;
        }

        searchBar.addEventListener('input', function () {
            const filter = this.value.toLowerCase();
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                const pickup = cells[1]?.textContent.toLowerCase() || '';
                const dropoff = cells[2]?.textContent.toLowerCase() || '';
                const car = cells[3]?.textContent.toLowerCase() || '';
                const fare = cells[4]?.textContent.toLowerCase() || '';
                const searchableText = `${pickup} ${dropoff} ${car} ${fare}`;
                row.style.display = searchableText.includes(filter) ? '' : 'none';
            });
        });
    });
});
</script>

<!-- Sliding Toggle Switch CSS -->
<style>
.switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 24px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 2px;
    bottom: 2px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

input:checked + .slider {
    background-color: #28a745;
}

input:checked + .slider:before {
    transform: translateX(26px);
}

.switch:hover .slider {
    background-color: #aaa;
}

input:checked + .switch:hover .slider {
    background-color: #218838;
}

.admin-main-content {
    margin-left: 260px;
    padding: 30px;
    background: #f3f6fd;
    min-height: 100vh;
}
</style>

<?php require_once '../includes/footer.php'; ?>