<?php
// https://uc.emartgalaxy.com/admin/agents.php
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable display errors to prevent output
ini_set('log_errors', 1); // Log errors instead
date_default_timezone_set('Asia/Riyadh');

require_once '../config/auth.php';
requireAdmin();
require_once '../config/db.php';

$success = '';
$error = '';

// ✅ Toggle Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $stmt = $pdo->prepare("SELECT status FROM agents WHERE id = ?");
    $stmt->execute([$_POST['toggle_id']]);
    if ($agent = $stmt->fetch()) {
        $newStatus = $agent['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE agents SET status = ? WHERE id = ?")->execute([$newStatus, $_POST['toggle_id']]);
        header("Location: agents.php?toggled=1");
        exit;
    }
}

// ✅ Add Agent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_agent'])) {
    $name = trim($_POST['add_name']);
    $agency = trim($_POST['add_agency']);
    $email = trim($_POST['add_email']);
    $password = $_POST['add_password'];
    $confirm = $_POST['add_confirm'];
    $country = $_POST['add_country'] ?? '';
    $city = $_POST['add_city'] ?? '';
    $address = $_POST['add_address'] ?? '';
    $contact = $_POST['add_contact'] ?? '';
    $whatsapp = $_POST['add_whatsapp'] ?? '';
    $wallet = is_numeric($_POST['add_wallet']) ? (float)$_POST['add_wallet'] : 0;
    $credit = is_numeric($_POST['add_credit']) ? (float)$_POST['add_credit'] : 0;
    $category = $_POST['add_category'] ?? null;
    $status = $_POST['add_status'] ?? 'active';
    $logoPath = '';

    if (empty($name) || empty($agency) || empty($email) || empty($password)) {
        $_SESSION['form_error'] = "❌ Name, agency, email, and password are required.";
        header("Location: agents.php?error=1");
        exit;
    }

    if ($password !== $confirm) {
        $_SESSION['form_error'] = "❌ Passwords do not match.";
        header("Location: agents.php?error=1");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM agents WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $_SESSION['form_error'] = "❌ Email already exists.";
        header("Location: agents.php?error=1");
        exit;
    }

    if (!empty($_FILES['add_logo']['name'])) {
        $ext = pathinfo($_FILES['add_logo']['name'], PATHINFO_EXTENSION);
        $newName = 'uploads/logos/agent_' . time() . '.' . $ext;
        if (!is_dir('../uploads/logos/')) {
            mkdir('../uploads/logos/', 0755, true);
        }
        if (move_uploaded_file($_FILES['add_logo']['tmp_name'], '../' . $newName)) {
            $logoPath = $newName;
        } else {
            $_SESSION['form_error'] = "❌ Failed to upload logo.";
            header("Location: agents.php?error=1");
            exit;
        }
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO agents (name, agency_name, email, password, country, city, address, contact, whatsapp, logo, wallet_amount, credit_limit, category_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $name,
        $agency,
        $email,
        $hashed,
        $country,
        $city,
        $address,
        $contact,
        $whatsapp,
        $logoPath,
        $wallet,
        $credit,
        $category,
        $status
    ]);

    header("Location: agents.php?added=1");
    exit;
}

// ✅ Edit Agent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $fields = [
        'name' => trim($_POST['edit_name']),
        'agency_name' => trim($_POST['edit_agency']),
        'email' => trim($_POST['edit_email']),
        'country' => $_POST['edit_country'] ?? '',
        'city' => $_POST['edit_city'] ?? '',
        'address' => $_POST['edit_address'] ?? '',
        'contact' => $_POST['edit_contact'] ?? '',
        'whatsapp' => $_POST['edit_whatsapp'] ?? '',
        'wallet_amount' => is_numeric($_POST['edit_wallet']) ? (float)$_POST['edit_wallet'] : 0,
        'credit_limit' => is_numeric($_POST['edit_credit']) ? (float)$_POST['edit_credit'] : 0
    ];

    if (empty($fields['name']) || empty($fields['agency_name']) || empty($fields['email'])) {
        $_SESSION['form_error'] = "❌ Name, agency, and email are required.";
        header("Location: agents.php?error=1");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM agents WHERE email = ? AND id != ?");
    $stmt->execute([$fields['email'], $_POST['edit_id']]);
    if ($stmt->fetch()) {
        $_SESSION['form_error'] = "❌ Email already exists.";
        header("Location: agents.php?error=1");
        exit;
    }

    if (!empty($_FILES['edit_logo']['name'])) {
        $ext = pathinfo($_FILES['edit_logo']['name'], PATHINFO_EXTENSION);
        $newName = 'uploads/logos/agent_' . time() . '.' . $ext;
        if (!is_dir('../uploads/logos/')) {
            mkdir('../uploads/logos/', 0755, true);
        }
        if (move_uploaded_file($_FILES['edit_logo']['tmp_name'], '../' . $newName)) {
            $fields['logo'] = $newName;
        } else {
            $_SESSION['form_error'] = "❌ Failed to upload logo.";
            header("Location: agents.php?error=1");
            exit;
        }
    }

    if (!empty($_POST['edit_password'])) {
        $fields['password'] = password_hash($_POST['edit_password'], PASSWORD_BCRYPT);
    }

    $setClause = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
    $pdo->prepare("UPDATE agents SET $setClause WHERE id = ?")
         ->execute([...array_values($fields), $_POST['edit_id']]);
    header("Location: agents.php?updated=1");
    exit;
}

// ✅ Success/Error Messages
if (isset($_GET['added'])) $success = "✅ Agent added.";
if (isset($_GET['updated'])) $success = "✏️ Agent updated.";
if (isset($_GET['toggled'])) $success = "🔁 Status toggled.";
if (isset($_GET['error']) && isset($_SESSION['form_error'])) {
    $error = $_SESSION['form_error'];
    unset($_SESSION['form_error']);
}

// --- Fetch Data ---
$categoriesList = $pdo->query("SELECT * FROM agent_categories ORDER BY category_name")->fetchAll();
$agents = $pdo->query("
    SELECT 
        a.*,
        c.category_name
    FROM agents a 
    LEFT JOIN agent_categories c ON a.category_id = c.id 
    ORDER BY c.category_name, a.id DESC
")->fetchAll();

$categories = [];
foreach ($agents as $a) {
    $cat = $a['category_name'] ?: 'Uncategorized';
    $categories[$cat][] = $a;
}

// Now include output-generating files
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../includes/topbar.php';
?>

<div class="admin-main-content">
    <div class="container-fluid px-4">
        <h4 class="fw-bold text-primary mt-4 mb-3">🧑‍💼 Manage Agents</h4>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addModal">➕ Add New Agent</button>

        <ul class="nav nav-pills mb-3" id="agentTab" role="tablist">
            <?php $i = 0; foreach ($categories as $cat => $list): ?>
                <li class="nav-item">
                    <button class="nav-link <?= $i === 0 ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tab-<?= $i ?>">
                        <?= htmlspecialchars($cat) ?> (<?= count($list) ?>)
                    </button>
                </li>
            <?php $i++; endforeach; ?>
        </ul>

        <div class="tab-content" id="agentTabContent">
            <?php $i = 0; foreach ($categories as $cat => $list): ?>
                <div class="tab-pane fade <?= $i === 0 ? 'show active' : '' ?>" id="tab-<?= $i ?>">
                    <div class="card border-0 shadow rounded-4 p-4 mb-4">
                        <h5 class="fw-bold text-primary">Category: <?= htmlspecialchars($cat) ?></h5>
                        <input type="text" class="form-control mb-3 w-25 search-bar" placeholder="🔍 Search agents..." data-tab-id="tab-<?= $i ?>">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped small align-middle" id="agentTable-<?= $i ?>">
                                <thead class="table-light">
                                    <tr>
                                        <th>Logo</th>
                                        <th>Name</th>
                                        <th>Agency</th>
                                        <th>Email</th>
                                        <th>Wallet</th>
                                        <th>Credit</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($list as $a): ?>
                                        <tr>
                                            <td><img src="../<?= htmlspecialchars($a['logo'] ?: 'uploads/logos/default-logo.png') ?>" style="height: 40px;" alt="logo"></td>
                                            <td><?= htmlspecialchars($a['name']) ?></td>
                                            <td><?= htmlspecialchars($a['agency_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($a['email']) ?></td>
                                            <td>SAR <?= number_format($a['wallet_amount'], 2) ?></td>
                                            <td>SAR <?= number_format($a['credit_limit'], 2) ?></td>
                                            <td>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="toggle_id" value="<?= $a['id'] ?>">
                                                    <label class="switch">
                                                        <input type="checkbox" name="toggle" onchange="this.form.submit()" <?= $a['status'] === 'active' ? 'checked' : '' ?>>
                                                        <span class="slider round"></span>
                                                    </label>
                                                </form>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-warning" onclick='fillEditModal(<?= json_encode($a, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>✏️ Edit</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($list)): ?>
                                        <tr><td colspan="8" class="text-center">No agents found in this category.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php $i++; endforeach; ?>
            <?php if (empty($categories)): ?>
                <div class="card border-0 shadow rounded-4 p-4 mb-4">
                    <p class="text-center">No agents found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">➕ Add New Agent</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <input type="hidden" name="add_agent" value="1">
                <div class="col-md-6"><label>Name</label><input type="text" name="add_name" class="form-control" required></div>
                <div class="col-md-6"><label>Agency</label><input type="text" name="add_agency" class="form-control" required></div>
                <div class="col-md-6"><label>Email</label><input type="email" name="add_email" class="form-control" required></div>
                <div class="col-md-6"><label>Password</label><input type="password" name="add_password" class="form-control" required></div>
                <div class="col-md-6"><label>Confirm Password</label><input type="password" name="add_confirm" class="form-control" required></div>
                <div class="col-md-6"><label>Country</label><input type="text" name="add_country" class="form-control"></div>
                <div class="col-md-6"><label>City</label><input type="text" name="add_city" class="form-control"></div>
                <div class="col-md-6"><label>Address</label><input type="text" name="add_address" class="form-control"></div>
                <div class="col-md-6"><label>Contact</label><input type="text" name="add_contact" class="form-control"></div>
                <div class="col-md-6"><label>WhatsApp</label><input type="text" name="add_whatsapp" class="form-control"></div>
                <div class="col-md-6"><label>Wallet Amount</label><input type="number" step="0.01" name="add_wallet" class="form-control"></div>
                <div class="col-md-6"><label>Credit Limit</label><input type="number" step="0.01" name="add_credit" class="form-control"></div>
                <div class="col-md-6">
                    <label>Category</label>
                    <select name="add_category" class="form-select">
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categoriesList as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label>Status</label>
                    <select name="add_status" class="form-select">
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="col-md-12">
                    <label>Logo</label>
                    <input type="file" name="add_logo" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success">➕ Add Agent</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">✏️ Edit Agent</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <input type="hidden" name="edit_id" id="edit-id">
                <div class="col-md-6"><label>Name</label><input type="text" name="edit_name" id="edit-name" class="form-control" required></div>
                <div class="col-md-6"><label>Agency</label><input type="text" name="edit_agency" id="edit-agency" class="form-control" required></div>
                <div class="col-md-6"><label>Email</label><input type="email" name="edit_email" id="edit-email" class="form-control" required></div>
                <div class="col-md-6"><label>Country</label><input type="text" name="edit_country" id="edit-country" class="form-control"></div>
                <div class="col-md-6"><label>City</label><input type="text" name="edit_city" id="edit-city" class="form-control"></div>
                <div class="col-md-6"><label>Address</label><input type="text" name="edit_address" id="edit-address" class="form-control"></div>
                <div class="col-md-6"><label>Contact</label><input type="text" name="edit_contact" id="edit-contact" class="form-control"></div>
                <div class="col-md-6"><label>WhatsApp</label><input type="text" name="edit_whatsapp" id="edit-whatsapp" class="form-control"></div>
                <div class="col-md-6"><label>Wallet Amount</label><input type="number" step="0.01" name="edit_wallet" id="edit-wallet" class="form-control"></div>
                <div class="col-md-6"><label>Credit Limit</label><input type="number" step="0.01" name="edit_credit" id="edit-credit" class="form-control"></div>
                <div class="col-md-6"><label>New Password (optional)</label><input type="password" name="edit_password" class="form-control"></div>
                <div class="col-md-6"><label>Logo</label><input type="file" name="edit_logo" class="form-control" accept="image/*"></div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Edit agent function
    function fillEditModal(agent) {
        document.getElementById('edit-id').value = agent.id;
        document.getElementById('edit-name').value = agent.name;
        document.getElementById('edit-agency').value = agent.agency_name || '';
        document.getElementById('edit-email').value = agent.email;
        document.getElementById('edit-country').value = agent.country || '';
        document.getElementById('edit-city').value = agent.city || '';
        document.getElementById('edit-address').value = agent.address || '';
        document.getElementById('edit-contact').value = agent.contact || '';
        document.getElementById('edit-whatsapp').value = agent.whatsapp || '';
        document.getElementById('edit-wallet').value = agent.wallet_amount;
        document.getElementById('edit-credit').value = agent.credit_limit;
        new bootstrap.Modal(document.getElementById('editModal')).show();
    }

    // Search functionality
    const searchBars = document.querySelectorAll('.search-bar');
    searchBars.forEach(searchBar => {
        const tabId = searchBar.getAttribute('data-tab-id');
        const rows = document.querySelectorAll(`#${tabId} tbody tr`);

        if (!rows.length) {
            console.warn(`No table rows found in #${tabId} tbody.`);
            return;
        }

        searchBar.addEventListener('input', function () {
            const val = this.value.toLowerCase();
            rows.forEach(row => {
                const name = row.querySelectorAll('td')[1]?.textContent.toLowerCase() || '';
                const agency = row.querySelectorAll('td')[2]?.textContent.toLowerCase() || '';
                const email = row.querySelectorAll('td')[3]?.textContent.toLowerCase() || '';
                const searchableText = `${name} ${agency} ${email}`;
                row.style.display = searchableText.includes(val) ? '' : 'none';
            });
        });
    });

    // Expose fillEditModal to global scope for button onclick
    window.fillEditModal = fillEditModal;
});
</script>

<style>
.admin-main-content {
    margin-left: 260px;
    padding: 30px;
    background: #f3f6fd;
    min-height: 100vh;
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