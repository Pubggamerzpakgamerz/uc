<?php
require_once '../config/auth.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
require_once '../config/db.php';

// Approve Agent
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
  $id = (int)$_GET['approve'];
  $stmt = $pdo->prepare("UPDATE agents SET status = 'approved' WHERE id = ?");
  $stmt->execute([$id]);
  header("Location: pending-agents.php?msg=approved");
  exit;
}

// Reject Agent
if (isset($_GET['reject']) && is_numeric($_GET['reject'])) {
  $id = (int)$_GET['reject'];
  $stmt = $pdo->prepare("UPDATE agents SET status = 'rejected' WHERE id = ?");
  $stmt->execute([$id]);
  header("Location: pending-agents.php?msg=rejected");
  exit;
}

// Fetch pending agents
$agents = $pdo->query("SELECT * FROM agents WHERE status = 'pending' ORDER BY created_at DESC")->fetchAll();
?>

<div class="admin-main-content">
  <div class="container-fluid px-4">
    <div class="row mt-4">
      <div class="col-12">
        <div class="card border-0 shadow rounded-4 p-4" style="background: linear-gradient(145deg, #e0e8ff, #ffffff);">
          <h4 class="mb-4 fw-bold text-primary">🕒 Pending Agent Approvals</h4>

          <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
              ✅ Agent <?= htmlspecialchars($_GET['msg']) ?> successfully.
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>

          <?php if (count($agents) === 0): ?>
            <div class="alert alert-info">No pending agent registrations.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-bordered table-striped small">
                <thead class="table-dark">
                  <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Agency</th>
                    <th>Email</th>
                    <th>City</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($agents as $a): ?>
                    <tr>
                      <td><?= $a['id'] ?></td>
                      <td><?= htmlspecialchars($a['name']) ?></td>
                      <td><?= htmlspecialchars($a['agency_name']) ?></td>
                      <td><?= htmlspecialchars($a['email']) ?></td>
                      <td><?= htmlspecialchars($a['city']) ?></td>
                      <td>
                        <a href="?approve=<?= $a['id'] ?>" class="btn btn-success btn-sm">✔ Approve</a>
                        <a href="?reject=<?= $a['id'] ?>" onclick="return confirm('Are you sure to reject this agent?')" class="btn btn-danger btn-sm">✖ Reject</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<style>
.admin-main-content {
  margin-left: 260px;
  padding: 20px;
  background-color: #f3f6fd;
  min-height: 100vh;
}
</style>
