<?php
// https://uc.emartgalaxy.com/admin/agent-categories.php
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable display errors to prevent output
ini_set('log_errors', 1); // Log errors instead

require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

$success = '';
$error = '';

// Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_name']) && empty($_POST['id'])) {
    $name = trim($_POST['category_name']);
    if ($name !== '') {
        $stmt = $pdo->prepare("SELECT id FROM agent_categories WHERE category_name = ?");
        $stmt->execute([$name]);
        if ($stmt->rowCount() > 0) {
            $error = "🚫 Category already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO agent_categories (category_name) VALUES (?)");
            $stmt->execute([$name]);
            $success = "✅ Category added successfully.";
            header("Location: agent-categories.php");
            exit;
        }
    } else {
        $error = "🚫 Category name is required.";
    }
}

// Edit/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_name'], $_POST['id']) && is_numeric($_POST['id'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['category_name']);
    if ($name !== '') {
        $stmt = $pdo->prepare("SELECT id FROM agent_categories WHERE category_name = ? AND id != ?");
        $stmt->execute([$name, $id]);
        if ($stmt->rowCount() > 0) {
            $error = "🚫 Category already exists.";
        } else {
            $stmt = $pdo->prepare("UPDATE agent_categories SET category_name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);
            $success = "✏️ Category updated successfully.";
            header("Location: agent-categories.php");
            exit;
        }
    } else {
        $error = "🚫 Category name is required.";
    }
}

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM agent_categories WHERE id = ?")->execute([$id]);
    $success = "🗑 Category deleted successfully.";
    header("Location: agent-categories.php");
    exit;
}

// Fetch for list or edit
$categories = $pdo->query("SELECT * FROM agent_categories ORDER BY id DESC")->fetchAll();

// If editing
$editMode = false;
$editData = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM agent_categories WHERE id = ?");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch();
    if ($editData) {
        $editMode = true;
    }
}

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<div class="admin-main-content">
    <div class="container-fluid px-4">
        <h5 class="fw-bold text-white px-3 py-2 rounded shadow mb-3" style="background: linear-gradient(90deg, #0d6efd, #012c68);">
            🧾 All Agent Categories
        </h5>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="card border-0 shadow p-4 rounded-4 mb-4">
            <form method="post">
                <?php if ($editMode): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <?php endif; ?>
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label>Category Name <?= $editMode ? '(Edit Mode)' : '' ?></label>
                        <input type="text" name="category_name" class="form-control" required
                               value="<?= $editMode ? htmlspecialchars($editData['category_name']) : '' ?>">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-<?= $editMode ? 'warning' : 'primary' ?> px-4">
                            <?= $editMode ? '✏️ Update' : '➕ Add Category' ?>
                        </button>
                        <?php if ($editMode): ?>
                            <a href="agent-categories.php" class="btn btn-secondary ms-2">❌ Cancel</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow p-4 rounded-4">
            <!-- 🔍 Search Bar -->
            <input type="text" class="form-control mb-3 w-25" id="categorySearch" placeholder="🔍 Search categories...">

            <div class="table-responsive">
                <table class="table table-bordered table-striped small" id="categoryTable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Category Name</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><?= $cat['id'] ?></td>
                                <td><?= htmlspecialchars($cat['category_name']) ?></td>
                                <td><?= date('Y-m-d H:i', strtotime($cat['created_at'])) ?></td>
                                <td>
                                    <a href="?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
                                    <a href="?delete=<?= $cat['id'] ?>" onclick="return confirm('Are you sure?')" class="btn btn-sm btn-danger">🗑 Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($categories)): ?>
                            <tr><td colspan="4" class="text-center">No categories found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Search functionality
    const searchBar = document.getElementById('categorySearch');
    const rows = document.querySelectorAll('#categoryTable tbody tr');

    if (!searchBar) {
        console.error('Search bar element with ID "categorySearch" not found.');
        return;
    }

    if (!rows.length) {
        console.warn('No table rows found in #categoryTable tbody.');
        return;
    }

    searchBar.addEventListener('input', function () {
        const val = this.value.toLowerCase();
        rows.forEach(row => {
            const name = row.querySelectorAll('td')[1]?.textContent.toLowerCase() || '';
            row.style.display = name.includes(val) ? '' : 'none';
        });
    });
});
</script>

<style>
.admin-main-content {
    margin-left: 260px;
    padding: 30px;
    background: #f3f6fd;
    min-height: 100vh;
}
</style>

<?php require_once '../includes/footer.php'; ?>