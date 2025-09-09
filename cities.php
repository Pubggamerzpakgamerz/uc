<?php
// https://uc.emartgalaxy.com/admin/cities.php
session_start();
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

$success = '';
$error = '';

if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// ✅ Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $id = $_POST['id'] ?? '';

    if ($name !== '') {
        $check = $pdo->prepare("SELECT id FROM cities WHERE name = ?" . ($id ? " AND id != ?" : ""));
        $params = [$name];
        if ($id) $params[] = $id;
        $check->execute($params);

        if ($check->rowCount() > 0) {
            $error = "🚫 City already exists.";
        } else {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE cities SET name = ? WHERE id = ?");
                $stmt->execute([$name, $id]);
                $_SESSION['flash_success'] = "✏️ City updated.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO cities (name, status) VALUES (?, 'active')");
                $stmt->execute([$name]);
                $_SESSION['flash_success'] = "✅ City added.";
            }
            header("Location: cities.php");
            exit;
        }
    }
}

// ✅ Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pdo->prepare("DELETE FROM cities WHERE id = ?")->execute([$_GET['delete']]);
    $_SESSION['flash_success'] = "🗑️ City deleted.";
    header("Location: cities.php");
    exit;
}

// ✅ Toggle Status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $stmt = $pdo->prepare("SELECT status FROM cities WHERE id = ?");
    $stmt->execute([$_GET['toggle']]);
    $city = $stmt->fetch();
    if ($city) {
        $newStatus = $city['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE cities SET status = ? WHERE id = ?")->execute([$newStatus, $_GET['toggle']]);
        header("Location: cities.php");
        exit;
    }
}

// ✅ Edit
$editMode = false;
$editData = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM cities WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editData = $stmt->fetch();
    $editMode = true;
}

// Fetch cities
$cities = $pdo->query("SELECT * FROM cities ORDER BY name ASC")->fetchAll();

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<div class="admin-main-content">
    <div class="container-fluid px-4">
        <div class="card border-0 shadow rounded-4 p-4 mt-4">
            <h4 class="fw-bold text-primary mb-4">🌆️ Manage Cities</h4>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" class="row g-3 mb-4">
                <?php if ($editMode): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <?php endif; ?>
                <div class="col-md-6">
                    <input type="text" name="name" class="form-control" placeholder="Enter city name" required value="<?= $editMode ? htmlspecialchars($editData['name']) : '' ?>">
                </div>
                <div class="col-md-6">
                    <button class="btn btn-<?= $editMode ? 'warning' : 'primary' ?>">
                        <?= $editMode ? '✏️ Update City' : '➕ Add City' ?>
                    </button>
                    <?php if ($editMode): ?>
                        <a href="cities.php" class="btn btn-secondary ms-2">❌ Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <input type="text" class="form-control mb-3 w-25" id="citySearch" placeholder="🔍 Search...">

            <!-- Scroll Controls -->
            <div class="d-flex justify-content-between align-items-center mb-2">
                <button class="btn btn-sm btn-light border" onclick="scrollTable('left')">⬅️</button>
                <button class="btn btn-sm btn-light border" onclick="scrollTable('right')">➡️</button>
            </div>

            <!-- Scrollable Table -->
            <div class="scroll-wrapper">
                <div class="scroll-container" id="scrollContainer">
                    <table class="table table-bordered table-striped small mb-0" id="cityTable">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>City Name</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cities as $city): ?>
                                <tr>
                                    <td><?= $city['id'] ?></td>
                                    <td><?= htmlspecialchars($city['name']) ?></td>
                                    <td>
                                        <form method="get" class="d-inline">
                                            <input type="hidden" name="toggle" value="<?= $city['id'] ?>">
                                            <label class="switch">
                                                <input type="checkbox" onchange="this.form.submit()" <?= $city['status'] === 'active' ? 'checked' : '' ?>>
                                                <span class="slider round"></span>
                                            </label>
                                        </form>
                                    </td>
                                    <td>
                                        <a href="?edit=<?= $city['id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
                                        <a href="?delete=<?= $city['id'] ?>" onclick="return confirm('Delete this city?')" class="btn btn-sm btn-danger">🗑 Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Scroll table functionality
    function scrollTable(direction) {
        const container = document.getElementById("scrollContainer");
        const scrollAmount = 200;
        container.scrollBy({ left: direction === 'right' ? scrollAmount : -scrollAmount, behavior: 'smooth' });
    }

    // Search functionality
    const searchBar = document.getElementById('citySearch');
    const rows = document.querySelectorAll('#cityTable tbody tr');

    if (!searchBar) {
        console.error('Search bar element with ID "citySearch" not found.');
        return;
    }

    if (!rows.length) {
        console.warn('No table rows found in #cityTable tbody.');
        return;
    }

    searchBar.addEventListener('input', function () {
        const val = this.value.toLowerCase();
        rows.forEach(row => {
            const cityName = row.querySelectorAll('td')[1]?.textContent.toLowerCase() || '';
            row.style.display = cityName.includes(val) ? '' : 'none';
        });
    });

    // Expose scrollTable to global scope for button onclick
    window.scrollTable = scrollTable;
});
</script>

<style>
.admin-main-content {
    margin-left: 260px;
    padding: 30px;
    background: #f3f6fd;
    min-height: 100vh;
}
.scroll-wrapper {
    overflow-x: auto;
    position: relative;
    border-radius: 8px;
    box-shadow: inset 0 0 5px rgba(0,0,0,0.1);
}
.scroll-container {
    min-width: 600px;
    overflow-x: auto;
    white-space: nowrap;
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