<?php
// get-visa-types.php
// Ensure NO SPACE OR CHARACTERS BEFORE THIS PHP OPENING TAG
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Adjust this path if 'config' is not directly parent of current file's directory
include_once __DIR__ . '/../config/db.php'; 

$response = ['success' => false, 'data' => [], 'message' => ''];

try {
    // Corrected query: using 'name' column as per your DESCRIBE output
    $stmt = $pdo->prepare("SELECT id, name FROM visa_types ORDER BY name ASC");
    $stmt->execute();
    $visaTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Reformat data to match expected 'type_name' for consistency with JS (optional, but good practice)
    // Ya phir JS mein 'visa.name' use kar lein
    $formattedVisaTypes = [];
    foreach ($visaTypes as $visa) {
        $formattedVisaTypes[] = ['id' => $visa['id'], 'type_name' => $visa['name']];
    }

    $response['success'] = true;
    $response['data'] = $formattedVisaTypes; // Use formatted data

} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
    // In production, log errors instead of displaying:
    // error_log('Error fetching visa types: ' . $e->getMessage());
}

echo json_encode($response);
?>