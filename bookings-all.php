<?php
// bookings-all.php
session_start();
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['agent_id'])) {
    header('Location: login.php');
    exit;
}

include_once __DIR__ . '/../config/settings.php';
include_once __DIR__ . '/../config/db.php';
include_once __DIR__ . '/../includes/helpers.php';

// Pagination settings
$perPageOptions = [10, 25, 50, 100, 150, 175];
$perPage = isset($_GET['perPage']) && in_array($_GET['perPage'], $perPageOptions) ? (int)$_GET['perPage'] : 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $perPage;

// Count total bookings for pagination
$countSql = "SELECT COUNT(*) FROM bookings";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute();
$totalBookings = $countStmt->fetchColumn();
$totalPages = ceil($totalBookings / $perPage);

// Fetch airline codes from flight_companies
$airlinesStmt = $pdo->query("SELECT id, code FROM flight_companies WHERE status = 'active'");
$airlineMap = array_column($airlinesStmt->fetchAll(PDO::FETCH_ASSOC), 'code', 'id');

// Fetch bookings with all relevant fields
$sql = "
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
        b.pickup_hotel_id,
        b.drop_hotel_id,
        b.airline_company_id,
        b.flight_number,
        b.flight_details,
        b.arrival_departure_date,
        b.arrival_departure_time,
        b.total_passengers,
        c.name AS car_type_name,
        b.trip_fare,
        b.cash_amount,
        b.payment_type,
        b.extra_information,
        b.booked_by_agent_id,
        b.car_type_id,
        pl.name AS pickup_location_name,
        dl.name AS drop_location_name,
        pl.type_id AS pickup_type_id,
        dl.type_id AS drop_type_id,
        pl.city_id AS pickup_city_id,
        dl.city_id AS drop_city_id,
        h1.name AS pickup_hotel_name,
        h2.name AS drop_hotel_name
    FROM bookings b
    LEFT JOIN agents a ON b.booked_by_agent_id = a.id
    LEFT JOIN cars c ON b.car_type_id = c.id
    LEFT JOIN bookings p ON b.parent_booking_id = p.id
    LEFT JOIN pickup_locations pl ON b.pickup_location_id = pl.id
    LEFT JOIN drop_locations dl ON b.drop_location_id = dl.id
    LEFT JOIN hotels h1 ON b.pickup_hotel_id = h1.id
    LEFT JOIN hotels h2 ON b.drop_hotel_id = h2.id
    ORDER BY b.id DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch agents, cars, hotels, locations, and types for dropdowns
$agentsStmt = $pdo->query("SELECT id, agency_name FROM agents ORDER BY agency_name");
$agents = $agentsStmt->fetchAll(PDO::FETCH_ASSOC);
$carsStmt = $pdo->query("SELECT id, name FROM cars ORDER BY name");
$cars = $carsStmt->fetchAll(PDO::FETCH_ASSOC);
$hotelsStmt = $pdo->query("SELECT id, name, city_id FROM hotels ORDER BY name");
$hotels = $hotelsStmt->fetchAll(PDO::FETCH_ASSOC);
$pickupLocationsStmt = $pdo->query("SELECT id, name, city_id, type_id FROM pickup_locations WHERE status = 'active' ORDER BY name");
$pickupLocations = $pickupLocationsStmt->fetchAll(PDO::FETCH_ASSOC);
$dropLocationsStmt = $pdo->query("SELECT id, name, city_id, type_id FROM drop_locations WHERE status = 'active' ORDER BY name");
$dropLocations = $dropLocationsStmt->fetchAll(PDO::FETCH_ASSOC);
$typesStmt = $pdo->query("SELECT id, name FROM types ORDER BY name");
$types = $typesStmt->fetchAll(PDO::FETCH_ASSOC);
$typesMap = array_column($types, 'name', 'id');
$hotelsMap = array_column($hotels, 'name', 'id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UMRAHCAR - All Bookings</title>
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" as="style" onload="this.rel='stylesheet'">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" as="style" onload="this.rel='stylesheet'">
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" as="style" onload="this.rel='stylesheet'">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" as="style" onload="this.rel='stylesheet'">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" as="style" onload="this.rel='stylesheet'">
   <style>
body {
    font-family: 'Poppins', sans-serif;
    background-color: #f8f9fc;
}
.admin-sidebar {
    width: 260px;
    background: linear-gradient(180deg, #4e73df, #224abe);
    color: white;
    position: fixed;
    height: 100vh;
}
.admin-main-content {
    margin-left: 260px;
    padding: 20px;
}
.card {
    max-width: 1600px;
    margin: 0 auto;
}
table {
    width: 100%;
    table-layout: auto;
    overflow: visible !important;
}
th, td {
    padding: 10px;
    text-align: left;
    white-space: nowrap;
    overflow: visible !important;
    text-overflow: ellipsis;
    position: relative;
}
.status-badge {
    font-weight: 600;
    text-transform: capitalize;
}
.status-approve {
    color: #28a745 !important;
}
.status-cancel {
    color: #dc3545 !important;
}
.status-pending {
    color: #fd7e14 !important;
}
#bookings-table thead th {
    background: linear-gradient(180deg, #5a84e8, #224abe);
    color: #fff;
    font-weight: bold;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.25);
    padding: 10px;
    border: none;
    box-shadow: inset 0 1px 0 rgba(255,255,255,0.4),
                inset 0 -2px 4px rgba(0,0,0,0.2);
}
#bookings-table tbody tr:hover td {
    background-color: #e6f3fa !important;
}
.editable:hover {
    background-color: #f0f0f0;
    cursor: pointer;
}
.editable input, .editable select {
    width: 100%;
    box-sizing: border-box;
    font-size: 0.9rem;
    padding: 4px;
}
.editable input[type="date"], .editable input[type="number"], .editable input[type="time"] {
    padding: 4px;
}
.editable.editing {
    background-color: #e6f3fa;
}
.editable.disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.read-only {
    cursor: default;
}
.read-only:hover {
    background-color: transparent;
}
.flatpickr-calendar {
    background: #fff;
    border: 1px solid #e6e6e6;
    border-radius: 5px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    width: 320px !important;
    min-width: 300px;
    font-size: 0.9rem;
    z-index: 1050 !important;
    max-height: 400px;
    overflow-y: auto;
}
.flatpickr-day {
    border-radius: 4px;
    height: 36px !important;
    line-height: 36px !important;
    margin: 2px;
}
.flatpickr-day:hover {
    background: #e6e6e6;
}
.flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange {
    background: #4e73df;
    border-color: #4e73df;
    color: #fff;
}
.flatpickr-day.today {
    border-color: #4e73df;
}
.flatpickr-days {
    height: auto !important;
    overflow-y: auto;
    max-height: 300px;
}
.flatpickr-month, .flatpickr-weekdays {
    overflow: visible !important;
}
.flatpickr-innerContainer {
    padding: 10px;
}
.flatpickr-calendar::before,
.flatpickr-calendar::after {
    display: none !important;
}
.flatpickr-input[readonly] {
    background-color: #fff;
    border: 1px solid #ced4da;
    border-radius: 4px;
    padding: 6px 12px;
    font-size: 0.9rem;
}
.edit-input.date-picker {
    width: 100%;
    padding: 6px 12px;
    font-size: 0.9rem;
    border: 1px solid #ced4da;
    border-radius: 4px;
    background-color: #fff;
}
.edit-input.time-picker {
    width: 100px;
    padding: 4px;
    font-size: 0.9rem;
    border: 1px solid #ccc;
    border-radius: 4px;
}
.pagination .page-item.active .page-link {
    background-color: #4e73df;
    border-color: #4e73df;
    color: white;
}
.pagination .page-link {
    color: #224abe;
}
.pagination .page-link:hover {
    background-color: #e6f3fa;
}
.pagination {
    margin-top: 20px;
}
.search-bar {
    margin-bottom: 20px;
}
#booking-search {
    width: 30%;
    padding: 5px 10px;
    font-size: 13px;
    border-radius: 5px;
}
.select2-search__field {
    font-size: 0.9rem;
}
.select2-container--open .select2-dropdown {
    z-index: 4000 !important;
    position: absolute !important;
    min-width: 200px;
    max-width: 300px;
    max-height: 400px;
    overflow-y: auto;
    border: 1px solid #ced4da;
    background: #fff;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    margin: 0 !important;
    padding: 0 !important;
}
.select2-container {
    width: 100% !important;
    max-width: 300px;
}
.dropdown-menu {
    z-index: 4000 !important;
    position: absolute !important;
    min-width: 160px;
    background: #fff;
    border: 1px solid #ced4da;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}
.dropdown-menu.show {
    display: block !important;
}
.table-responsive {
    overflow-x: auto !important;
    position: relative !important;
}
.dropdown {
    position: relative;
}
.dropdown-item i {
    margin-right: 6px;
    color: #4e73df;
}
.flatpickr-calendar.open {
    display: inline-block !important;
}
@media (max-width: 1200px) {
    .admin-main-content {
        margin-left: 0;
    }
    .admin-sidebar {
        display: none;
    }
    table {
        font-size: 0.85rem;
    }
    .flatpickr-calendar {
        width: 280px !important;
        min-width: 280px;
    }
    .edit-input.time-picker {
        width: 120px;
    }
    .select2-container {
        width: 150px !important;
    }
}
@media (max-width: 768px) {
    .flatpickr-calendar {
        width: 260px !important;
        min-width: 260px;
        font-size: 0.8rem;
    }
    .edit-input.time-picker {
        width: 90px;
    }
    #booking-search {
        width: 100%;
    }
}
</style>
</head>
<body>
    <div id="wrapper">
        <?php require_once '../includes/sidebar.php'; ?>
        <div class="admin-main-content">
            <nav class="topbar bg-white shadow-sm p-3 mb-4">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= htmlspecialchars($settings['company_logo'] ?? 'assets/images/default-logo.png'); ?>" alt="Logo" style="height: 40px;">
                    <div class="fw-bold text-primary">📊 Dashboard</div>
                </div>
            </nav>
            <div class="container-fluid">
                <h2 class="h3 mb-4 text-gray-800">All Bookings</h2>
                <div class="search-bar">
                    <div class="input-group">
                        <input type="text" id="booking-search" class="form-control" placeholder="Search by booking ID, guest name, or extra info">
                    </div>
                </div>
                <div class="rows-per-page mb-3">
                    <form method="GET" action="">
                        <label for="perPage">Rows per page:</label>
                        <select id="perPage" name="perPage" onchange="this.form.submit()">
                            <?php foreach ($perPageOptions as $option): ?>
                                <option value="<?= $option ?>" <?= $perPage == $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <!-- Numeric Pagination (Top) -->
                <div class="pagination d-flex justify-content-left align-items-center mb-3">
                    <nav>
                        <ul class="pagination">
                            <?php
                            if ($page > 1) {
                                echo '<li class="page-item"><a class="page-link" href="?page='.($page-1).'&perPage='.$perPage.'">Previous</a></li>';
                            }
                            for ($i = 1; $i <= $totalPages; $i++) {
                                $active = ($i == $page) ? 'active' : '';
                                echo '<li class="page-item '.$active.'"><a class="page-link" href="?page='.$i.'&perPage='.$perPage.'">'.$i.'</a></li>';
                            }
                            if ($page < $totalPages) {
                                echo '<li class="page-item"><a class="page-link" href="?page='.($page+1).'&perPage='.$perPage.'">Next</a></li>';
                            }
                            ?>
                        </ul>
                    </nav>
                </div>
                <div class="card shadow mb-4">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="bookings-table">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Parent ID</th>
                                        <th>Actions</th>
                                        <th>Status</th>
                                        <th>Guest Name</th>
                                        <th>Agency Name</th>
                                        <th>Final Status</th>
                                        <th>Pickup Date</th>
                                        <th>Pickup Time</th>
                                        <th>Guest Contact No</th>
                                        <th>Whatsapp No</th>
                                        <th>Pickup Location</th>
                                        <th>Dropoff Location</th>
                                        <th>No Of Passengers</th>
                                        <th>Car Type</th>
                                        <th>Booked Fare</th>
                                        <th>Cash Received</th>
                                        <th>Agent Fare</th>
                                        <th>Driver Fare</th>
                                        <th>Extra Information</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <?php
                                        $pickupDate = $booking['pickup_date'] ? (new DateTime($booking['pickup_date']))->format('d-F-Y') : '-';
                                        $pickupDateInput = $booking['pickup_date'] ?: '';
                                        $pickupTime = $booking['pickup_time'] ? (new DateTime($booking['pickup_time']))->format('H:i') : '-';
                                        $pickupTimeInput = $booking['pickup_time'] ? (new DateTime($booking['pickup_time']))->format('H:i') : '';
                                        $tripFare = $booking['trip_fare'] ? (float)$booking['trip_fare'] : 0;
                                        $cashAmount = $booking['cash_amount'] ? (float)$booking['cash_amount'] : 0;
                                        $paymentType = $booking['payment_type'] ?? 'credit';
                                        $pickupHotelName = $booking['pickup_hotel_name'] ?? ($booking['pickup_hotel_id'] ? ($hotelsMap[$booking['pickup_hotel_id']] ?? '') : '');
                                        $dropHotelName = $booking['drop_hotel_name'] ?? ($booking['drop_hotel_id'] ? ($hotelsMap[$booking['drop_hotel_id']] ?? '') : '');
                                        $pickupCityId = $booking['pickup_city_id'] ?? '';
                                        $dropCityId = $booking['drop_city_id'] ?? '';
                                        $pickupLocationType = $booking['pickup_type_id'] ? ($typesMap[$booking['pickup_type_id']] ?? 'Unknown') : 'Unknown';
                                        $dropLocationType = $booking['drop_type_id'] ? ($typesMap[$booking['drop_type_id']] ?? 'Unknown') : 'Unknown';
                                        error_log("Booking ID: {$booking['booking_id']}, Pickup Hotel ID: {$booking['pickup_hotel_id']}, Drop Hotel ID: {$booking['drop_hotel_id']}, Pickup Type ID: {$booking['pickup_type_id']}, Drop Type ID: {$booking['drop_type_id']}, Pickup Hotel Name: {$pickupHotelName}, Drop Hotel Name: {$dropHotelName}, Pickup Location Type: {$pickupLocationType}, Drop Location Type: {$dropLocationType}, Pickup City ID: {$pickupCityId}, Drop City ID: {$dropCityId}, Payment Type: {$paymentType}, Cash Amount: {$cashAmount}");
                                        $isPickupFlight = $pickupLocationType === 'Airport';
                                        $isDropFlight = $dropLocationType === 'Airport';
                                        $isPickupTrain = $pickupLocationType === 'Train';
                                        $isDropTrain = $dropLocationType === 'Train';
                                        $isPickupHotel = $pickupLocationType === 'Hotel' || $pickupLocationType === 'City' || !empty($booking['pickup_hotel_id']);
                                        $isDropHotel = $dropLocationType === 'Hotel' || $dropLocationType === 'City' || !empty($booking['drop_hotel_id']);
                                        $isPickupEditable = !empty($booking['pickup_hotel_id']) || in_array($booking['pickup_type_id'], [3, 4]);
                                        $isDropEditable = !empty($booking['drop_hotel_id']) || in_array($booking['drop_type_id'], [3, 4]);
                                        $pickupDisplay = htmlspecialchars($booking['pickup_location_text'] ?? $booking['pickup_location_name'] ?? 'Unknown');
                                        $dropDisplay = htmlspecialchars($booking['drop_location_text'] ?? $booking['drop_location_name'] ?? 'Unknown');
                                        if ($isPickupHotel && $pickupHotelName) {
                                            $pickupDisplay .= ' (' . htmlspecialchars($pickupHotelName) . ')';
                                        } elseif ($isPickupHotel && !$pickupHotelName) {
                                            $pickupDisplay .= ' (No Hotel Specified)';
                                        } elseif ($isPickupFlight) {
                                            $flightDetails = array_filter([
                                                $booking['airline_company_id'] ? ($airlineMap[$booking['airline_company_id']] ?? '') : '',
                                                $booking['flight_number'] ?? '',
                                                $booking['arrival_departure_date'] ? (new DateTime($booking['arrival_departure_date']))->format('d-F-Y') : '',
                                                $booking['flight_details'] ?? '',
                                                $booking['arrival_departure_time'] ? (new DateTime($booking['arrival_departure_time']))->format('H:i') : ''
                                            ], function($value) { return $value !== ''; });
                                            if (!empty($flightDetails)) {
                                                $pickupDisplay .= ' (' . implode(', ', $flightDetails) . ')';
                                            }
                                        } elseif ($isPickupTrain) {
                                            $trainDetails = array_filter([
                                                $booking['arrival_departure_date'] ? (new DateTime($booking['arrival_departure_date']))->format('d-F-Y') : '',
                                                $booking['arrival_departure_time'] ? (new DateTime($booking['arrival_departure_time']))->format('H:i') : ''
                                            ], function($value) { return $value !== ''; });
                                            if (!empty($trainDetails)) {
                                                $pickupDisplay .= ' (' . implode(', ', $trainDetails) . ')';
                                            }
                                        }
                                        if ($isDropHotel && $dropHotelName) {
                                            $dropDisplay .= ' (' . htmlspecialchars($dropHotelName) . ')';
                                        } elseif ($isDropHotel && !$dropHotelName) {
                                            $dropDisplay .= ' (No Hotel Specified)';
                                        } elseif ($isDropFlight) {
                                            $flightDetails = array_filter([
                                                $booking['airline_company_id'] ? ($airlineMap[$booking['airline_company_id']] ?? '') : '',
                                                $booking['flight_number'] ? ($booking['flight_number']) : '',
                                                $booking['arrival_departure_date'] ? (new DateTime($booking['arrival_departure_date']))->format('d-F-Y') : '',
                                                $booking['flight_details'] ? ($booking['flight_details']) : '',
                                                $booking['arrival_departure_time'] ? (new DateTime($booking['arrival_departure_time']))->format('H:i') : ''
                                            ], function($value) { return $value !== ''; });
                                            if (!empty($flightDetails)) {
                                                $dropDisplay .= ' (' . implode(', ', $flightDetails) . ')';
                                            }
                                        } elseif ($isDropTrain) {
                                            $trainDetails = array_filter([
                                                $booking['arrival_departure_date'] ? (new DateTime($booking['arrival_departure_date']))->format('d-F-Y') : '',
                                                $booking['arrival_departure_time'] ? (new DateTime($booking['arrival_departure_time']))->format('H:i') : ''
                                            ], function($value) { return $value !== ''; });
                                            if (!empty($trainDetails)) {
                                                $dropDisplay .= ' (' . implode(', ', $trainDetails) . ')';
                                            }
                                        }
                                        ?>
                                        <tr data-booking-id="<?= htmlspecialchars($booking['id']) ?>" 
                                            data-pickup-hotel="<?= htmlspecialchars($isPickupHotel ? '1' : '0') ?>" 
                                            data-drop-hotel="<?= htmlspecialchars($isDropHotel ? '1' : '0') ?>" 
                                            data-pickup-flight="<?= htmlspecialchars($isPickupFlight ? '1' : '0') ?>" 
                                            data-drop-flight="<?= htmlspecialchars($isDropFlight ? '1' : '0') ?>" 
                                            data-pickup-train="<?= htmlspecialchars($isPickupTrain ? '1' : '0') ?>" 
                                            data-drop-train="<?= htmlspecialchars($isDropTrain ? '1' : '0') ?>" 
                                            data-pickup-city-id="<?= htmlspecialchars($pickupCityId ?? '') ?>" 
                                            data-drop-city-id="<?= htmlspecialchars($dropCityId ?? '') ?>" 
                                            data-pickup-type-id="<?= htmlspecialchars($booking['pickup_type_id'] ?? '') ?>" 
                                            data-drop-type-id="<?= htmlspecialchars($booking['drop_type_id'] ?? '') ?>" 
                                            data-payment-type="<?= htmlspecialchars($paymentType) ?>">
                                            <td class="read-only searchable"><?= htmlspecialchars($booking['booking_id']) ?></td>
                                            <td class="read-only"><?= htmlspecialchars($booking['parent_booking_id_text'] ?? '-') ?></td>
                                            <td>
                                                <div class="dropdown action-dropdown">
                                                    <button class="btn btn-sm btn-primary dropdown-toggle" type="button" id="actionsMenu<?= htmlspecialchars($booking['id']) ?>" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                        Actions
                                                    </button>
                                                    <div class="dropdown-menu" aria-labelledby="actionsMenu<?= htmlspecialchars($booking['id']) ?>">
                                                        <a class="dropdown-item view-booking" href="booking-view.php?id=<?= htmlspecialchars($booking['id']) ?>">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                        <a class="dropdown-item edit-booking" href="booking-edit.php?id=<?= htmlspecialchars($booking['id']) ?>">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </a>
                                                        <a class="dropdown-item cancel-booking" href="#" data-id="<?= htmlspecialchars($booking['id']) ?>">
                                                            <i class="fas fa-times"></i> Cancel
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="editable status-badge 
                                                <?= strtolower($booking['status']) === 'approve' ? 'status-approve' : 
                                                   (strtolower($booking['status']) === 'cancel' ? 'status-cancel' : 'status-pending') ?>" 
                                                data-field="status" data-value="<?= htmlspecialchars($booking['status'] ?? '') ?>">
                                                <?= htmlspecialchars($booking['status'] ?? '-') ?>
                                            </td>
                                            <td class="editable searchable" data-field="guest_name" data-value="<?= htmlspecialchars($booking['guest_name'] ?? '') ?>"><?= htmlspecialchars($booking['guest_name'] ?? '-') ?></td>
                                            <td class="read-only"><?= htmlspecialchars($booking['agency_name'] ?? '-') ?></td>
                                            <td class="read-only"><?= htmlspecialchars($booking['final_status']) ?></td>
                                            <td class="editable" data-field="pickup_date" data-value="<?= htmlspecialchars($pickupDateInput) ?>"><?= htmlspecialchars($pickupDate) ?></td>
                                            <td class="editable" data-field="pickup_time" data-value="<?= htmlspecialchars($pickupTimeInput) ?>"><?= htmlspecialchars($pickupTime) ?></td>
                                            <td class="editable" data-field="guest_contact_no" data-value="<?= htmlspecialchars($booking['guest_contact_no'] ?? '') ?>"><?= htmlspecialchars($booking['guest_contact_no'] ?? '-') ?></td>
                                            <td class="editable" data-field="guest_whatsapp_no" data-value="<?= htmlspecialchars($booking['guest_whatsapp_no'] ?? '') ?>"><?= htmlspecialchars($booking['guest_whatsapp_no'] ?? ($booking['guest_whatsapp_no'] === '' ? 'N/A' : '-')) ?></td>
                                            <td class="<?= $isPickupEditable ? 'editable location-editable' : 'read-only' ?>" 
                                                data-field="pickup_hotel_id" 
                                                data-value="<?= htmlspecialchars($booking['pickup_hotel_id'] ?? '') ?>" 
                                                data-hotel-name="<?= htmlspecialchars($pickupHotelName ?? '') ?>" 
                                                data-location-text="<?= htmlspecialchars($booking['pickup_location_text'] ?? $booking['pickup_location_name'] ?? 'Unknown') ?>">
                                                <?= $pickupDisplay ?>
                                            </td>
                                            <td class="<?= $isDropEditable ? 'editable location-editable' : 'read-only' ?>" 
                                                data-field="drop_hotel_id" 
                                                data-value="<?= htmlspecialchars($booking['drop_hotel_id'] ?? '') ?>" 
                                                data-hotel-name="<?= htmlspecialchars($dropHotelName ?? '') ?>" 
                                                data-location-text="<?= htmlspecialchars($booking['drop_location_text'] ?? $booking['drop_location_name'] ?? 'Unknown') ?>">
                                                <?= $dropDisplay ?>
                                            </td>
                                            <td class="editable" data-field="total_passengers" data-value="<?= htmlspecialchars($booking['total_passengers'] ?? '') ?>"><?= htmlspecialchars($booking['total_passengers'] ?? '-') ?></td>
                                            <td class="read-only"><?= htmlspecialchars($booking['car_type_name'] ?? '-') ?></td>
                                            <td class="read-only"><?= htmlspecialchars(number_format($tripFare, 2)) ?></td>
                                            <td class="editable <?= $paymentType !== 'cash' ? 'disabled' : '' ?>" data-field="cash_amount" data-value="<?= htmlspecialchars($cashAmount) ?>"><?= htmlspecialchars(number_format($cashAmount, 2)) ?></td>
                                            <td class="editable" data-field="trip_fare" data-agent-fare data-value="<?= htmlspecialchars($tripFare) ?>"><?= htmlspecialchars(number_format($tripFare, 2)) ?></td>
                                            <td class="editable" data-field="driver_fare" data-value="0">0.00</td>
                                            <td class="editable searchable" data-field="extra_information" data-value="<?= htmlspecialchars($booking['extra_information'] ?? '') ?>"><?= htmlspecialchars($booking['extra_information'] ?? '-') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- Numeric Pagination (Bottom) -->
                        <div class="pagination d-flex justify-content-left align-items-center mt-3">
                            <nav>
                                <ul class="pagination">
                                    <?php
                                    if ($page > 1) {
                                        echo '<li class="page-item"><a class="page-link" href="?page='.($page-1).'&perPage='.$perPage.'">Previous</a></li>';
                                    }
                                    for ($i = 1; $i <= $totalPages; $i++) {
                                        $active = ($i == $page) ? 'active' : '';
                                        echo '<li class="page-item '.$active.'"><a class="page-link" href="?page='.$i.'&perPage='.$perPage.'">'.$i.'</a></li>';
                                    }
                                    if ($page < $totalPages) {
                                        echo '<li class="page-item"><a class="page-link" href="?page='.($page+1).'&perPage='.$perPage.'">Next</a></li>';
                                    }
                                    ?>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.5.1.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js" defer></script>
  <script>
document.addEventListener('DOMContentLoaded', () => {
    const agents = <?php echo json_encode($agents); ?>;
    const cars = <?php echo json_encode($cars); ?>;
    const hotels = <?php echo json_encode($hotels); ?>;
    const pickupLocations = <?php echo json_encode($pickupLocations); ?>;
    const dropLocations = <?php echo json_encode($dropLocations); ?>;
    const types = <?php echo json_encode($typesMap); ?>;
    const airlineMap = <?php echo json_encode($airlineMap); ?>;
    console.log('Pagination: Page <?php echo $page; ?> of <?php echo $totalPages; ?>, Total bookings: <?php echo $totalBookings; ?>');
    console.log('Hotels data:', hotels);
    console.log('Pickup Locations:', pickupLocations);
    console.log('Drop Locations:', dropLocations);
    console.log('Types:', types);
    console.log('Airline Map:', airlineMap);

    const searchInput = document.getElementById('booking-search');
    const table = document.getElementById('bookings-table');
    searchInput.addEventListener('input', () => {
        const val = searchInput.value.toLowerCase();
        Array.from(table.querySelectorAll('tbody tr')).forEach(tr => {
            const searchableCells = tr.querySelectorAll('td.searchable');
            const matches = Array.from(searchableCells).some(cell => 
                cell.textContent.toLowerCase().includes(val)
            );
            tr.style.display = matches || val === '' ? '' : 'none';
        });
    });

    let isUpdating = false;
    let isEditing = false;

    $('td.editable').on('click', function(e) {
        const $cell = $(this);
        if ($cell.hasClass('editing') || $cell.hasClass('disabled') || isUpdating || isEditing) {
            console.log(`Click ignored: isEditing=${isEditing}, isUpdating=${isUpdating}, hasClassEditing=${$cell.hasClass('editing')}, hasClassDisabled=${$cell.hasClass('disabled')}`);
            return;
        }
        isEditing = true;

        const $row = $cell.closest('tr');
        const bookingId = $row.data('booking-id');
        const field = $cell.data('field');
        const value = $cell.data('value');
        const isPickupHotel = $row.data('pickup-hotel') === 1;
        const isDropHotel = $row.data('drop-hotel') === 1;
        const pickupCityId = $row.data('pickup-city-id') || '';
        const dropCityId = $row.data('drop-city-id') || '';
        const pickupTypeId = $row.data('pickup-type-id') || '';
        const dropTypeId = $row.data('drop-type-id') || '';
        const paymentType = $row.data('payment-type');

        console.log(`Clicked cell: Booking ID=${bookingId}, Field=${field}, Value=${value}, PickupHotel=${isPickupHotel}, DropHotel=${isDropHotel}, PickupCityID=${pickupCityId}, DropCityID=${dropCityId}, PickupTypeID=${pickupTypeId}, DropTypeID=${dropTypeId}, PaymentType=${paymentType}`);

        if (field === 'cash_amount') {
            console.log(`Editing cash_amount: Booking ID=${bookingId}, paymentType=${paymentType}`);
            if (paymentType !== 'cash') {
                console.log(`Skipping cash_amount edit: paymentType is ${paymentType}`);
                isEditing = false;
                return;
            }
        }

        $cell.addClass('editing');
        $('td.editable').not($cell).addClass('disabled').css('pointer-events', 'none');

        if (field === 'status') {
            const select = $('<select class="status-select edit-input">');
            ['pending', 'Approve', 'Cancel'].forEach(option => {
                const opt = $('<option>').val(option).text(option);
                if (option === value) opt.prop('selected', true);
                select.append(opt);
            });
            $cell.html(select);
            select.focus();
            select.on('blur change', function() {
                const newValue = $(this).val();
                $cell.removeClass('editing');
                updateField(bookingId, field, newValue, $cell, () => {
                    isEditing = false;
                });
            });
        } else if (field === 'pickup_date') {
            const input = $('<input type="text" class="edit-input date-picker">').val(value);
            $cell.html(input);
            flatpickr(input[0], {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd-F-Y',
                appendTo: document.body,
                wrap: false,
                static: true, // Prevent scroll-linked issues
                onReady: function(selectedDates, dateStr, instance) {
                    const calendar = instance.calendarContainer;
                    const cellRect = $cell[0].getBoundingClientRect();
                    const viewportHeight = window.innerHeight;
                    const calendarHeight = calendar.offsetHeight || 300;
                    const spaceBelow = viewportHeight - cellRect.bottom;

                    console.log(`Flatpickr opened: Booking ID=${bookingId}, SpaceBelow=${spaceBelow}, CalendarHeight=${calendarHeight}`);

                    if (spaceBelow >= calendarHeight) {
                        calendar.style.top = (cellRect.bottom + 2) + 'px';
                    } else {
                        calendar.style.top = (cellRect.top - calendarHeight - 2) + 'px';
                    }
                    calendar.style.left = cellRect.left + 'px';
                },
                onClose: function(selectedDates, dateStr) {
                    input.val(dateStr);
                    setTimeout(() => input.trigger('blur'), 0);
                }
            });
            input.focus();
            input.on('blur', function() {
                const newValue = $(this).val();
                $cell.removeClass('editing');
                updateField(bookingId, field, newValue, $cell, () => {
                    isEditing = false;
                });
            });
        } else if (field === 'pickup_time') {
            const input = $('<input type="time" class="edit-input time-picker" step="300">').val(value);
            $cell.html(input);
            input.focus();
            input.on('blur', function() {
                const newValue = $(this).val();
                $cell.removeClass('editing');
                updateField(bookingId, field, newValue, $cell, () => {
                    isEditing = false;
                });
            });
        } else if (field === 'total_passengers' || field === 'cash_amount' || field === 'trip_fare' || field === 'driver_fare') {
            const input = $('<input type="number" class="edit-input" min="0" step="0.01">').val(value);
            $cell.html(input);
            input.focus();
            input.on('blur', function() {
                const newValue = $(this).val();
                console.log(`Field updated: Booking ID=${bookingId}, Field=${field}, newValue=${newValue}`);
                $cell.removeClass('editing');
                updateField(bookingId, field, newValue, $cell, () => {
                    isEditing = false;
                });
            });
        } else if (field === 'guest_contact_no' || field === 'guest_whatsapp_no') {
            const input = $('<input type="text" class="edit-input" pattern="[0-9]{10,15}" maxlength="15">').val(value);
            $cell.html(input);
            input.focus();
            input.on('blur', function() {
                const newValue = $(this).val();
                $cell.removeClass('editing');
                updateField(bookingId, field, newValue, $cell, () => {
                    isEditing = false;
                });
            });
        } else if (field === 'guest_name' || field === 'extra_information') {
            const input = $('<input type="text" class="edit-input" maxlength="255">').val(value);
            $cell.html(input);
            input.focus();
            input.on('blur', function() {
                const newValue = $(this).val();
                $cell.removeClass('editing');
                updateField(bookingId, field, newValue, $cell, () => {
                    isEditing = false;
                });
            });
        } else if (field === 'pickup_hotel_id' || field === 'drop_hotel_id') {
            const isPickup = field === 'pickup_hotel_id';
            const cityId = isPickup ? pickupCityId : dropCityId;
            const typeId = isPickup ? pickupTypeId : dropTypeId;
            const isHotel = isPickup ? isPickupHotel : isDropHotel;

            console.log(`Opening hotel dropdown: isPickup=${isPickup}, cityId=${cityId}, typeId=${typeId}, isHotel=${isHotel}`);

            if (!isHotel) {
                console.log(`Skipping hotel dropdown for ${field}: typeId=${typeId}, isHotel=${isHotel}`);
                $cell.text('Not a hotel or city location').addClass('disabled');
                setTimeout(() => {
                    $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                    $cell.removeClass('editing disabled');
                    $('td.editable').removeClass('disabled').css('pointer-events', 'auto');
                    isEditing = false;
                }, 2000);
                return;
            }

            const filteredHotels = cityId ? hotels.filter(h => h.city_id == cityId) : hotels;
            console.log(`Hotel dropdown for ${field}: bookingId=${bookingId}, cityId=${cityId}, typeId=${typeId}, filteredHotels=`, filteredHotels);

            if (filteredHotels.length === 0) {
                console.log(`No hotels available for cityId=${cityId}`);
                $cell.text('No hotels available').addClass('disabled');
                setTimeout(() => {
                    $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                    $cell.removeClass('editing disabled');
                    $('td.editable').removeClass('disabled').css('pointer-events', 'auto');
                    isEditing = false;
                }, 2000);
                return;
            }

            const select = $('<select class="hotel-select edit-input" style="width: 100%;">');
            select.append($('<option>').val('').text('Select a hotel'));
            filteredHotels.forEach(hotel => {
                const opt = $('<option>').val(hotel.id).text(hotel.name).data('city-id', hotel.city_id);
                if (hotel.id == value) opt.prop('selected', true);
                select.append(opt);
            });

            $('.hotel-select').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    console.log(`Destroying existing Select2 for element:`, this);
                    $(this).select2('destroy').remove();
                }
            });

            $cell.html(select);
            try {
                select.select2({
                    width: '100%',
                    minimumResultsForSearch: 1,
                    placeholder: 'Search for a hotel',
                    allowClear: true,
                    dropdownParent: $('body'),
                    dropdownAutoWidth: true
                }).on('select2:open', function() {
                    console.log(`Select2 opened for Booking ID=${bookingId}, Field=${field}`);
                    const $dropdown = $('.select2-dropdown');
                    const cellRect = $cell[0].getBoundingClientRect();
                    const viewportHeight = window.innerHeight;
                    const dropdownHeight = $dropdown.outerHeight() || 78;
                    const spaceBelow = viewportHeight - cellRect.bottom;

                    console.log(`Select2 positioning: Booking ID=${bookingId}, Field=${field}, SpaceBelow=${spaceBelow}, DropdownHeight=${dropdownHeight}, CellRectLeft=${cellRect.left}`);

                    // Let Select2 handle positioning naturally
                    $dropdown.css({
                        width: Math.min(cellRect.width, 300) + 'px'
                    });
                }).on('select2:close', function() {
                    if (!$cell.hasClass('editing')) return;
                    $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                    $cell.removeClass('editing');
                    select.select2('destroy').remove();
                    $('td.editable').removeClass('disabled').css('pointer-events', 'auto');
                    isEditing = false;
                    console.log(`Select2 closed and destroyed for Booking ID=${bookingId}, Field=${field}`);
                });
            } catch (e) {
                console.error(`Select2 initialization failed for Booking ID=${bookingId}, Field=${field}:`, e);
                $cell.text('Error loading dropdown').addClass('disabled');
                setTimeout(() => {
                    $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                    $cell.removeClass('editing disabled');
                    $('td.editable').removeClass('disabled').css('pointer-events', 'auto');
                    isEditing = false;
                }, 2000);
                return;
            }

            select.on('change', function() {
                const newHotelId = $(this).val() || null;
                const newHotelName = newHotelId ? $(this).find('option:selected').text() : '';
                const newCityId = newHotelId ? $(this).find('option:selected').data('city-id') || cityId : cityId;
                const locationText = newCityId == 1 ? 'Makkah Hotel' : newCityId == 2 ? 'Madinah Hotel' : newCityId == 4 ? 'Jeddah Hotel' : newCityId == 5 ? 'Riyadh Hotel' : newCityId == 6 ? 'Yumbo' : newCityId == 7 ? 'Al Ula' : 'Unknown';
                const locationId = newCityId == 1 ? 6 : newCityId == 2 ? 2 : newCityId == 4 ? 8 : newCityId == 5 ? 83 : newCityId == 6 ? 84 : newCityId == 7 ? 85 : null;

                console.log(`Selected hotel: bookingId=${bookingId}, hotelId=${newHotelId}, hotelName=${newHotelName}, cityId=${newCityId}, locationText=${locationText}, locationId=${locationId}`);

                $cell.data('value', newHotelId).data('hotel-name', newHotelName).data('location-text', locationText);
                $row.data(isPickup ? 'pickup-city-id' : 'drop-city-id', newCityId);
                $row.data(isPickup ? 'pickup-type-id' : 'drop-type-id', newHotelId ? (parseInt(typeId) === 4 ? 4 : 3) : '');
                $cell.text(newHotelId ? `${locationText} (${newHotelName})` : locationText);
                $cell.removeClass('editing');
                select.select2('destroy').remove();

                updateField(bookingId, field, newHotelId, $cell, () => {
                    $.ajax({
                        url: 'update-booking.php',
                        type: 'POST',
                        data: { id: bookingId, field: isPickup ? 'pickup_location_text' : 'drop_location_text', value: locationText },
                        success: function(response) {
                            console.log(`Updated location text for Booking ID=${bookingId}:`, response);
                            if (!response.success) {
                                console.error(`Failed to update location text: ${response.error || 'Unknown error'}`);
                                alert(`Failed to update location text: ${response.error || 'Unknown error'}`);
                                $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error(`Error updating location text for Booking ID=${bookingId}:`, error, xhr.responseText);
                            alert(`Failed to update location text: ${error}`);
                            $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                        }
                    });

                    $.ajax({
                        url: 'update-booking.php',
                        type: 'POST',
                        data: { id: bookingId, field: isPickup ? 'pickup_location_id' : 'drop_location_id', value: locationId },
                        success: function(response) {
                            console.log(`Updated location ID for Booking ID=${bookingId}:`, response);
                            if (!response.success) {
                                console.error(`Failed to update location ID: ${response.error || 'Unknown error'}`);
                                alert(`Failed to update location ID: ${response.error || 'Unknown error'}`);
                                $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error(`Error updating location ID for Booking ID=${bookingId}:`, error, xhr.responseText);
                            alert(`Failed to update location ID: ${error}`);
                            $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                        }
                    });

                    if (!isPickup && typeId == 1) {
                        ['airline_company_id', 'flight_number', 'flight_details', 'arrival_departure_date', 'arrival_departure_time'].forEach(f => {
                            $.ajax({
                                url: 'update-booking.php',
                                type: 'POST',
                                data: { id: bookingId, field: f, value: null },
                                success: function(response) {
                                    console.log(`Cleared ${f} for Booking ID=${bookingId}:`, response);
                                    if (!response.success) {
                                        console.error(`Failed to clear ${f}: ${response.error || 'Unknown error'}`);
                                        alert(`Failed to clear ${f}: ${response.error || 'Unknown error'}`);
                                    }
                                },
                                error: function(xhr, status, error) {
                                    console.error(`Error clearing ${f} for Booking ID=${bookingId}:`, error, xhr.responseText);
                                    alert(`Failed to clear ${f}: ${error}`);
                                }
                            });
                        });
                    }
                    isEditing = false;
                });

                $('td.editable').removeClass('disabled').css('pointer-events', 'auto');
            });

            select.focus();
        }
    });

    function updateField(bookingId, field, value, $cell, callback) {
        if (isUpdating) return;
        isUpdating = true;
        console.log(`Sending update: Booking ID=${bookingId}, Field=${field}, Value=${value}`);
        $.ajax({
            url: 'update-booking.php',
            type: 'POST',
            data: { id: bookingId, field: field, value: value },
            success: function(response) {
                console.log(`Update response for Booking ID=${bookingId}, Field=${field}:`, response);
                if (response.success) {
                    $cell.data('value', value);
                    if (field === 'status') {
                        $cell.text(value || '-');
                    } else if (field === 'pickup_hotel_id' || field === 'drop_hotel_id') {
                        const hotelName = hotels.find(h => h.id == value)?.name || '';
                        const isPickup = field === 'pickup_hotel_id';
                        const cityId = isPickup ? $cell.closest('tr').data('pickup-city-id') : $cell.closest('tr').data('drop-city-id');
                        const locationText = cityId == 1 ? 'Makkah Hotel' : cityId == 2 ? 'Madinah Hotel' : cityId == 4 ? 'Jeddah Hotel' : cityId == 5 ? 'Riyadh Hotel' : cityId == 6 ? 'Yumbo' : cityId == 7 ? 'Al Ula' : 'Unknown';
                        $cell.data('hotel-name', hotelName).data('location-text', locationText);
                        $cell.text(value ? `${locationText} (${hotelName})` : locationText);
                        $cell.closest('tr').data(isPickup ? 'pickup-type-id' : 'drop-type-id', value ? ($cell.closest('tr').data(isPickup ? 'pickup-type-id' : 'drop-type-id') === '4' ? 4 : 3) : '');
                    } else if (field === 'pickup_date') {
                        $cell.text(value ? new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'long', year: 'numeric' }) : '-');
                    } else if (field === 'pickup_time') {
                        $cell.text(value || '-');
                    } else {
                        $cell.text(value || '-');
                    }
                    console.log(`Field updated: Booking ID=${bookingId}, Field=${field}, newValue=${value}`);
                    if (callback) callback();
                } else {
                    console.error(`Failed to update field: ${response.error || 'Unknown error'}`);
                    alert(`Failed to update ${field.replace('_', ' ')}: ${response.error || 'Unknown error'}`);
                    $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                }
                $('td.editable').removeClass('disabled').css('pointer-events', 'auto');
                isUpdating = false;
            },
            error: function(xhr, status, error) {
                console.error(`Update error for Booking ID=${bookingId}, Field=${field}:`, error, xhr.responseText);
                alert(`Failed to update ${field.replace('_', ' ')}: ${xhr.status} ${error}. Please try again.`);
                $cell.text($cell.data('location-text') + ($cell.data('hotel-name') ? ` (${$cell.data('hotel-name')})` : ''));
                $('td.editable').removeClass('disabled').css('pointer-events', 'auto');
                isUpdating = false;
            }
        });
    }

    $(document).on('click', '.view-booking', function(e) {
        e.preventDefault();
        window.location.href = $(this).attr('href');
    });

    $(document).on('click', '.edit-booking', function(e) {
        e.preventDefault();
        window.location.href = $(this).attr('href');
    });

    $(document).on('click', '.cancel-booking', function(e) {
        e.preventDefault();
        const bookingId = $(this).data('id');
        if (confirm('Are you sure you want to cancel this booking?')) {
            $.ajax({
                url: 'booking-cancel.php',
                type: 'POST',
                data: { id: bookingId },
                success: function() {
                    alert('Booking cancelled successfully.');
                    location.reload();
                },
                error: function() {
                    alert('Error cancelling booking.');
                }
            });
        }
    });

    $('.action-dropdown').on('show.bs.dropdown', function(e) {
        const $dropdown = $(this);
        const $menu = $dropdown.find('.dropdown-menu');
        const $toggle = $dropdown.find('.dropdown-toggle');
        const dropdownHeight = $menu.outerHeight() || 150;
        const toggleRect = $toggle[0].getBoundingClientRect();
        const viewportHeight = window.innerHeight;
        const spaceBelow = viewportHeight - toggleRect.bottom;

        $menu.appendTo('body');

        console.log(`Actions dropdown opened for Booking ID=${$dropdown.closest('tr').data('booking-id')}, SpaceBelow=${spaceBelow}, DropdownHeight=${dropdownHeight}`);

        $menu.css({
            position: 'absolute',
            zIndex: 4000,
            left: toggleRect.left + 'px'
        });

        if (spaceBelow >= dropdownHeight) {
            $menu.css({
                top: (toggleRect.bottom + 2) + 'px',
                bottom: 'auto'
            });
        } else {
            $menu.css({
                top: (toggleRect.top - dropdownHeight - 2) + 'px',
                bottom: 'auto'
            });
        }

        console.log(`Actions dropdown final position: Top=${$menu.css('top')}, Left=${$menu.css('left')}, Visibility=${$menu.is(':visible') ? 'Visible' : 'Hidden'}`);
    }).on('hide.bs.dropdown', function(e) {
        const $dropdown = $(this);
        const $menu = $dropdown.find('.dropdown-menu');
        $menu.appendTo($dropdown);
    });
});
</script>
</body>
</html>