<?php
include_once '../config/db.php';
include_once '../config/auth.php';
include_once '../config/settings.php';
requireAdmin();

$msg = '';
$admin_id = $_SESSION['admin_id'];

// Fetch current admin data
$stmt = $pdo->prepare("SELECT name, logo FROM admins WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);

  // Handle logo upload if exists
  if (!empty($_FILES['logo']['name'])) {
    $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
    $filename = 'uploads/logos/admin_' . $admin_id . '_' . time() . '.' . $ext;
    move_uploaded_file($_FILES['logo']['tmp_name'], '../' . $filename);
  } else {
    $filename = $admin['logo'];
  }

  // Update DB
  $stmt = $pdo->prepare("UPDATE admins SET name = ?, logo = ? WHERE id = ?");
  $stmt->execute([$name, $filename, $admin_id]);

  $_SESSION['admin_name'] = $name;
  $msg = "Profile updated successfully.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Profile - <?= $settings['site_name']; ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card shadow">
        <div class="card-header bg-dark text-white">
          <h5 class="mb-0">Update Profile</h5>
        </div>
        <div class="card-body">
          <?php if ($msg): ?><div class="alert alert-success"><?= $msg; ?></div><?php endif; ?>
          <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
              <label>Name</label>
              <input type="text" name="name" value="<?= htmlspecialchars($admin['name']); ?>" required class="form-control">
            </div>
            <div class="mb-3">
              <label>Logo (optional)</label><br>
              <?php if ($admin['logo']): ?>
                <img src="../<?= $admin['logo']; ?>" style="height: 50px;" class="mb-2 d-block">
              <?php endif; ?>
              <input type="file" name="logo" class="form-control">
            </div>
            <div class="d-grid">
              <button type="submit" class="btn btn-primary">Update</button>
            </div>
          </form>
        </div>
      </div>
      <div class="text-end mt-2">
        <a href="dashboard.php" class="small text-muted">← Back to Dashboard</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
