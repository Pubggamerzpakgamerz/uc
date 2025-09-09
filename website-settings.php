<?php
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../config/settings.php';
requireAdmin();

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $site_name = trim($_POST['site_name']);
  $currency = trim($_POST['currency']);
  $timezone = trim($_POST['timezone']);

  // ✅ Handle Logo Upload
  $default_logo = $settings['default_logo'];
  if (!empty($_FILES['default_logo']['name'])) {
    $ext = pathinfo($_FILES['default_logo']['name'], PATHINFO_EXTENSION);
    $filename = 'uploads/logos/default_' . time() . '.' . $ext;
    move_uploaded_file($_FILES['default_logo']['tmp_name'], '../' . $filename);
    $default_logo = $filename;
  }

  // ✅ Update single row
  $stmt = $pdo->prepare("UPDATE settings SET site_name = ?, default_logo = ?, currency = ?, timezone = ? WHERE id = 1");
  $stmt->execute([$site_name, $default_logo, $currency, $timezone]);

  $msg = "Website settings updated successfully.";
  $settings['site_name'] = $site_name;
  $settings['default_logo'] = $default_logo;
  $settings['currency'] = $currency;
  $settings['timezone'] = $timezone;
  date_default_timezone_set($timezone);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Website Settings - <?= $settings['site_name']; ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card shadow">
        <div class="card-header bg-dark text-white text-center">
          <h5 class="mb-0">Website Settings</h5>
        </div>
        <div class="card-body">
          <?php if ($msg): ?><div class="alert alert-success"><?= $msg; ?></div><?php endif; ?>
          <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
              <label>Site Name</label>
              <input type="text" name="site_name" value="<?= htmlspecialchars($settings['site_name']); ?>" required class="form-control">
            </div>
            <div class="mb-3">
              <label>Default Logo</label><br>
              <img src="../<?= $settings['default_logo']; ?>" style="height: 50px;" class="mb-2 d-block">
              <input type="file" name="default_logo" class="form-control">
            </div>
            <div class="mb-3">
              <label>Currency (e.g., SAR, USD)</label>
              <input type="text" name="currency" value="<?= $settings['currency']; ?>" required class="form-control">
            </div>
            <div class="mb-3">
              <label>Timezone</label>
              <select name="timezone" class="form-select" required>
                <?php foreach (timezone_identifiers_list() as $tz): ?>
                  <option value="<?= $tz; ?>" <?= ($settings['timezone'] === $tz) ? 'selected' : ''; ?>>
                    <?= $tz; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="d-grid">
              <button type="submit" class="btn btn-primary">Save Settings</button>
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
