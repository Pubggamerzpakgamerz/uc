<?php
// File: admin/get-cars.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once __DIR__ . '/../config/db.php'; // Path to your database connection

$response = ['success' => false, 'data' => [], 'message' => ''];

try {
    // Sirf ID, Name, aur Seats fetch karein active cars ke
    $stmt = $pdo->prepare("SELECT id, name, seats FROM cars WHERE status = 'active' ORDER BY name ASC");
    $stmt->execute();
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($cars) {
        $response['success'] = true;
        $response['data'] = $cars;
    } else {
        $response['message'] = 'No active cars found.';
    }

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log('Error in get-cars.php: ' . $e->getMessage());
}

echo json_encode($response);
exit;
?>