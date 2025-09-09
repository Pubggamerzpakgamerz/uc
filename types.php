<?php
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Alerts
$alert = '';
$alertType = '';

// Add new
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['type_name']) && empty($_POST['id'])) {
  $name = trim($_POST['type_name']);
  if (strlen($name) < 2) {
    $alert = '❌ Please enter a valid type name (min 2 chars).';
    $alertType = 'danger';
  } else {
    try {
      $stmt = $pdo->prepare("INSERT INTO types (name) VALUES (?)");
      $stmt->execute([$name]);
      header("Location: types.php?added=1");
      exit;
    } catch (PDOException $e) {
      if (str_contains($e->getMessage(), 'unique_type_name')) {
        $alert = '⚠️ This type already exists.';
        $alertType = 'warning';
      } else {
        $alert = '❌ DB Error: ' . $e->getMessage();
        $alertType = 'danger';
      }
    }
  }
}

// Update existing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && is_numeric($_POST['id'])) {
  $id = (int) $_POST['id'];
  $name = trim($_POST['type_name']);
  if (strlen($name) < 2) {
    $alert = '❌ Please enter a valid type name (min 2 chars).';
    $alertType = 'danger';
  } elseif ($id <= 3) {
    $alert = '🔒 Protected types cannot be edited.';
    $alertType = 'warning';
  } else {
    try {
      $stmt = $pdo->prepare("UPDATE types SET name = ? WHERE id = ?");
      $stmt->execute([$name, $id]);
      header("Location: types.php?updated=1");
      exit;
    } catch (PDOException $e) {
      if (str_contains($e->getMessage(), 'unique_type_name')) {
        $alert = '⚠️ This type already exists.';
        $alertType = 'warning';
      } else {
        $alert = '❌ DB Error: ' . $e->getMessage();
        $alertType = 'danger';
      }
    }
  }
}

// Delete (only if not protected)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $id = (int) $_GET['delete'];
  if ($id > 3) {
    $pdo->prepare("DELETE FROM types WHERE id = ?")->execute([$id]);
    header("Location: types.php?deleted=1");
    exit;
  } else {
    $alert = '🛡️ This type is protected and cannot be deleted.';
    $alertType = 'info';
  }
}

// Edit mode
$editMode = false;
$editData = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
  $stmt = $pdo->prepare("SELECT * FROM types WHERE id = ?");
  $stmt->execute([$_GET['edit']]);
  $editData = $stmt->fetch();
  if ($editData && $editData['id'] > 3) {
    $editMode = true;
  } elseif ($editData) {
    $alert = '🔒 This type is protected and cannot be edited.';
    $alertType = 'info';
  }
}

$types = $pdo->query("SELECT * FROM types ORDER BY id DESC")->fetchAll();
?>

<div class="drop-wrapper">
  <div class="container-fluid px-4">
    <div class="row mt-4">
      <div class="col-md-8 mx-auto">
        <div class="card border-0 shadow rounded-4 p-4">
          <h5 class="mb-4 fw-bold text-primary">🏷️ Drop-off Types</h5>

          <!-- Alerts -->
          <?php if (!empty($alert)): ?>
            <div class="alert alert-<?= $alertType ?> alert-dismissible fade show">
              <?= $alert ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php elseif (isset($_GET['added'])): ?>
            <div class="alert alert-success alert-dismissible fade show">✅ Type added.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
          <?php elseif (isset($_GET['updated'])): ?>
            <div class="alert alert-info alert-dismissible fade show">✏️ Type updated.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
          <?php elseif (isset($_GET['deleted'])): ?>
            <div class="alert alert-warning alert-dismissible fade show">🗑️ Type deleted.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
          <?php endif; ?>

          <!-- Form -->
          <form method="POST" class="row g-3 mb-4">
            <?php if ($editMode): ?>
              <input type="hidden" name="id" value="<?= $editData['id'] ?>">
            <?php endif; ?>
            <div class="col-md-8">
              <input type="text" name="type_name" class="form-control" placeholder="Enter type name" required
                     value="<?= $editMode ? htmlspecialchars($editData['name']) : '' ?>">
            </div>
            <div class="col-md-4 d-grid">
              <button class="btn btn-<?= $editMode ? 'warning' : 'primary' ?>">
                <?= $editMode ? '✏️ Update Type' : '➕ Add Type' ?>
              </button>
              <?php if ($editMode): ?>
                <a href="types.php" class="btn btn-secondary mt-2">❌ Cancel</a>
              <?php endif; ?>
            </div>
          </form>

          <!-- Table -->
          <div class="table-responsive">
            <table class="table table-bordered table-striped small">
              <thead class="table-light">
                <tr>
                  <th>ID</th>
                  <th>Type Name</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($types)): ?>
                  <tr><td colspan="3">No types found.</td></tr>
                <?php else: ?>
                  <?php foreach ($types as $type): ?>
                    <tr>
                      <td><?= $type['id'] ?></td>
                      <td><?= htmlspecialchars($type['name']) ?></td>
                      <td>
                        <?php if ($type['id'] > 3): ?>
                          <a href="?edit=<?= $type['id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
                          <a href="?delete=<?= $type['id'] ?>" class="btn btn-sm btn-danger"
                             onclick="return confirm('Delete this type?')">🗑 Delete</a>
                        <?php else: ?>
                          <span class="text-muted small">🔒 Protected</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach ?>
                <?php endif ?>
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<style>
.drop-wrapper {
  margin-left: 260px;
  padding: 20px;
  background-color: #f3f6fd;
  min-height: 100vh;
}
</style>
