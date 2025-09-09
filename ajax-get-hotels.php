<?php
require_once '../config/db.php';
$pickup_id = $_GET['pickup_id'] ?? 0;

$stmt = $pdo->prepare("SELECT h.id, h.name FROM hotels h
JOIN pickup_locations p ON h.city_id = p.city_id
WHERE p.id = ?");
$stmt->execute([$pickup_id]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
