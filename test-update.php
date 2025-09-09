<?php
session_start();
$_SESSION['admin_id'] = 1; // Temporary for testing
include_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');
$data = ['id' => 61, 'field' => 'drop_hotel_id', 'value' => '23'];
try {
    $sql = "UPDATE bookings SET `$data[field]` = :value WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':value', $data['value'], PDO::PARAM_STR);
    $stmt->bindValue(':id', $data['id'], PDO::PARAM_INT);
    $stmt->execute();
    echo json_encode(['success' => true, 'error' => '']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>