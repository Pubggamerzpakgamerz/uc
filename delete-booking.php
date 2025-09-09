<?php
session_start();
header('Content-Type: application/json');

include_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['agent_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid booking ID']);
    exit;
}

try {
    // Check if booking exists
    $checkStmt = $pdo->prepare("SELECT id FROM bookings WHERE id = :id");
    $checkStmt->bindValue(':id', $id, PDO::PARAM_INT);
    $checkStmt->execute();
    if (!$checkStmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Booking not found']);
        exit;
    }

    // Delete booking
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode(['success' => true, 'error' => '']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>