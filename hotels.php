<?php
// https://uc.emartgalaxy.com/admin/hotels.php
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

$success = '';
$error = '';

$selectedCityId = $_GET['city_id'] ?? null;

// ✅ Add or Update Hotel
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hotelName = trim($_POST['name']);
    $cityId = $_POST['city_id'];
    $id = $_POST['id'] ?? '';
    $type = $_POST['type'] ?? 'General';
    $imagePath = '';

    if ($hotelName !== '' && is_numeric($cityId)) {
        $check = $pdo->prepare("SELECT id FROM hotels WHERE name = ? AND city_id = ?" . ($id ? " AND id != ?" : ""));
        $params = [$hotelName, $cityId];
        if ($id) $params[] = $id;
        $check->execute($params);

        if ($check->rowCount() > 0) {
            $error = "🚫 Hotel already exists.";
        } else {
            // ✅ Upload image if exists
            if (isset($_FILES['image']['tmp_name']) && $_FILES['image']['tmp_name']) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $imagePath = 'hotel_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/hotels/' . $imagePath);
            }

            if ($id) {
                $sql = "UPDATE hotels SET name = ?, type = ?";
                $params = [$hotelName, $type];
                if ($imagePath) {
                    $sql .= ", image = ?";
                    $params[] = $imagePath;
                }
                $sql .= " WHERE id = ?";
                $params[] = $id;
                $pdo->prepare($sql)->execute($params);
                $success = "✏️ Hotel updated.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO hotels (city_id, name, type, image, status) VALUES (?, ?, ?, ?, 'active')");
                $stmt->execute([$cityId, $hotelName, $type, $imagePath]);
                $success = "✅ Hotel added.";
            }
        }
    }
    header("Location: hotels.php?city_id=" . $cityId);
    exit;
}

// ✅ Toggle
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $stmt = $pdo->prepare("SELECT status, city_id FROM hotels WHERE id = ?");
    $stmt->execute([$_GET['toggle']]);
    $hotel = $stmt->fetch();
    if ($hotel) {
        $newStatus = $hotel['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE hotels SET status = ? WHERE id = ?")->execute([$newStatus, $_GET['toggle']]);
        header("Location: hotels.php?city_id=" . $hotel['city_id']);
        exit;
    }
}

// ✅ Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT city_id FROM hotels WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $hotel = $stmt->fetch();
    if ($hotel) {
        $pdo->prepare("DELETE FROM hotels WHERE id = ?")->execute([$_GET['delete']]);
        header("Location: hotels.php?city_id=" . $hotel['city_id']);
        exit;
    }
}

// Fetch cities
$cities = $pdo->query("SELECT * FROM cities WHERE status = 'active' ORDER BY name")->fetchAll();

// Fetch hotels of city
$hotels = [];
if ($selectedCityId && is_numeric($selectedCityId)) {
    $stmt = $pdo->prepare("SELECT * FROM hotels WHERE city_id = ? ORDER BY name");
    $stmt->execute([$selectedCityId]);
    $hotels = $stmt->fetchAll();
}

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<div class="admin-main-content">
    <div class="container-fluid px-4">
        <div class="card shadow p-4 rounded-4 border-0 mt-4">
            <h4 class="fw-bold text-primary mb-4">🏨 Manage Hotels</h4>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($success) ?>
                    <button class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?>
                    <button class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- City Selection -->
            <form method="get" class="mb-4 row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <label class="input-group-text">Select City</label>
                        <select name="city_id" class="form-select" onchange="this.form.submit()" required>
                            <option value="">Choose...</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= ($selectedCityId == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>

            <?php if ($selectedCityId): ?>
                <!-- Add Hotel Form -->
                <form method="POST" enctype="multipart/form-data" class="row g-3 mb-4">
                    <input type="hidden" name="city_id" value="<?= $selectedCityId ?>">
                    <input type="hidden" name="id" id="edit-id">
                    <div class="col-md-3">
                        <input type="text" name="name" id="edit-name" class="form-control" placeholder="Enter hotel name" required>
                    </div>
                    <div class="col-md-2">
                        <select name="type" id="edit-type" class="form-select" required>
                            <option value="">Select Type</option>
                            <option value="5 Star">5 Star</option>
                            <option value="Budget">Budget</option>
                            <option value="General">General</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="file" name="image" accept="image/*" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100">➕ Save Hotel</button>
                    </div>
                    <div class="col-md-2">
                        <a href="hotels.php?city_id=<?= $selectedCityId ?>" class="btn btn-secondary w-100">Cancel</a>
                    </div>
                </form>

                <!-- 🔍 Search Bar -->
                <input type="text" class="form-control w-25 mb-3" id="hotelSearch" placeholder="🔍 Search hotels...">

                <!-- Hotel List -->
                <div class="scroll-wrapper">
                    <div class="scroll-container" id="scrollContainer">
                        <table class="table table-bordered table-striped small mb-0" id="hotelTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th><th>Name</th><th>Type</th><th>Image</th><th>Status</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($hotels as $h): ?>
                                    <tr>
                                        <td><?= $h['id'] ?></td>
                                        <td><?= htmlspecialchars($h['name']) ?></td>
                                        <td><?= htmlspecialchars($h['type']) ?></td>
                                        <td>
                                            <?php if (!empty($h['image'])): ?>
                                                <img src="../uploads/hotels/<?= htmlspecialchars($h['image']) ?>" width="50">
                                            <?php else: ?>—<?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="get" class="d-inline">
                                                <input type="hidden" name="toggle" value="<?= $h['id'] ?>">
                                                <input type="hidden" name="city_id" value="<?= $selectedCityId ?>">
                                                <label class="switch">
                                                    <input type="checkbox" onchange="this.form.submit()" <?= $h['status'] === 'active' ? 'checked' : '' ?>>
                                                    <span class="slider round"></span>
                                                </label>
                                            </form>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-warning"
                                                onclick="editHotel(<?= $h['id'] ?>, '<?= htmlspecialchars(addslashes($h['name'])) ?>', '<?= htmlspecialchars($h['type']) ?>')">✏️ Edit</button>
                                            <a href="?delete=<?= $h['id'] ?>&city_id=<?= $selectedCityId ?>" onclick="return confirm('Delete this hotel?')" class="btn btn-sm btn-danger">🗑 Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    function editHotel(id, name, type) {
        document.getElementById('edit-id').value = id;
        document.getElementById('edit-name').value = name;
        document.getElementById('edit-type').value = type;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Search functionality
    const searchBar = document.getElementById('hotelSearch');
    const rows = document.querySelectorAll('#hotelTable tbody tr');

    if (!searchBar) {
        console.error('Search bar element with ID "hotelSearch" not found.');
        return;
    }

    if (!rows.length) {
        console.warn('No table rows found in #hotelTable tbody.');
        return;
    }

    searchBar.addEventListener('input', function () {
        const val = this.value.toLowerCase();
        rows.forEach(row => {
            const name = row.querySelectorAll('td')[1]?.textContent.toLowerCase() || '';
            const type = row.querySelectorAll('td')[2]?.textContent.toLowerCase() || '';
            const searchableText = `${name} ${type}`;
            row.style.display = searchableText.includes(val) ? '' : 'none';
        });
    });

    // Expose editHotel to global scope for button onclick
    window.editHotel = editHotel;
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
    border-radius: 8px;
    box-shadow: inset 0 0 5px rgba(0,0,0,0.1);
}
.scroll-container {
    min-width: 600px;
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