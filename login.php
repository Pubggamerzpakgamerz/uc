<?php
session_start();
require_once '../config/db.php';
require_once '../config/settings.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email']);
  $password = $_POST['password'];

  $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
  $stmt->execute([$email]);
  $admin = $stmt->fetch();

  if ($admin && password_verify($password, $admin['password'])) {
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_name'] = $admin['name'];
    header("Location: dashboard.php");
    exit();
  } else {
    $message = "Invalid email or password.";
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Login - <?= $settings['site_name']; ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-4">
        <div class="text-center mb-3">
          <!-- ✅ Website Default Logo from settings -->
          <img src="../<?= $settings['default_logo']; ?>" alt="Logo" style="height: 50px;">
        </div>
        <div class="card shadow">
          <div class="card-header bg-dark text-white text-center">
            <h5 class="mb-0">Admin Login</h5>
          </div>
          <div class="card-body">
            <?php if ($message): ?>
              <div class="alert alert-danger"><?= $message; ?></div>
            <?php endif; ?>
            <form method="POST">
              <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email" required class="form-control">
              </div>
              <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" required class="form-control">
              </div>
              <div class="d-grid mb-2">
                <button type="submit" class="btn btn-dark">Login</button>
              </div>
              <div class="text-end">
                <a href="forgot-password.php" class="small">Forgot Password?</a>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
