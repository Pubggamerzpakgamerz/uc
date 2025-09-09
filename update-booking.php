<?php
// update-booking.php
session_start();
header('Content-Type: application/json');

include_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['agent_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$field = isset($_POST['field']) ? trim($_POST['field']) : '';
$value = isset($_POST['value']) ? $_POST['value'] : null;

error_log("Received POST: ID=$id, Field=$field, Value=" . print_r($value, true));

if ($id <= 0 || empty($field)) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

// Define allowed fields with their validation types
$allowedFields = [
    'status' => ['pending', 'Approve', 'Cancel'],
    'guest_name' => 'string',
    'pickup_date' => 'date',
    'pickup_time' => 'time',
    'guest_contact_no' => 'string',
    'guest_whatsapp_no' => 'string',
    'pickup_hotel_id' => 'int_nullable',
    'drop_hotel_id' => 'int_nullable',
    'total_passengers' => 'int',
    'car_type_id' => 'int',
    'cash_amount' => 'decimal',
    'trip_fare' => 'decimal',
    'driver_fare' => 'decimal',
    'extra_information' => 'string',
    'pickup_location_text' => 'string',
    'drop_location_text' => 'string',
    'pickup_location_id' => 'int_nullable',
    'drop_location_id' => 'int_nullable',
    'airline_company_id' => 'int_nullable',
    'flight_number' => 'string_nullable',
    'flight_details' => 'string_nullable',
    'arrival_departure_date' => 'date_nullable',
    'arrival_departure_time' => 'time_nullable'
];

if (!array_key_exists($field, $allowedFields)) {
    echo json_encode(['success' => false, 'error' => 'Invalid field']);
    exit;
}

// Convert empty string to null for nullable fields
if (in_array($allowedFields[$field], ['int_nullable', 'date_nullable', 'time_nullable', 'string_nullable']) && ($value === '' || $value === null)) {
    $value = null;
}

// Validate input based on field type
if ($allowedFields[$field] === 'int' || $allowedFields[$field] === 'int_nullable') {
    $value = $value === null ? null : (int)$value;
} elseif ($allowedFields[$field] === 'decimal') {
    $value = $value === null ? null : (float)$value;
} elseif ($allowedFields[$field] === 'date' || $allowedFields[$field] === 'date_nullable') {
    if ($value !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        echo json_encode(['success' => false, 'error' => 'Invalid date format']);
        exit;
    }
} elseif ($allowedFields[$field] === 'time' || $allowedFields[$field] === 'time_nullable') {
    if ($value !== null && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value)) {
        echo json_encode(['success' => false, 'error' => 'Invalid time format']);
        exit;
    }
} elseif (is_array($allowedFields[$field])) {
    if (!in_array($value, $allowedFields[$field])) {
        echo json_encode(['success' => false, 'error' => 'Invalid status value']);
        exit;
    }
} elseif ($allowedFields[$field] === 'string' && ($field === 'guest_contact_no' || $field === 'guest_whatsapp_no')) {
    if ($value !== '' && !preg_match('/^\d{10,15}$/', $value)) {
        echo json_encode(['success' => false, 'error' => 'Invalid phone number format']);
        exit;
    }
} elseif ($allowedFields[$field] === 'string' && $field === 'extra_information') {
    $value = substr($value, 0, 255); // Limit to 255 characters
}

// Check if cash_amount is being updated for a non-cash booking
if ($field === 'cash_amount') {
    $checkSql = "SELECT payment_type FROM bookings WHERE id = :id";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->bindValue(':id', $id, PDO::PARAM_INT);
    $checkStmt->execute();
    $paymentType = $checkStmt->fetchColumn();
    if ($paymentType !== 'cash') {
        echo json_encode(['success' => false, 'error' => 'Cannot update cash_amount for non-cash booking']);
        exit;
    }
}

// Validate hotel_id and location_id against respective tables
if ($field === 'pickup_hotel_id' || $field === 'drop_hotel_id') {
    if ($value !== null) {
        $checkSql = "SELECT id FROM hotels WHERE id = :value";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->bindValue(':value', $value, PDO::PARAM_INT);
        $checkStmt->execute();
        if ($checkStmt->rowCount() === 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid hotel ID']);
            exit;
        }
    }
}
if ($field === 'pickup_location_id' || $field === 'drop_location_id') {
    if ($value !== null) {
        $table = $field === 'pickup_location_id' ? 'pickup_locations' : 'drop_locations';
        $checkSql = "SELECT id FROM $table WHERE id = :value";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->bindValue(':value', $value, PDO::PARAM_INT);
        $checkStmt->execute();
        if ($checkStmt->rowCount() === 0) {
            echo json_encode(['success' => false, 'error' => "Invalid $field"]);
            exit;
        }
    }
}

// Prepare and execute update
try {
    $sql = "UPDATE bookings SET `$field` = :value WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':value', $value, $value === null ? PDO::PARAM_NULL : ($allowedFields[$field] === 'int' || $allowedFields[$field] === 'int_nullable' ? PDO::PARAM_INT : PDO::PARAM_STR));
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log("Database error in update-booking.php: ID=$id, Field=$field, Error=" . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>