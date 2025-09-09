<?php
session_start();
header('Content-Type: application/json');

include_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['agent_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    if ($id > 0) {
        // Fetch single booking by ID
        $stmt = $pdo->prepare("
            SELECT 
                b.id,
                b.booking_id,
                b.parent_booking_id,
                p.booking_id AS parent_booking_id_text,
                b.status,
                b.guest_name,
                a.agency_name,
                b.status AS final_status,
                b.pickup_date,
                b.pickup_time,
                b.guest_contact_no,
                b.guest_whatsapp_no,
                b.pickup_location_text,
                b.drop_location_text,
                b.total_passengers,
                c.name AS car_type_name,
                b.trip_fare,
                b.cash_amount,
                b.extra_information,
                b.booked_by_agent_id,
                b.car_type_id
            FROM bookings b
            LEFT JOIN agents a ON b.booked_by_agent_id = a.id
            LEFT JOIN cars c ON b.car_type_id = c.id
            LEFT JOIN bookings p ON b.parent_booking_id = p.id
            WHERE b.id = :id
        ");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Live search
        $stmt = $pdo->prepare("
            SELECT 
                b.id,
                b.booking_id,
                b.guest_name,
                b.extra_information
            FROM bookings b
            WHERE b.booking_id LIKE :search OR b.guest_name LIKE :search OR b.extra_information LIKE :search
            ORDER BY b.id DESC
            LIMIT 10
        ");
        $stmt->bindValue(':search', '%' . $search . '%');
        $stmt->execute();
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    echo json_encode(['success' => true, 'bookings' => $bookings]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>