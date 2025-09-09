<?php
// https://uc.emartgalaxy.com/admin/drop-locations.php
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

// Handle new entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pickup_id'], $_POST['drop_name'], $_POST['type_id'], $_POST['city_id'])) {
    $pickup_id = (int)$_POST['pickup_id'];
    $drop_name = ucwords(strtolower(trim($_POST['drop_name'])));
    $type_id = (int)$_POST['type_id'];
    $city_id = (int)$_POST['city_id'];

    if ($pickup_id > 0 && $drop_name !== '' && $type_id > 0 && $city_id > 0) {
        $stmt = $pdo->prepare("SELECT id FROM drop_locations WHERE name = ? AND type_id = ? AND city_id = ?");
        $stmt->execute([$drop_name, $type_id, $city_id]);
        $drop = $stmt->fetch();

        if (!$drop) {
            $stmt = $pdo->prepare("INSERT INTO drop_locations (name, type_id, city_id, status) VALUES (?, ?, ?, 'active')");
            $stmt->execute([$drop_name, $type_id, $city_id]);
            $drop_id = $pdo->lastInsertId();
        } else {
            $drop_id = $drop['id'];
        }

        $stmt = $pdo->prepare("SELECT id FROM route_links WHERE pickup_id = ? AND drop_id = ?");
        $stmt->execute([$pickup_id, $drop_id]);
        $exists = $stmt->fetch();

        if ($exists) {
            header("Location: drop-locations.php?duplicate=1");
            exit;
        }

        $pdo->prepare("INSERT INTO route_links (pickup_id, drop_id) VALUES (?, ?)")->execute([$pickup_id, $drop_id]);
        header("Location: drop-locations.php?saved=1");
        exit;
    } else {
        header("Location: drop-locations.php?error=fields_missing");
        exit;
    }
}

// Update drop name, type, and city
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'], $_POST['edit_name'])) {
    $id = (int)$_POST['edit_id'];
    $name = ucwords(strtolower(trim($_POST['edit_name'])));
    $type_id = isset($_POST['edit_type_id']) ? (int)$_POST['edit_type_id'] : null;
    $city_id = isset($_POST['edit_city_id']) ? (int)$_POST['edit_city_id'] : null;

    if ($name !== '') {
        $updateFields = ['name = ?'];
        $updateValues = [$name];

        if ($type_id !== null && $type_id > 0) {
            $updateFields[] = 'type_id = ?';
            $updateValues[] = $type_id;
        }
        if ($city_id !== null && $city_id > 0) {
            $updateFields[] = 'city_id = ?';
            $updateValues[] = $city_id;
        }

        $updateValues[] = $id;

        $stmt = $pdo->prepare("UPDATE drop_locations SET " . implode(', ', $updateFields) . " WHERE id = ?");
        $stmt->execute($updateValues);
        header("Location: drop-locations.php?updated=1");
        exit;
    }
}

// Toggle status
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE drop_locations SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: drop-locations.php?status=1");
        exit;
    }
}

// Delete link
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM route_links WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: drop-locations.php?deleted=1");
        exit;
    }
}

// Fetch pickups, types, and cities
$pickups = $pdo->query("SELECT * FROM pickup_locations ORDER BY name")->fetchAll();
$types = $pdo->query("SELECT * FROM types ORDER BY name")->fetchAll();
$cities = $pdo->query("SELECT id, name FROM cities ORDER BY name")->fetchAll();

// Load route links
$routes = $pdo->query("
    SELECT
        rl.id,
        rl.drop_id,
        p.name AS pickup_name,
        d.name AS drop_name,
        d.status,
        t.name AS type_name,
        c.name AS city_name
    FROM route_links rl
    JOIN pickup_locations p ON rl.pickup_id = p.id
    JOIN drop_locations d ON rl.drop_id = d.id
    LEFT JOIN types t ON d.type_id = t.id
    LEFT JOIN cities c ON d.city_id = c.id
    ORDER BY rl.id DESC
")->fetchAll();

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="drop-wrapper" style="margin-left:260px; padding:30px; background:#f3f6fd; min-height:100vh;">
    <div class="container-fluid px-4">
        <h4 class="mt-4 mb-4 fw-bold text-primary">➕ Add Drop-Off Location Linked to Pickup</h4>

        <?php if (isset($_GET['saved'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                ✅ Drop location linked successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="alert alert-warning alert-dismissible fade show">
                ⚠️ Link removed.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif (isset($_GET['status'])): ?>
            <div class="alert alert-info alert-dismissible fade show">
                🔁 Status toggled.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                ✏️ Drop name updated.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif (isset($_GET['duplicate'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                ❌ This drop-off is already linked with selected pickup.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'fields_missing'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                ❌ Please fill all required fields.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow rounded-4 p-4 mb-4">
            <form method="post">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label><strong>Pickup Location</strong></label>
                        <select name="pickup_id" class="form-select select2" required>
                            <option value="">Select Pickup</option>
                            <?php foreach ($pickups as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label><strong>Drop-Off Name</strong></label>
                        <input type="text" name="drop_name" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label><strong>Drop Type</strong></label>
                        <select name="type_id" class="form-select" required>
                            <option value="">Select Type</option>
                            <?php foreach ($types as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label><strong>City</strong></label>
                        <select name="city_id" class="form-select select2" required>
                            <option value="">Select City</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-12 d-flex justify-content-end">
                        <button class="btn btn-primary w-100">📂 Add</button>
                    </div>
                </div>
            </form>
        </div>

        <input type="text" class="form-control mb-3 w-25" id="searchBar" placeholder="🔍 Search...">

        <div class="card border-0 shadow rounded-4 p-4">
            <h5 class="fw-bold text-white px-3 py-2 rounded shadow" style="background: linear-gradient(90deg, #0d6efd, #012c68);">
                📋 Linked Pickup ➔ Drop-Off Routes
            </h5>
            <div class="table-responsive">
                <table class="table table-bordered table-striped small" id="routeTable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Pickup</th>
                            <th>Drop-Off</th>
                            <th>Type</th>
                            <th>City</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($routes as $r): ?>
                            <tr>
                                <td><?= $r['id'] ?></td>
                                <td><?= htmlspecialchars($r['pickup_name']) ?></td>
                                <td><?= htmlspecialchars($r['drop_name']) ?></td>
                                <td><?= $r['type_name'] ? htmlspecialchars($r['type_name']) : '<em>—</em>' ?></td>
                                <td><?= $r['city_name'] ? htmlspecialchars($r['city_name']) : '<em>—</em>' ?></td>
                                <td>
                                    <form method="get">
                                        <input type="hidden" name="toggle" value="<?= $r['drop_id'] ?>">
                                        <label class="switch">
                                            <input type="checkbox" onchange="this.form.submit()" <?= $r['status'] === 'active' ? 'checked' : '' ?>>
                                            <span class="slider round"></span>
                                        </label>
                                    </form>
                                </td>
                                <td>
                                    <a href="?delete=<?= $r['id'] ?>" onclick="return confirm('Delete this link?')" class="btn btn-sm btn-danger">🗑</a>
                                    <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= $r['drop_id'] ?>">✏️</button>
                                </td>
                            </tr>

                            <div class="modal fade" id="editModal<?= $r['drop_id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="post">
                                        <input type="hidden" name="edit_id" value="<?= $r['drop_id'] ?>">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">Edit Drop-Off</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Drop-Off Name</label>
                                                    <input type="text" name="edit_name" value="<?= htmlspecialchars($r['drop_name']) ?>" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Drop Type</label>
                                                    <select name="edit_type_id" class="form-select" required>
                                                        <option value="">Select Type</option>
                                                        <?php foreach ($types as $t): ?>
                                                            <option value="<?= $t['id'] ?>" <?= ($r['type_name'] === $t['name']) ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($t['name']) ?>
                                                            </option>
                                                        <?php endforeach ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">City</label>
                                                    <select name="edit_city_id" class="form-select" required>
                                                        <option value="">Select City</option>
                                                        <?php foreach ($cities as $c): ?>
                                                            <option value="<?= $c['id'] ?>" <?= ($r['city_name'] === $c['name']) ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($c['name']) ?>
                                                            </option>
                                                        <?php endforeach ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button class="btn btn-primary">📂 Update</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach ?>
                        <?php if (empty($routes)): ?>
                            <tr><td colspan="7" class="text-center">No routes defined yet.</td></tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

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
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchBar = document.getElementById('searchBar');
    const rows = document.querySelectorAll('#routeTable tbody tr');

    if (!searchBar) {
        console.error('Search bar element with ID "searchBar" not found.');
        return;
    }

    if (!rows.length) {
        console.warn('No table rows found in #routeTable tbody.');
        return;
    }

    searchBar.addEventListener('input', function () {
        const val = this.value.toLowerCase();
        rows.forEach(row => {
            // Only search in specific columns: Pickup, Drop-Off, Type, City (indices 1, 2, 3, 4)
            const cells = row.querySelectorAll('td');
            const pickup = cells[1]?.textContent.toLowerCase() || '';
            const dropoff = cells[2]?.textContent.toLowerCase() || '';
            const type = cells[3]?.textContent.toLowerCase() || '';
            const city = cells[4]?.textContent.toLowerCase() || '';
            const searchableText = `${pickup} ${dropoff} ${type} ${city}`;
            row.style.display = searchableText.includes(val) ? '' : 'none';
        });
    });

    // Existing Select2 initialization
    $('.select2').select2();
});
</script>