<?php
// File: admin/get-pickup-type.php
require_once '../config/db.php';

header('Content-Type: application/json'); // hum JavaScript ko JSON format mein jawab bhej rahe hain

// Yahan change kiya gaya hai: GET se data len
$pickupId = $_GET['location_id'] ?? null;

$type = ''; // Default type khali rakhen

if ($pickupId && is_numeric($pickupId)) {
    $stmt = $pdo->prepare("SELECT type_id FROM pickup_locations WHERE id = ?");
    $stmt->execute([$pickupId]);
    $location = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($location) {
        $stmtType = $pdo->prepare("SELECT name FROM types WHERE id = ?");
        $stmtType->execute([$location['type_id']]);
        $typeData = $stmtType->fetch(PDO::FETCH_ASSOC);

        if ($typeData) {
            $type = $typeData['name'];
        }
    }
}

echo json_encode(['type' => $type]); // Type ko JSON format mein wapas bhej den
?>