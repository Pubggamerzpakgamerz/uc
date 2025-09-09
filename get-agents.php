<?php
// get-agents.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
include_once __DIR__ . '/../config/db.php';
$response = ['success' => false, 'data' => [], 'message' => ''];
try {
    // Fetch id, agency_name, name, and category_id for agents
    $stmt = $pdo->query("SELECT id, agency_name, name, category_id FROM agents ORDER BY agency_name ASC");
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $response['success'] = true;
    $response['data'] = $agents;
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    error_log("Error fetching agents: " . $e->getMessage());
}
echo json_encode($response);
exit;
?>