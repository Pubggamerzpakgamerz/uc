<?php
// File: admin/check-route-fare.php
error_reporting(E_ALL);
ini_set('display_errors', 1);


header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once __DIR__ . '/../config/db.php'; // Path to your database connection

$response = ['success' => false, 'message' => ''];
error_log("check-route-fare.php raw input: " . file_get_contents('php://input'));
error_log("check-route-fare.php POST: " . json_encode($_POST));

// Input data retrieve karein
$pickupLocationId = isset($_POST['pickup_location_id']) ? (int)$_POST['pickup_location_id'] : null;
$dropoffLocationId = isset($_POST['dropoff_location_id']) ? (int)$_POST['dropoff_location_id'] : null;
$carTypeId = isset($_POST['car_type_id']) ? (int)$_POST['car_type_id'] : null;
$agentCategoryId = isset($_POST['agent_category_id']) ? (int)$_POST['agent_category_id'] : null; // Assuming agent category is also part of route
$totalPassengers = isset($_POST['total_passengers']) ? (int)$_POST['total_passengers'] : null;

// Basic validation
if (!$pickupLocationId || !$dropoffLocationId || !$carTypeId || !$agentCategoryId || $totalPassengers === null) {
    $response['message'] = 'Required parameters are missing.';
    echo json_encode($response);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Car Seats Validation
    $stmt = $pdo->prepare("SELECT seats FROM cars WHERE id = :car_id");
    $stmt->execute([':car_id' => $carTypeId]);
    $car = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$car) {
        $response['message'] = 'Selected car type not found.';
        echo json_encode($response);
        exit;
    }

    if ($totalPassengers > $car['seats']) {
        $response['message'] = 'Total passengers (' . $totalPassengers . ') exceed selected car capacity (' . $car['seats'] . ').';
        echo json_encode($response);
        exit;
    }

    // 2. Route & Fare Validation
    // Assuming 'routes_fares' table has columns: pickup_id, drop_id, car_id, agent_category_id, fare
    $stmt = $pdo->prepare("
        SELECT fare
        FROM routes_fares
        WHERE pickup_id = :pickup_id
          AND drop_id = :dropoff_id
          AND car_id = :car_id
          AND agent_category_id = :agent_category_id
        LIMIT 1
    ");
    $stmt->execute([
        ':pickup_id' => $pickupLocationId,
        ':dropoff_id' => $dropoffLocationId,
        ':car_id' => $carTypeId,
        ':agent_category_id' => $agentCategoryId
    ]);
    $routeFare = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$routeFare) {
        $response['message'] = 'No route or fare found for the selected combination of locations, car type, and agent category.';
        echo json_encode($response);
        exit;
    }

    $pdo->commit();

    // Agar sab theek hai
    $response['success'] = true;
    $response['message'] = 'Validation successful.';
    $response['fare'] = $routeFare['fare']; // Fare bhi return kar sakte hain agar display karna ho

} catch (PDOException $e) {
    $pdo->rollBack();
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log('Error in check-route-fare.php: ' . $e->getMessage());
}

echo json_encode($response);
exit;
?>