<?php
// File: admin/get-dropoffs.php (UPDATED)
require_once '../config/db.php'; // Apni database connection file ka path theek kar lain

header('Content-Type: application/json');

$pickupId = $_GET['pickup_id'] ?? null;

$response = []; // Response data ke liye empty array

if ($pickupId && is_numeric($pickupId)) {
    try {
        // SQL query se linked aur active drop-off locations fetch karein
        // Ab dl.type_id aur dl.city_id bhi select karein
        $stmt = $pdo->prepare("
            SELECT
                dl.id,
                dl.name,
                dl.type_id,
                dl.city_id
            FROM drop_locations dl
            JOIN route_links rl ON dl.id = rl.drop_id
            WHERE rl.pickup_id = ? AND dl.status = 'active'
            ORDER BY dl.name
        ");
        $stmt->execute([$pickupId]);
        $dropoffs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($dropoffs) {
            $response = $dropoffs;
        }
    } catch (PDOException $e) {
        error_log("Error fetching linked drop-off locations in get-dropoffs.php (PDOException): " . $e->getMessage());
        echo json_encode(['error' => 'Error loading drop-offs: ' . $e->getMessage()]);
        exit;
    }
} else {
    // Agar pickupId invalid ho to empty array hi bhej den
}

echo json_encode($response);
exit;
?>