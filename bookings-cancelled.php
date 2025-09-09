<?php
session_start();
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['agent_id'])) {
    header('Location: login.php');
    exit;
}

include_once __DIR__ . '/../config/settings.php';
include_once __DIR__ . '/../config/db.php';
include_once __DIR__ . '/../includes/helpers.php';


// Cancelled bookings laane ka query
$result = $conn->query("
    SELECT * FROM bookings 
    WHERE status = 'cancel'
    ORDER BY pickup_date DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Cancelled Bookings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fc; }
        .admin-main-content { padding: 20px; }
        .card { max-width: 1600px; margin: 0 auto; }
        th, td { padding: 10px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        #bookings-table thead th {
            background: linear-gradient(180deg, #4e73df, #224abe);
            color: #fff;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        #bookings-table tbody tr:hover td { background-color: #e6f3fa !important; }
        .status-badge { font-weight: 600; text-transform: capitalize; }
        .status-approve { color: #28a745; }
        .status-cancel { color: #dc3545; }
        .status-pending { color: #fd7e14; }
    </style>
</head>
<body>
<div class="admin-main-content">
    <h3 class="mb-4">Cancelled Bookings</h3>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-bordered" id="bookings-table">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Parent ID</th>
                        <th>Actions</th>
                        <th>Status</th>
                        <th>Guest Name</th>
                        <th>Pickup Date</th>
                        <th>Pickup Location</th>
                        <th>Dropoff Location</th>
                        <th>Car Type</th>
                        <th>Booked Fare</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($booking = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($booking['booking_id']) ?></td>
                            <td><?= htmlspecialchars($booking['parent_booking_id_text'] ?? '-') ?></td>
                            <td>
                                <!-- View -->
                                <a href="booking-view.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-info" title="View"><i class="fas fa-eye"></i></a>
                                <!-- Edit -->
                                <a href="booking-edit.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-warning" title="Edit"><i class="fas fa-edit"></i></a>
                            </td>
                            <td class="status-badge status-cancel"><?= htmlspecialchars($booking['status']) ?></td>
                            <td><?= htmlspecialchars($booking['guest_name']) ?></td>
                            <td><?= htmlspecialchars($booking['pickup_date']) ?></td>
                            <td><?= htmlspecialchars($booking['pickup_location']) ?></td>
                            <td><?= htmlspecialchars($booking['dropoff_location']) ?></td>
                            <td><?= htmlspecialchars($booking['car_type']) ?></td>
                            <td><?= htmlspecialchars($booking['booked_fare']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
