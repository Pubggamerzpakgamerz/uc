<?php
// https://uc.emartgalaxy.com/admin/cars.php
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

// Add New Car
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $name = trim($_POST['name']);
    $seats = (int) $_POST['seats'];
    $bags = (int) $_POST['bags'];
    $ac = $_POST['ac'] === 'yes' ? 1 : 0;
    $status = 'active';

    $imagePath = '';
    if (!empty($_FILES['feature_image']['name'])) {
        $file = $_FILES['feature_image'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('car_', true) . "." . $ext;
        $dir = "../Uploads/cars/";
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $uploadPath = $dir . $fileName;
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            $imagePath = "Uploads/cars/" . $fileName;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO cars (name, seats, bags, ac, feature_image, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $seats, $bags, $ac, $imagePath, $status]);
    header("Location: cars.php?added=1");
    exit;
}

// Edit Car
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $id = (int) $_POST['car_id'];
    $name = trim($_POST['name']);
    $seats = (int) $_POST['seats'];
    $bags = (int) $_POST['bags'];
    $ac = $_POST['ac'] === 'yes' ? 1 : 0;
    $status = $_POST['status'];
    $imagePath = $_POST['existing_image'];

    if (!empty($_FILES['feature_image']['name'])) {
        $file = $_FILES['feature_image'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('car_', true) . "." . $ext;
        $dir = "../Uploads/cars/";
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $uploadPath = $dir . $fileName;
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            $imagePath = "Uploads/cars/" . $fileName;
        }
    }

    $stmt = $pdo->prepare("UPDATE cars SET name = ?, seats = ?, bags = ?, ac = ?, feature_image = ?, status = ? WHERE id = ?");
    $stmt->execute([$name, $seats, $bags, $ac, $imagePath, $status, $id]);
    header("Location: cars.php?updated=1");
    exit;
}

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $pdo->prepare("DELETE FROM cars WHERE id = ?")->execute([$id]);
    header("Location: cars.php?deleted=1");
    exit;
}

// Fetch cars
$cars = $pdo->query("SELECT * FROM cars ORDER BY id DESC")->fetchAll();

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="admin-main-content">
    <div class="container-fluid px-4">
        <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
            <h4 class="fw-bold text-primary">🚗 Car Types</h4>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCarModal">➕ Add New Car</button>
        </div>

        <?php if (isset($_GET['added'])): ?>
            <div class="alert alert-success alert-dismissible fade show">✅ Car added.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="alert alert-warning alert-dismissible fade show">🗑️ Car deleted.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="alert alert-info alert-dismissible fade show">✏️ Car updated.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- 🔍 Search Bar -->
        <input type="text" class="form-control mb-3 w-25" id="carSearch" placeholder="🔍 Search cars...">

        <div class="card border-0 shadow p-4 rounded-4">
            <div class="table-responsive">
                <table class="table table-bordered table-striped small" id="carTable">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th><th>Name</th><th>Seats</th><th>Bags</th><th>AC</th><th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cars as $car): ?>
                            <tr>
                                <td>
                                    <?php if ($car['feature_image']): ?>
                                        <img src="../<?= htmlspecialchars($car['feature_image']) ?>" alt="Car" style="height: 40px;">
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($car['name']) ?></td>
                                <td><?= $car['seats'] ?></td>
                                <td><?= $car['bags'] ?></td>
                                <td><?= $car['ac'] ? 'Yes' : 'No' ?></td>
                                <td>
                                    <form method="get" class="d-inline">
                                        <input type="hidden" name="toggle" value="<?= $car['id'] ?>">
                                        <label class="switch">
                                            <input type="checkbox" onchange="this.form.submit()" <?= $car['status'] === 'active' ? 'checked' : '' ?>>
                                            <span class="slider round"></span>
                                        </label>
                                    </form>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editCarModal<?= $car['id'] ?>">✏️ Edit</button>
                                    <a href="?delete=<?= $car['id'] ?>" onclick="return confirm('Delete this car?')" class="btn btn-sm btn-danger">🗑️ Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($cars)): ?>
                            <tr><td colspan="7" class="text-center">No cars found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Edit Modals -->
        <?php foreach ($cars as $car): ?>
            <div class="modal fade" id="editCarModal<?= $car['id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <form method="POST" enctype="multipart/form-data" class="modal-content">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                        <input type="hidden" name="existing_image" value="<?= htmlspecialchars($car['feature_image']) ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">✏️ Edit Car</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Car Name</label>
                                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($car['name']) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label>No of Seats</label>
                                    <input type="number" name="seats" class="form-control" required value="<?= $car['seats'] ?>">
                                </div>
                                <div class="col-md-3">
                                    <label>No of Bags</label>
                                    <input type="number" name="bags" class="form-control" required value="<?= $car['bags'] ?>">
                                </div>
                                <div class="col-md-4">
                                    <label>AC</label>
                                    <select name="ac" class="form-select">
                                        <option value="yes" <?= $car['ac'] ? 'selected' : '' ?>>Yes</option>
                                        <option value="no" <?= !$car['ac'] ? 'selected' : '' ?>>No</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label>Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" <?= $car['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= $car['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label>Change Image</label>
                                    <input type="file" name="feature_image" class="form-control">
                                    <small class="text-muted">Leave blank to keep current</small>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-primary">💾 Update</button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addCarModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">➕ Add Car</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label>Car Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label>Seats</label>
                        <input type="number" name="seats" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label>Bags</label>
                        <input type="number" name="bags" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>AC</label>
                        <select name="ac" class="form-select">
                            <option value="yes">Yes</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label>Feature Image</label>
                        <input type="file" name="feature_image" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Save</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Search functionality
    const searchBar = document.getElementById('carSearch');
    const rows = document.querySelectorAll('#carTable tbody tr');

    if (!searchBar) {
        console.error('Search bar element with ID "carSearch" not found.');
        return;
    }

    if (!rows.length) {
        console.warn('No table rows found in #carTable tbody.');
        return;
    }

    searchBar.addEventListener('input', function () {
        const val = this.value.toLowerCase();
        rows.forEach(row => {
            const name = row.querySelectorAll('td')[1]?.textContent.toLowerCase() || '';
            const seats = row.querySelectorAll('td')[2]?.textContent.toLowerCase() || '';
            const bags = row.querySelectorAll('td')[3]?.textContent.toLowerCase() || '';
            const ac = row.querySelectorAll('td')[4]?.textContent.toLowerCase() || '';
            const searchableText = `${name} ${seats} ${bags} ${ac}`;
            row.style.display = searchableText.includes(val) ? '' : 'none';
        });
    });
});
</script>

<style>
.admin-main-content {
    margin-left: 260px;
    padding: 20px;
    background-color: #f3f6fd;
    min-height: 100vh;
}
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
</style>

<?php require_once '../includes/footer.php'; ?>