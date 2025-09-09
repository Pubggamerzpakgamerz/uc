<?php
// File: admin/get-fare.php
require_once '../config/db.php'; // Database connection
// require_once '../config/auth.php'; // Agar agent bhi access karein to ye line hata den ya adjust karen
// requireAdmin(); // Agar agent bhi access karte hain, toh is line ko comment ya remove kar den

header('Content-Type: application/json'); // JSON response type set karein

$response = ['fare' => 0.00]; // Default fare 0.00 rakhen

if ($_SERVER['REQUEST_METHOD'] === 'GET') { // Yahan GET use kiya gaya hai
    $pickup_id = $_GET['pickup_id'] ?? null;
    $drop_id = $_GET['drop_id'] ?? null;
    $car_id = $_GET['car_id'] ?? null;
    $agent_category_id = $_GET['agent_category_id'] ?? null; // Ensure this is coming from frontend

    if ($pickup_id && $drop_id && $car_id && $agent_category_id) {
        try {
            $stmt = $pdo->prepare("
                SELECT fare
                FROM routes_fares
                WHERE pickup_id = :pickup_id
                  AND drop_id = :drop_id
                  AND car_id = :car_id
                  AND agent_category_id = :agent_category_id
                  AND status = 'active'
                LIMIT 1
            ");
            $stmt->bindParam(':pickup_id', $pickup_id, PDO::PARAM_INT);
            $stmt->bindParam(':drop_id', $drop_id, PDO::PARAM_INT);
            $stmt->bindParam(':car_id', $car_id, PDO::PARAM_INT);
            $stmt->bindParam(':agent_category_id', $agent_category_id, PDO::PARAM_INT);
            $stmt->execute();
            $fareResult = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($fareResult) {
                $response['fare'] = (float)$fareResult['fare']; // Fare ko float mein convert kiya gaya hai
            }
        } catch (PDOException $e) {
            error_log("Database error fetching fare in get-fare.php: " . $e->getMessage());
            // $response['fare'] remains 0.00 in case of error
        }
    }
}

echo json_encode($response);
exit;
?>