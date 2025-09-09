<?php
// get-flight-companies.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
include_once __DIR__ . '/../config/db.php';
$response = ['success' => false, 'data' => [], 'message' => ''];
try {
    // Fetch id, name, and code for active flight companies
    $stmt = $pdo->query("SELECT id, name, code FROM flight_companies WHERE status = 'active' ORDER BY name ASC");
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response['success'] = true;
    $response['data'] = $companies;
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log("Error fetching flight companies: " . $e->getMessage());
}
echo json_encode($response);
exit;
?>