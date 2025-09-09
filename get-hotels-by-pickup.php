<?php
// File: admin/get-hotels-by-pickup.php
error_log("get-hotels-by-pickup.php: Script started.");
require_once '../config/db.php';

header('Content-Type: application/json'); // JSON header

$hotelsData = []; // Hotels ko JSON array mein collect karenge

if (isset($_GET['location_id'])) { // Yahan change kiya gaya hai: GET se data len
    $pickup_location_id = filter_var($_GET['location_id'], FILTER_VALIDATE_INT);

    if ($pickup_location_id) {
        try {
            $stmtCity = $pdo->prepare("SELECT city_id FROM pickup_locations WHERE id = ?");
            $stmtCity->execute([$pickup_location_id]);
            $locationData = $stmtCity->fetch(PDO::FETCH_ASSOC);

            if ($locationData && !empty($locationData['city_id'])) {
                $city_id = $locationData['city_id'];
                $stmtHotels = $pdo->prepare("SELECT id, name FROM hotels WHERE status = 'active' AND city_id = ? ORDER BY name");
                $stmtHotels->execute([$city_id]);
                $hotelsData = $stmtHotels->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            error_log("Error fetching pickup hotels in get-hotels-by-pickup.php: " . $e->getMessage());
            // Error ki soorat mein empty array bhej den
        }
    }
}

echo json_encode($hotelsData); // Collected hotels data ko JSON mein encode karein
exit;
?>