<?php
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

if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid booking ID']);
    exit;
}

try {
    // Fetch existing booking
    $stmt = $pdo->prepare("
        SELECT 
            booking_id,
            parent_booking_id,
            status,
            guest_name,
            booked_by_agent_id,
            pickup_date,
            pickup_time,
            guest_contact_no,
            guest_whatsapp_no,
            pickup_location_text,
            drop_location_text,
            total_passengers,
            car_type_id,
            trip_fare,
            cash_amount,
            extra_information
        FROM bookings
        WHERE id = :id
    ");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found']);
        exit;
    }

    // Generate unique booking_id
    $maxStmt = $pdo->query("SELECT MAX(CAST(booking_id AS UNSIGNED)) FROM bookings");
    $maxBookingId = $maxStmt->fetchColumn() ?: 0;
    $newBookingId = sprintf("%05d", $maxBookingId + 1);

    // Insert new booking
    $insertStmt = $pdo->prepare("
        INSERT INTO bookings (
            booking_id,
            parent_booking_id,
            status,
            guest_name,
            booked_by_agent_id,
            pickup_date,
            pickup_time,
            guest_contact_no,
            guest_whatsapp_no,
            pickup_location_text,
            drop_location_text,
            total_passengers,
            car_type_id,
            trip_fare,
            cash_amount,
            extra_information
        ) VALUES (
            :booking_id,
            :parent_booking_id,
            :status,
            :guest_name,
            :booked_by_agent_id,
            :pickup_date,
            :pickup_time,
            :guest_contact_no,
            :guest_whatsapp_no,
            :pickup_location_text,
            :drop_location_text,
            :total_passengers,
            :car_type_id,
            :trip_fare,
            :cash_amount,
            :extra_information
        )
    ");
    $insertStmt->execute([
        ':booking_id' => $newBookingId,
        ':parent_booking_id' => $booking['parent_booking_id'],
        ':status' => $booking['status'],
        ':guest_name' => $booking['guest_name'],
        ':booked_by_agent_id' => $booking['booked_by_agent_id'],
        ':pickup_date' => $booking['pickup_date'],
        ':pickup_time' => $booking['pickup_time'],
        ':guest_contact_no' => $booking['guest_contact_no'],
        ':guest_whatsapp_no' => $booking['guest_whatsapp_no'],
        ':pickup_location_text' => $booking['pickup_location_text'],
        ':drop_location_text' => $booking['drop_location_text'],
        ':total_passengers' => $booking['total_passengers'],
        ':car_type_id' => $booking['car_type_id'],
        ':trip_fare' => $booking['trip_fare'],
        ':cash_amount' => $booking['cash_amount'],
        ':extra_information' => $booking['extra_information']
    ]);

    echo json_encode(['success' => true, 'error' => '']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>