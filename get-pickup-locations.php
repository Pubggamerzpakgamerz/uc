<?php
// File: admin/get-pickup-locations.php (UPDATED)
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once __DIR__ . '/../config/db.php'; // Path to your database connection

$response = ['success' => false, 'data' => [], 'message' => ''];

try {
    // Ab ID, Name, type_id, aur city_id bhi fetch karein
    $stmt = $pdo->prepare("SELECT id, name, type_id, city_id FROM pickup_locations WHERE status = 'active' ORDER BY name ASC");
    $stmt->execute();
    $pickupLocations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($pickupLocations) {
        $response['success'] = true;
        $response['data'] = $pickupLocations;
    } else {
        $response['message'] = 'No active pickup locations found.';
    }

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log('Error in get-pickup-locations.php: ' . $e->getMessage());
}

echo json_encode($response);
exit;
?>