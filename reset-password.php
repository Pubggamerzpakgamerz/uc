<?php
require_once '../config/db.php';
require_once '../config/settings.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$showForm = true;

if ($token) {
  $stmt = $pdo->prepare("SELECT * FROM admins WHERE reset_token = ?");
  $stmt->execute([$token]);
  $admin = $stmt->fetch();

  if (!$admin) {
    $error = "Invalid or expired reset link.";
    $showForm = false;
  } else {
    // Check if expired (after 1 hour)
    $resetTime = strtotime($admin['reset_at']);
    if (time() - $resetTime > 3600) {
      $error = "Reset link has expired. Please request again.";
      $showForm = false;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $newpass = $_POST['password'];
      $hashed = password_hash($newpass, PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE admins SET password = ?, reset_token = NULL, reset_at = NULL WHERE id = ?")
          ->execute([$hashed, $admin['id']]);
      $success = "Password updated successfully. <a href='login.php'>Click here to login</a>.";
      $showForm = false;
    }
  }
} else {
  $error = "Missing token.";
  $showForm = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Reset Password - <?= $settings['site_name']; ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-4">
      <div class="text-center mb-3">
        <img src="../<?= $settings['default_logo']; ?>" style="height: 50px;">
      </div>
      <div class="card shadow">
        <div class="card-header bg-dark text-white text-center">
          <h5 class="mb-0">Reset Password</h5>
        </div>
        <div class="card-body">
          <?php if ($error): ?><div class="alert alert-danger"><?= $error; ?></div><?php endif; ?>
          <?php if ($success): ?><div class="alert alert-success"><?= $success; ?></div><?php endif; ?>

          <?php if ($showForm): ?>
          <form method="POST">
            <div class="mb-3">
              <label>New Password</label>
              <input type="password" name="password" required class="form-control">
            </div>
            <div class="d-grid">
              <button type="submit" class="btn btn-success">Update Password</button>
            </div>
          </form>
          <?php endif; ?>
        </div>
      </div>
      <div class="text-end mt-2">
        <a href="login.php" class="small text-muted">← Back to Login</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
