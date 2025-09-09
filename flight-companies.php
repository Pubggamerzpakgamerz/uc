<?php
// https://uc.emartgalaxy.com/admin/flight-companies.php
require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

$success = '';
$error = '';

// ✅ Add or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $name = trim($_POST['name']);
    $code = strtoupper(trim($_POST['code']));
    $logo = $_FILES['logo']['name'] ?? '';

    if ($name !== '' && $code !== '') {
        $check = $pdo->prepare("SELECT id FROM flight_companies WHERE (name = ? OR code = ?)" . ($id ? " AND id != ?" : ""));
        $params = [$name, $code];
        if ($id) $params[] = $id;
        $check->execute($params);

        if ($check->rowCount() > 0) {
            $error = "🚫 Airline with this name or code already exists.";
        } else {
            $logoPath = '';
            if ($logo && $_FILES['logo']['tmp_name']) {
                $ext = pathinfo($logo, PATHINFO_EXTENSION);
                $logoName = 'flight_' . uniqid() . '.' . $ext;
                $uploadPath = '../Uploads/flights/' . $logoName;
                if (!is_dir('../Uploads/flights/')) {
                    mkdir('../Uploads/flights/', 0755, true);
                }
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadPath)) {
                    $logoPath = $logoName;
                } else {
                    $error = "🚫 Failed to upload logo.";
                }
            }

            if (!$error) {
                if ($id) {
                    $update = "UPDATE flight_companies SET name = ?, code = ?";
                    $params = [$name, $code];
                    if ($logoPath) {
                        $update .= ", logo = ?";
                        $params[] = $logoPath;
                    }
                    $update .= " WHERE id = ?";
                    $params[] = $id;
                    $pdo->prepare($update)->execute($params);
                    $success = "✏️ Airline updated.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO flight_companies (name, code, logo, status) VALUES (?, ?, ?, 'active')");
                    $stmt->execute([$name, $code, $logoPath]);
                    $success = "✅ Airline added.";
                }
                header("Location: flight-companies.php");
                exit;
            }
        }
    } else {
        $error = "🚫 Name and code are required.";
    }
}

// ✅ Toggle Status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $stmt = $pdo->prepare("SELECT status FROM flight_companies WHERE id = ?");
    $stmt->execute([$_GET['toggle']]);
    $row = $stmt->fetch();
    if ($row) {
        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE flight_companies SET status = ? WHERE id = ?")->execute([$newStatus, $_GET['toggle']]);
        header("Location: flight-companies.php");
        exit;
    }
}

// ✅ Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $pdo->prepare("DELETE FROM flight_companies WHERE id = ?")->execute([$_GET['delete']]);
    header("Location: flight-companies.php");
    exit;
}

// Fetch companies
$companies = $pdo->query("SELECT * FROM flight_companies ORDER BY id DESC")->fetchAll();

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<div class="admin-main-content">
    <div class="container-fluid px-4">
        <div class="card border-0 shadow rounded-4 p-4 mt-4">
            <h4 class="fw-bold text-primary mb-4">✈️ Manage Flight Companies</h4>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Add/Edit Form -->
            <form method="POST" enctype="multipart/form-data" class="row g-3 mb-4">
                <input type="hidden" name="id" id="edit-id">
                <div class="col-md-3">
                    <input type="text" name="name" id="edit-name" class="form-control" placeholder="Flight Company Name" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="code" id="edit-code" class="form-control" placeholder="Code (e.g. EK)" required>
                </div>
                <div class="col-md-4">
                    <input type="file" name="logo" class="form-control" accept="image/*">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary w-100">➕ Save Company</button>
                </div>
            </form>

            <!-- 🔍 Search Bar -->
            <input type="text" class="form-control mb-3 w-25" id="companySearch" placeholder="🔍 Search companies...">

            <div class="scroll-wrapper">
                <div class="scroll-container">
                    <table class="table table-bordered table-striped small mb-0" id="companyTable">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Code</th>
                                <th>Logo</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($companies as $c): ?>
                                <tr>
                                    <td><?= $c['id'] ?></td>
                                    <td><?= htmlspecialchars($c['name']) ?></td>
                                    <td><?= htmlspecialchars($c['code']) ?></td>
                                    <td>
                                        <?php if (!empty($c['logo'])): ?>
                                            <img src="../Uploads/flights/<?= htmlspecialchars($c['logo']) ?>" width="50" alt="logo">
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="get" class="d-inline">
                                            <input type="hidden" name="toggle" value="<?= $c['id'] ?>">
                                            <label class="switch">
                                                <input type="checkbox" onchange="this.form.submit()" <?= $c['status'] === 'active' ? 'checked' : '' ?>>
                                                <span class="slider round"></span>
                                            </label>
                                        </form>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-warning" onclick="editCompany(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['name'])) ?>', '<?= htmlspecialchars(addslashes($c['code'])) ?>')">✏️ Edit</button>
                                        <a href="?delete=<?= $c['id'] ?>" onclick="return confirm('Delete this flight company?')" class="btn btn-sm btn-danger">🗑</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($companies)): ?>
                                <tr><td colspan="6" class="text-center">No flight companies found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Edit company function
    function editCompany(id, name, code) {
        document.getElementById('edit-id').value = id;
        document.getElementById('edit-name').value = name;
        document.getElementById('edit-code').value = code;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Search functionality
    const searchBar = document.getElementById('companySearch');
    const rows = document.querySelectorAll('#companyTable tbody tr');

    if (!searchBar) {
        console.error('Search bar element with ID "companySearch" not found.');
        return;
    }

    if (!rows.length) {
        console.warn('No table rows found in #companyTable tbody.');
        return;
    }

    searchBar.addEventListener('input', function () {
        const val = this.value.toLowerCase();
        rows.forEach(row => {
            const name = row.querySelectorAll('td')[1]?.textContent.toLowerCase() || '';
            const code = row.querySelectorAll('td')[2]?.textContent.toLowerCase() || '';
            const searchableText = `${name} ${code}`;
            row.style.display = searchableText.includes(val) ? '' : 'none';
        });
    });

    // Expose editCompany to global scope for button onclick
    window.editCompany = editCompany;
});
</script>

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
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
}
.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 24px;
}
.slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 2px;
    bottom: 2px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}
input:checked + .slider {
    background-color: #28a745;
}
input:checked + .slider:before {
    transform: translateX(26px);
}
.switch:hover .slider {
    background-color: #aaa;
}
input:checked + .switch:hover .slider {
    background-color: #218838;
}
</style>

<?php require_once '../includes/footer.php'; ?>