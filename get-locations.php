<?php
// get-locations.php
// Error reporting for debugging (temporary)
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json'); // Set header for JSON response

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
// Make sure this path is correct relative to get-locations.php
include_once __DIR__ . '/../config/db.php'; 

$response = ['success' => false, 'data' => [], 'message' => ''];

try {
    // Check if a pickup_id is provided in the request
    $pickup_id = isset($_GET['pickup_id']) ? (int)$_GET['pickup_id'] : null;

    if ($pickup_id) {
        // Fetch drop locations based on pickup_id
        // Assuming your drop_locations table has 'id', 'name', and 'pickup_id'
        $stmt = $pdo->prepare("SELECT id, name FROM drop_locations WHERE pickup_id = :pickup_id AND status = 'active' ORDER BY name ASC");
        $stmt->execute([':pickup_id' => $pickup_id]);
        $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $response['success'] = true;
        $response['data'] = $locations;

    } else {
        // Fetch all pickup locations (for initial dropdown population)
        // Assuming your pickup_locations table has 'id', 'name', and 'status'
        $stmt = $pdo->prepare("SELECT id, name FROM pickup_locations WHERE status = 'active' ORDER BY name ASC");
        $stmt->execute();
        $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $response['success'] = true;
        $response['data'] = $locations;
    }

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    // Log the error for debugging, do not display to user in production
    error_log('Error in get-locations.php: ' . $e->getMessage());
}

echo json_encode($response);
exit; // Ensure no extra output
?>