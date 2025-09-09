<?php
require_once '../config/db.php';
require_once '../config/settings.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email']);
  $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
  $stmt->execute([$email]);

  if ($stmt->rowCount()) {
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE admins SET reset_token = ?, reset_at = NOW() WHERE email = ?")
        ->execute([$token, $email]);

    $reset_link = "https://yourdomain.com/admin/reset-password.php?token=$token";

    // 📧 Send email
    $to = $email;
    $subject = "Reset Your Password - " . $settings['site_name'];
    $message = "Dear Admin,\n\nClick the link below to reset your password:\n\n$reset_link\n\nThis link will expire in 1 hour.\n\nRegards,\n" . $settings['site_name'];
    $headers = "From: no-reply@yourdomain.com";

    @mail($to, $subject, $message, $headers);
  }

  // 🛡 Always show generic message
  $msg = "If this email exists in our system, a reset link has been sent.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Forgot Password - <?= $settings['site_name']; ?></title>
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
          <h5 class="mb-0">Forgot Password</h5>
        </div>
        <div class="card-body">
          <?php if ($msg): ?><div class="alert alert-info"><?= $msg; ?></div><?php endif; ?>
          <form method="POST">
            <div class="mb-3">
              <label>Email</label>
              <input type="email" name="email" required class="form-control">
            </div>
            <div class="d-grid">
              <button type="submit" class="btn btn-primary">Send Reset Link</button>
            </div>
          </form>
          <div class="text-end mt-3">
            <a href="login.php" class="small">← Back to Login</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
