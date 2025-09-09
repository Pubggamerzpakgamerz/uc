<?php
// https://uc.emartgalaxy.com/admin/visa-types.php
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

$success = '';
$error = '';

// ✅ Add or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $name = trim($_POST['name']);
    if ($name !== '') {
        $check = $pdo->prepare("SELECT id FROM visa_types WHERE name = ?" . ($id ? " AND id != ?" : ""));
        $params = [$name];
        if ($id) $params[] = $id;
        $check->execute($params);
        if ($check->rowCount() > 0) {
            $error = "🚫 Visa type already exists.";
        } else {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE visa_types SET name = ? WHERE id = ?");
                $stmt->execute([$name, $id]);
                $success = "✏️ Visa type updated.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO visa_types (name, status) VALUES (?, 'active')");
                $stmt->execute([$name]);
                $success = "✅ Visa type added.";
            }
            header("Location: visa-types.php");
            exit;
        }
    } else {
        $error = "🚫 Visa type name is required.";
    }
}

// ✅ Toggle Status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $stmt = $pdo->prepare("SELECT status FROM visa_types WHERE id = ?");
    $stmt->execute([$_GET['toggle']]);
    $row = $stmt->fetch();
    if ($row) {
        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE visa_types SET status = ? WHERE id = ?")->execute([$newStatus, $_GET['toggle']]);
        header("Location: visa-types.php");
        exit;
    }
}

// ✅ Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pdo->prepare("DELETE FROM visa_types WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: visa-types.php");
    exit;
}

// Fetch visa types
$types = $pdo->query("SELECT * FROM visa_types ORDER BY id DESC")->fetchAll();

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<div class="admin-main-content">
    <div class="container-fluid px-4">
        <div class="card border-0 shadow rounded-4 p-4 mt-4">
            <h4 class="fw-bold text-primary mb-4">🛂 Manage Visa Types</h4>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Add/Edit Form -->
            <form method="POST" action="visa-types.php" class="row g-3 mb-4">
                <input type="hidden" name="id" id="edit-id">
                <div class="col-md-8">
                    <input type="text" name="name" id="edit-name" class="form-control" placeholder="Visa Type (e.g., Tourist, Business)" required>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-primary w-100">➕ Save Type</button>
                </div>
            </form>

            <!-- 🔍 Search Bar -->
            <input type="text" class="form-control mb-3 w-25" id="visaTypeSearch" placeholder="🔍 Search visa types...">

            <div class="scroll-wrapper">
                <div class="scroll-container">
                    <table class="table table-bordered table-striped small mb-0" id="visaTypeTable">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($types as $t): ?>
                                <tr>
                                    <td><?= $t['id'] ?></td>
                                    <td><?= htmlspecialchars($t['name']) ?></td>
                                    <td>
                                        <form method="get" class="d-inline">
                                            <input type="hidden" name="toggle" value="<?= $t['id'] ?>">
                                            <label class="switch">
                                                <input type="checkbox" onchange="this.form.submit()" <?= $t['status'] === 'active' ? 'checked' : '' ?>>
                                                <span class="slider round"></span>
                                            </label>
                                        </form>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-warning" onclick="editType(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['name'])) ?>')">✏️ Edit</button>
                                        <a href="?delete=<?= $t['id'] ?>" onclick="return confirm('Delete this visa type?')" class="btn btn-sm btn-danger">🗑</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($types)): ?>
                                <tr><td colspan="4" class="text-center">No visa types found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Edit visa type function
    function editType(id, name) {
        document.getElementById('edit-id').value = id;
        document.getElementById('edit-name').value = name;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Search functionality
    const searchBar = document.getElementById('visaTypeSearch');
    const rows = document.querySelectorAll('#visaTypeTable tbody tr');

    if (!searchBar) {
        console.error('Search bar element with ID "visaTypeSearch" not found.');
        return;
    }

    if (!rows.length) {
        console.warn('No table rows found in #visaTypeTable tbody.');
        return;
    }

    searchBar.addEventListener('input', function () {
        const val = this.value.toLowerCase();
        rows.forEach(row => {
            const name = row.querySelectorAll('td')[1]?.textContent.toLowerCase() || '';
            row.style.display = name.includes(val) ? '' : 'none';
        });
    });

    // Expose editType to global scope for button onclick
    window.editType = editType;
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