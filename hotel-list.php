<?php
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';

$success = '';
$error = '';
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;
$search = trim($_GET['search'] ?? '');

// ✅ City Lookup
$cities = $pdo->query("SELECT * FROM cities WHERE status = 'active' ORDER BY name")->fetchAll();

// ✅ Hotels by selected city
$selectedCityId = $_GET['city_id'] ?? null;
$hotels = [];
$totalHotels = 0;
if ($selectedCityId && is_numeric($selectedCityId)) {
  $queryBase = "FROM hotels WHERE city_id = ?";
  $params = [$selectedCityId];

  if ($search) {
    $queryBase .= " AND name LIKE ?";
    $params[] = "%$search%";
  }

  $stmt = $pdo->prepare("SELECT COUNT(*) $queryBase");
  $stmt->execute($params);
  $totalHotels = $stmt->fetchColumn();

  $stmt = $pdo->prepare("SELECT * $queryBase ORDER BY name LIMIT $perPage OFFSET $offset");
  $stmt->execute($params);
  $hotels = $stmt->fetchAll();
}

// ✅ Add or Update Hotel
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $hotelName = trim($_POST['name']);
  $type = $_POST['type'] ?? 'General';
  $cityId = $_POST['city_id'];
  $id = $_POST['id'] ?? '';
  $image = $_FILES['image']['name'] ?? '';

  if ($hotelName !== '' && is_numeric($cityId)) {
    $check = $pdo->prepare("SELECT id FROM hotels WHERE name = ? AND city_id = ?" . ($id ? " AND id != ?" : ""));
    $params = [$hotelName, $cityId];
    if ($id) $params[] = $id;
    $check->execute($params);

    if ($check->rowCount() > 0) {
      $error = "🚫 Hotel already exists in this city.";
    } else {
      $imagePath = '';
      if ($image && $_FILES['image']['tmp_name']) {
        $ext = pathinfo($image, PATHINFO_EXTENSION);
        $imageName = 'hotel_' . uniqid() . '.' . $ext;
        $uploadPath = '../uploads/hotels/' . $imageName;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath);
        $imagePath = $imageName;
      }

      if ($id) {
        $update = "UPDATE hotels SET name = ?, type = ?";
        $params = [$hotelName, $type];
        if ($imagePath) {
          $update .= ", image = ?";
          $params[] = $imagePath;
        }
        $update .= " WHERE id = ?";
        $params[] = $id;
        $pdo->prepare($update)->execute($params);
        $success = "✏️ Hotel updated.";
      } else {
        $stmt = $pdo->prepare("INSERT INTO hotels (city_id, name, type, image, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->execute([$cityId, $hotelName, $type, $imagePath]);
        $success = "✅ Hotel added.";
      }
    }
  }
  header("Location: hotel-list.php?city_id=" . $cityId);
  exit;
}

// ✅ Toggle Hotel Status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
  $stmt = $pdo->prepare("SELECT status, city_id FROM hotels WHERE id = ?");
  $stmt->execute([$_GET['toggle']]);
  $hotel = $stmt->fetch();
  if ($hotel) {
    $newStatus = $hotel['status'] === 'active' ? 'inactive' : 'active';
    $pdo->prepare("UPDATE hotels SET status = ? WHERE id = ?")->execute([$newStatus, $_GET['toggle']]);
    header("Location: hotel-list.php?city_id=" . $hotel['city_id']);
    exit;
  }
}

// ✅ Delete Hotel
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $stmt = $pdo->prepare("SELECT city_id FROM hotels WHERE id = ?");
  $stmt->execute([$_GET['delete']]);
  $hotel = $stmt->fetch();
  if ($hotel) {
    $pdo->prepare("DELETE FROM hotels WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: hotel-list.php?city_id=" . $hotel['city_id']);
    exit;
  }
}
?>

<div class="admin-main-content">
  <div class="container-fluid px-4">
    <div class="card border-0 shadow rounded-4 p-4 mt-4">
      <h4 class="fw-bold text-primary mb-4">🏨 Hotels by City</h4>

      <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif; ?>

      <form method="get" class="mb-4 row g-2 align-items-center">
        <div class="col-md-6">
          <div class="input-group">
            <label class="input-group-text">Select City</label>
            <select name="city_id" class="form-select" onchange="this.form.submit()" required>
              <option value="">Choose...</option>
              <?php foreach ($cities as $c): ?>
                <option value="<?= $c['id'] ?>" <?= ($selectedCityId == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <?php if ($selectedCityId): ?>
        <div class="col-md-6">
          <input type="hidden" name="city_id" value="<?= $selectedCityId ?>">
          <input type="text" name="search" class="form-control" placeholder="🔍 Search hotels..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <?php endif; ?>
      </form>

      <?php if ($selectedCityId): ?>
      <form method="POST" enctype="multipart/form-data" class="row g-3 mb-4">
        <input type="hidden" name="city_id" value="<?= $selectedCityId ?>">
        <input type="hidden" name="id" id="edit-id">
        <div class="col-md-3">
          <input type="text" name="name" id="edit-name" class="form-control" placeholder="Hotel Name" required>
        </div>
        <div class="col-md-2">
          <select name="type" id="edit-type" class="form-select" required>
            <option value="">Type</option>
            <option value="5 Star">5 Star</option>
            <option value="Budget">Budget</option>
            <option value="General">General</option>
          </select>
        </div>
        <div class="col-md-3">
          <input type="file" name="image" accept="image/*" class="form-control">
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100">💾 Save Hotel</button>
        </div>
        <div class="col-md-2">
          <a href="hotel-list.php?city_id=<?= $selectedCityId ?>" class="btn btn-secondary w-100">Cancel</a>
        </div>
      </form>

      <div class="scroll-wrapper">
        <div class="scroll-container" id="scrollContainer">
          <table class="table table-bordered table-striped small mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Type</th>
                <th>Image</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($hotels as $h): ?>
                <tr>
                  <td><?= $h['id'] ?></td>
                  <td><?= htmlspecialchars($h['name']) ?></td>
                  <td><?= htmlspecialchars($h['type']) ?></td>
                  <td>
                    <?php if (!empty($h['image'])): ?>
                      <img src="../uploads/hotels/<?= $h['image'] ?>" width="50" alt="Image">
                    <?php else: ?> — <?php endif; ?>
                  </td>
                  <td>
                    <form method="get" class="d-inline">
                      <input type="hidden" name="toggle" value="<?= $h['id'] ?>">
                      <input type="hidden" name="city_id" value="<?= $selectedCityId ?>">
                      <label class="switch">
                        <input type="checkbox" onchange="this.form.submit()" <?= $h['status'] === 'active' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                      </label>
                    </form>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-warning" onclick="editHotel(<?= $h['id'] ?>, '<?= htmlspecialchars(addslashes($h['name'])) ?>', '<?= $h['type'] ?>')">✏️ Edit</button>
                    <a href="?delete=<?= $h['id'] ?>&city_id=<?= $selectedCityId ?>" onclick="return confirm('Delete this hotel?')" class="btn btn-sm btn-danger">🗑</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <?php
        $totalPages = ceil($totalHotels / $perPage);
        if ($totalPages > 1): ?>
          <nav class="mt-3">
            <ul class="pagination">
              <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                  <a class="page-link" href="hotel-list.php?city_id=<?= $selectedCityId ?>&page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
              <?php endfor; ?>
            </ul>
          </nav>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function editHotel(id, name, type) {
  document.getElementById('edit-id').value = id;
  document.getElementById('edit-name').value = name;
  document.getElementById('edit-type').value = type;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<?php require_once '../includes/footer.php'; ?>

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
  position: relative; display: inline-block; width: 42px; height: 22px;
}
.switch input { opacity: 0; width: 0; height: 0; }
.slider {
  position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
  background-color: #ccc; transition: .4s; border-radius: 34px;
}
.slider:before {
  position: absolute; content: ""; height: 16px; width: 16px; left: 3px; bottom: 3px;
  background-color: white; transition: .4s; border-radius: 50%;
}
input:checked + .slider { background-color: #0d6efd; }
input:checked + .slider:before { transform: translateX(20px); }
</style>
