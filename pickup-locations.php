<?php
// uc.emartgalaxy.com/admin/pickup-locations.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php'; // Database connection

// ADD / UPDATE with duplicate check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'], $_POST['type_id'], $_POST['city_id'])) {
    $name = trim($_POST['name']);
    $type_id = (int)$_POST['type_id'];
    $city_id = (int)$_POST['city_id'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($name !== '' && $type_id > 0 && $city_id > 0) {
        try {
            if ($id > 0) {
                // UPDATE query
                $stmt = $pdo->prepare("UPDATE pickup_locations SET name = ?, type_id = ?, city_id = ? WHERE id = ?");
                $stmt->execute([$name, $type_id, $city_id, $id]);
            } else {
                // INSERT query
                $stmt = $pdo->prepare("INSERT INTO pickup_locations (name, type_id, city_id, status) VALUES (?, ?, ?, 'active')");
                $stmt->execute([$name, $type_id, $city_id]);
            }
            header("Location: pickup-locations.php");
            exit;
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'unique_pickup')) {
                $error = "❌ This pickup location already exists for this city and type.";
            } else {
                $error = "❌ Database Error: " . $e->getMessage();
            }
        }
    } else {
        $error = "❌ Please fill all required fields (Name, Type, City).";
    }
}

// DELETE operation
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM pickup_locations WHERE id = ?");
            $stmt->execute([$id]);
            header("Location: pickup-locations.php");
            exit;
        } catch (PDOException $e) {
            $error = "❌ Database Error: Could not delete location. " . $e->getMessage();
        }
    }
}

// TOGGLE STATUS operation
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE pickup_locations SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
            $stmt->execute([$id]);
            header("Location: pickup-locations.php");
            exit;
        } catch (PDOException $e) {
            $error = "❌ Database Error: Could not toggle status. " . $e->getMessage();
        }
    }
}

// Fetch cities and types for dropdowns
$cities = $pdo->query("SELECT id, name FROM cities ORDER BY name")->fetchAll();
$types = $pdo->query("SELECT id, name FROM types ORDER BY name")->fetchAll();

// EDIT MODE
$editMode = false;
$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pickup_locations WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editData = $stmt->fetch();
    if ($editData) $editMode = true;
}

// FETCH ALL
$locations = $pdo->query("
    SELECT pl.id, pl.name, pl.status, pl.created_at, t.name AS type_name, c.name AS city_name, pl.type_id, pl.city_id
    FROM pickup_locations pl
    JOIN types t ON pl.type_id = t.id
    JOIN cities c ON pl.city_id = c.id
    ORDER BY pl.id DESC
")->fetchAll();

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="pickup-wrapper" style="margin-left:260px; padding:30px; background:#f3f6fd; min-height:100vh;">
    <?php
    require_once '../includes/topbar.php';
    require_once '../includes/breadcrumb.php';
    ?>
    <div class="container-fluid px-4">
        <h4 class="mt-4 mb-4 fw-bold text-primary">📍 Manage Pickup Locations</h4>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow p-4 rounded-4 mb-4">
            <form method="post">
                <?php if ($editMode): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <?php endif; ?>
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label>Location Name <?= $editMode ? '(Edit)' : '' ?></label>
                        <input type="text" name="name" class="form-control" required
                            value="<?= $editMode ? htmlspecialchars($editData['name']) : '' ?>">
                    </div>
                    <div class="col-md-4">
                        <label>Type</label>
                        <select name="type_id" class="form-select select2" required> <option value="">Select Type</option>
                            <?php foreach ($types as $t): ?>
                                <option value="<?= $t['id'] ?>" <?= ($editMode && $editData['type_id'] === $t['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t['name']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>City</label>
                        <select name="city_id" class="form-select select2" required> <option value="">Select City</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= ($editMode && $editData['city_id'] === $c['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-12 d-flex justify-content-end"> <button class="btn btn-<?= $editMode ? 'warning' : 'primary' ?> px-4">
                                <?= $editMode ? '✏️ Update' : '➕ Add Location' ?>
                        </button>
                        <?php if ($editMode): ?>
                            <a href="pickup-locations.php" class="btn btn-secondary ms-2">❌ Cancel</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow p-4 rounded-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-white px-3 py-2 rounded shadow" style="background: linear-gradient(90deg, #0d6efd, #012c68);">
                    🚐 All Pickup Locations
                </h5>
                <input type="text" class="form-control w-25" placeholder="🔍 Search..." id="pickupSearch">
            </div>

           <div class="table-responsive">
    <table class="table table-bordered table-striped small" id="pickupTable">
        <thead class="table-light">
            <tr>
                <th>ID</th><th>Name</th><th>Type</th><th>City</th><th>Status</th><th>Created</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($locations as $loc): ?>
                <tr>
                    <td><?= $loc['id'] ?></td>
                    <td><?= htmlspecialchars($loc['name']) ?></td>
                    <td><?= htmlspecialchars($loc['type_name']) ?></td>
                    <td><?= htmlspecialchars($loc['city_name']) ?></td>
                    <td>
                        <form method="get" action="">
                            <input type="hidden" name="toggle" value="<?= $loc['id'] ?>">
                            <label class="switch">
                                <input type="checkbox" onchange="this.form.submit()" <?= $loc['status'] === 'active' ? 'checked' : '' ?>>
                                <span class="slider round"></span>
                            </label>
                        </form>
                    </td>
                    <td>
                        <?= isset($loc['created_at']) ? date('Y-m-d H:i', strtotime($loc['created_at'])) : '—' ?>
                    </td>
                    <td>
                        <a href="?edit=<?= $loc['id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
                        <a href="?delete=<?= $loc['id'] ?>" onclick="return confirm('Delete this location?')" class="btn btn-sm btn-danger">🗑 Delete</a>
                    </td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
</div>
</div>

<?php include '../includes/footer.php'; ?>

<style>
/* Sliding Toggle Switch CSS */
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
    background-color: #ccc; /* Inactive state (gray) */
    transition: .4s;
    border-radius: 24px; /* Rounded edges for the slider */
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
    border-radius: 50%; /* Circular knob */
}

input:checked + .slider {
    background-color: #28a745; /* Active state (green) */
}

input:checked + .slider:before {
    transform: translateX(26px); /* Move knob to the right when checked */
}

/* Optional: Hover effect */
.switch:hover .slider {
    background-color: #aaa; /* Slightly darker gray on hover when inactive */
}

input:checked + .switch:hover .slider {
    background-color: #218838; /* Slightly darker green on hover when active */
}
</style>

<script>
    document.getElementById('pickupSearch').addEventListener('input', function () {
        let val = this.value.toLowerCase();
        document.querySelectorAll('#pickupTable tbody tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(val) ? '' : 'none';
        });
    });
    document.addEventListener('DOMContentLoaded', () => {
        $('.select2').select2();
    });
</script>