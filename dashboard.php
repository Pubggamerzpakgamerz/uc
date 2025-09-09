<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../config/auth.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
require_once '../includes/breadcrumb.php';
require_once '../config/db.php';

// 🔄 Dynamic Stats
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$pendingTrips = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$activeDrivers = $pdo->query("SELECT COUNT(*) FROM drivers WHERE status = 'active'")->fetchColumn();
$totalAgents = $pdo->query("SELECT COUNT(*) FROM agents")->fetchColumn();

$todayBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$tomorrowDrivers = $pdo->query("SELECT COUNT(*) FROM driver_trips WHERE travel_date = CURDATE() + INTERVAL 1 DAY")->fetchColumn();
$pendingCancellations = $pdo->query("SELECT COUNT(*) FROM bookings WHERE cancel_requested = 1 AND status != 'cancelled'")->fetchColumn();
?>

<div class="admin-main-content">
  <div class="container-fluid px-4">
    <div class="row mt-4">
      <div class="col-12">
        <h2 class="fw-bold text-primary mb-4"><i class="fas fa-tachometer-alt me-2"></i> Admin Dashboard</h2>
      </div>

      <!-- Summary Cards -->
      <div class="col-md-3 mb-4">
        <div class="card border-0 shadow rounded-4 text-center p-3 bg-white">
          <div class="card-body">
            <h6 class="text-muted">Total Bookings</h6>
            <h3 class="fw-bold text-primary"><?= $totalBookings ?></h3>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-4">
        <div class="card border-0 shadow rounded-4 text-center p-3 bg-white">
          <div class="card-body">
            <h6 class="text-muted">Pending Trips</h6>
            <h3 class="fw-bold text-warning"><?= $pendingTrips ?></h3>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-4">
        <div class="card border-0 shadow rounded-4 text-center p-3 bg-white">
          <div class="card-body">
            <h6 class="text-muted">Active Drivers</h6>
            <h3 class="fw-bold text-success"><?= $activeDrivers ?></h3>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-4">
        <div class="card border-0 shadow rounded-4 text-center p-3 bg-white">
          <div class="card-body">
            <h6 class="text-muted">Total Agents</h6>
            <h3 class="fw-bold text-info"><?= $totalAgents ?></h3>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Activity or Graph Area -->
    <div class="row">
      <div class="col-md-8 mb-4">
        <div class="card border-0 shadow rounded-4">
          <div class="card-header bg-light border-bottom fw-semibold">
            📈 Booking Summary Chart (Coming Soon)
          </div>
          <div class="card-body text-center text-muted">
            Chart Placeholder
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-4">
        <div class="card border-0 shadow rounded-4">
          <div class="card-header bg-light border-bottom fw-semibold">
            🔔 Notifications
          </div>
          <div class="card-body">
            <ul class="list-unstyled">
              <li>🆕 <?= $todayBookings ?> new bookings today</li>
              <li>📢 <?= $tomorrowDrivers ?> driver(s) assigned for tomorrow</li>
              <li>📝 <?= $pendingCancellations ?> pending cancellations</li>
            </ul>
          </div>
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
