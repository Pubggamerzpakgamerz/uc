<?php
// File: admin/get-hotels.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once __DIR__ . '/../config/db.php'; // Path to your database connection

$response = ['success' => false, 'data' => [], 'message' => ''];

$city_id = isset($_GET['city_id']) ? (int)$_GET['city_id'] : null;

if (!$city_id) {
    $response['message'] = 'City ID is required.';
    echo json_encode($response);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, name FROM hotels WHERE city_id = :city_id AND status = 'active' ORDER BY name ASC");
    $stmt->execute([':city_id' => $city_id]);
    $hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($hotels) {
        $response['success'] = true;
        $response['data'] = $hotels;
    } else {
        $response['message'] = 'No active hotels found for this city.';
    }

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log('Error in get-hotels.php: ' . $e->getMessage());
}

echo json_encode($response);
exit;
?>