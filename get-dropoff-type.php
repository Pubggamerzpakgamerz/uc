<?php
// File: admin/get-dropoff-type.php
require_once '../config/db.php';
header('Content-Type: application/json');

// Yahan change kiya gaya hai: GET se data len
$dropId = $_GET['location_id'] ?? null;
$type = '';

if ($dropId && is_numeric($dropId)) {
    $stmt = $pdo->prepare("SELECT type_id FROM drop_locations WHERE id = ?");
    $stmt->execute([$dropId]);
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
echo json_encode(['type' => $type]);
?>