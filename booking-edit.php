<?php
// booking-edit.php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once __DIR__ . '/../config/settings.php';
include_once __DIR__ . '/../config/db.php';
include_once __DIR__ . '/../includes/helpers.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['agent_id'])) {
    header('Location: login.php');
    exit;
}

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Constants for location types
define('HOTEL_TYPE_ID', 3);
define('AIRPORT_TYPE_ID', 1);
define('TRAIN_TYPE_ID', 2);

// Cache flight companies
$flightCompanies = [];
$stmt = $pdo->query("SELECT id, name FROM flight_companies WHERE status = 'active'");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $flightCompanies[$row['id']] = $row['name'];
}

// Fetch booking details
$booking_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$booking = null;
$child_bookings = [];
if ($booking_id) {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND booking_type = 'parent'");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        error_log("Booking ID $booking_id not found or not a parent booking.");
        $_SESSION['error_message'] = "Booking not found.";
        header("Location: bookings-all.php");
        exit;
    }

    // Fetch child bookings
    $stmt_child = $pdo->prepare("SELECT * FROM bookings WHERE parent_booking_id = ? AND booking_type = 'child'");
    $stmt_child->execute([$booking_id]);
    $child_bookings = $stmt_child->fetchAll(PDO::FETCH_ASSOC);
} else {
    error_log("Invalid or missing booking ID.");
    $_SESSION['error_message'] = "Invalid booking ID.";
    header("Location: bookings-all.php");
    exit;
}

// Fetch names for dropdowns
$visa_type_name = '';
if ($booking['visa_type_id']) {
    $stmt = $pdo->prepare("SELECT name FROM visa_types WHERE id = ?");
    $stmt->execute([$booking['visa_type_id']]);
    $visa_type_name = $stmt->fetchColumn() ?: '';
}

$pickup_location_name = '';
if ($booking['pickup_location_id']) {
    $stmt = $pdo->prepare("SELECT name FROM pickup_locations WHERE id = ?");
    $stmt->execute([$booking['pickup_location_id']]);
    $pickup_location_name = $stmt->fetchColumn() ?: '';
}

$drop_location_name = '';
if ($booking['drop_location_id']) {
    $stmt = $pdo->prepare("SELECT name FROM drop_locations WHERE id = ?");
    $stmt->execute([$booking['drop_location_id']]);
    $drop_location_name = $stmt->fetchColumn() ?: '';
}

$car_type_name = '';
if ($booking['car_type_id']) {
    $stmt = $pdo->prepare("SELECT name FROM cars WHERE id = ?");
    $stmt->execute([$booking['car_type_id']]);
    $car_type_name = $stmt->fetchColumn() ?: '';
}

$agent_name = '';
if ($booking['booked_by_agent_id']) {
    $stmt = $pdo->prepare("SELECT name FROM agents WHERE id = ?");
    $stmt->execute([$booking['booked_by_agent_id']]);
    $agent_name = $stmt->fetchColumn() ?: '';
}

$airlineName = $flightCompanies[$booking['airline_company_id']] ?? '';

$pickup_hotel_name = '';
if ($booking['pickup_hotel_id']) {
    $stmt = $pdo->prepare("SELECT name FROM hotels WHERE id = ?");
    $stmt->execute([$booking['pickup_hotel_id']]);
    $pickup_hotel_name = $stmt->fetchColumn() ?: '';
}

$drop_hotel_name = '';
if ($booking['drop_hotel_id']) {
    $stmt = $pdo->prepare("SELECT name FROM hotels WHERE id = ?");
    $stmt->execute([$booking['drop_hotel_id']]);
    $drop_hotel_name = $stmt->fetchColumn() ?: '';
}

// Fetch names for child bookings
foreach ($child_bookings as &$child) {
    $child['pickup_location_name'] = '';
    if ($child['pickup_location_id']) {
        $stmt = $pdo->prepare("SELECT name FROM pickup_locations WHERE id = ?");
        $stmt->execute([$child['pickup_location_id']]);
        $child['pickup_location_name'] = $stmt->fetchColumn() ?: '';
    }

    $child['drop_location_name'] = '';
    if ($child['drop_location_id']) {
        $stmt = $pdo->prepare("SELECT name FROM drop_locations WHERE id = ?");
        $stmt->execute([$child['drop_location_id']]);
        $child['drop_location_name'] = $stmt->fetchColumn() ?: '';
    }

    $child['car_type_name'] = '';
    if ($child['car_type_id']) {
        $stmt = $pdo->prepare("SELECT name FROM cars WHERE id = ?");
        $stmt->execute([$child['car_type_id']]);
        $child['car_type_name'] = $stmt->fetchColumn() ?: '';
    }

    $child['airlineName'] = $flightCompanies[$child['airline_company_id']] ?? '';

    $child['pickup_hotel_name'] = '';
    if ($child['pickup_hotel_id']) {
        $stmt = $pdo->prepare("SELECT name FROM hotels WHERE id = ?");
        $stmt->execute([$child['pickup_hotel_id']]);
        $child['pickup_hotel_name'] = $stmt->fetchColumn() ?: '';
    }

    $child['drop_hotel_name'] = '';
    if ($child['drop_hotel_id']) {
        $stmt = $pdo->prepare("SELECT name FROM hotels WHERE id = ?");
        $stmt->execute([$child['drop_hotel_id']]);
        $child['drop_hotel_name'] = $stmt->fetchColumn() ?: '';
    }
}
unset($child);

// User role-specific information
$userLogo = 'assets/images/user-default.png';
$userName = 'Guest';
if (isset($_SESSION['admin_id'])) {
    $stmt = $pdo->prepare("SELECT name, logo FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $user = $stmt->fetch();
    if ($user) {
        $userName = htmlspecialchars($user['name']);
        if (!empty($user['logo'])) {
            $userLogo = '../' . $user['logo'];
        }
    }
} elseif (isset($_SESSION['agent_id'])) {
    $stmt = $pdo->prepare("SELECT name, logo FROM agents WHERE id = ?");
    $stmt->execute([$_SESSION['agent_id']]);
    $user = $stmt->fetch();
    if ($user) {
        $userName = htmlspecialchars($user['name']);
        if (!empty($user['logo'])) {
            $userLogo = '../' . $user['logo'];
        }
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error_message'] = "Invalid CSRF token.";
        header("Location: booking-edit.php?id=$booking_id");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Update main booking data
        $guest_name = htmlspecialchars(trim($_POST['guest_name'] ?? ''));
        $guest_contact_no = htmlspecialchars(trim($_POST['guest_contact_no'] ?? ''));
        $guest_whatsapp_no = htmlspecialchars(trim($_POST['guest_whatsapp_no'] ?? ''));
        $pickup_date = $_POST['pickup_date'] ?? null;
        $pickup_time = $_POST['pickup_time'] ?? null;
        $pickup_location_id = filter_var($_POST['pickup_location'] ?? '', FILTER_VALIDATE_INT) ?: null;
        $drop_location_id = filter_var($_POST['dropoff_location'] ?? '', FILTER_VALIDATE_INT) ?: null;
        $booked_by_agent_id = filter_var($_POST['bookedBy'] ?? '', FILTER_VALIDATE_INT) ?: null;
        $payment_type = htmlspecialchars($_POST['payment_type'] ?? 'cash');
        $cash_amount = is_numeric($_POST['cash_amount'] ?? '') ? max(0, (float)$_POST['cash_amount']) : 0.00;
        $visa_type_id = filter_var($_POST['visaType'] ?? '', FILTER_VALIDATE_INT) ?: null;
        $pickup_hotel_id = filter_var($_POST['pickup_hotel_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
        $drop_hotel_id = filter_var($_POST['dropoff_hotel_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
        $no_of_adults = max(0, filter_var($_POST['noOfAdults'] ?? 0, FILTER_VALIDATE_INT));
        $no_of_childs = max(0, filter_var($_POST['noOfChilds'] ?? 0, FILTER_VALIDATE_INT));
        $no_of_infants = max(0, filter_var($_POST['noOfInfants'] ?? 0, FILTER_VALIDATE_INT));
        $total_passengers = max(0, filter_var($_POST['total_passengers'] ?? 0, FILTER_VALIDATE_INT));
        $airline_company_id = filter_var($_POST['airlineName'] ?? '', FILTER_VALIDATE_INT) ?: null;
        $flight_number = htmlspecialchars(trim($_POST['flight_number'] ?? ''));
        $flight_details = htmlspecialchars(trim($_POST['flight_details'] ?? ''));
        $arrival_departure_date = !empty($_POST['arrival_departure_date']) ? $_POST['arrival_departure_date'] : null;
        $arrival_departure_time = !empty($_POST['arrival_departure_time']) ? $_POST['arrival_departure_time'] : null;
        $extra_information = htmlspecialchars(trim($_POST['extra_information'] ?? ''));
        $grand_total = is_numeric($_POST['grand_total'] ?? '') ? max(0, (float)$_POST['grand_total']) : 0.00;
        $car_type_id = filter_var($_POST['vehicle'][0] ?? '', FILTER_VALIDATE_INT) ?: null;
        $trip_fare = is_numeric($_POST['vehicle_fare'][0] ?? '') ? max(0, (float)$_POST['vehicle_fare'][0]) : 0.00;

        // Fetch location names for text fields
        $pickup_location_text = '';
        if ($pickup_location_id) {
            $stmt = $pdo->prepare("SELECT name FROM pickup_locations WHERE id = ?");
            $stmt->execute([$pickup_location_id]);
            $pickup_location_text = $stmt->fetchColumn() ?: '';
        }

        $drop_location_text = '';
        if ($drop_location_id) {
            $stmt = $pdo->prepare("SELECT name FROM drop_locations WHERE id = ?");
            $stmt->execute([$drop_location_id]);
            $drop_location_text = $stmt->fetchColumn() ?: '';
        }

        // Date/Time format conversion
        if ($pickup_date) {
            $pickup_date = date('Y-m-d', strtotime($pickup_date));
        }
        if ($arrival_departure_date) {
            $arrival_departure_date = date('Y-m-d', strtotime($arrival_departure_date));
        }

        // Validation
        if (empty($guest_name) || empty($guest_contact_no) || empty($pickup_date) || empty($pickup_time) || empty($pickup_location_id) || empty($drop_location_id) || empty($car_type_id) || empty($booked_by_agent_id) || $no_of_adults < 1) {
            throw new Exception("Please fill all required booking fields.");
        }

        // Update main booking
        $stmt = $pdo->prepare("
            UPDATE bookings SET
                guest_name = :guest_name,
                guest_contact_no = :guest_contact_no,
                guest_whatsapp_no = :guest_whatsapp_no,
                pickup_date = :pickup_date,
                pickup_time = :pickup_time,
                pickup_location_text = :pickup_location_text,
                pickup_location_id = :pickup_location_id,
                drop_location_text = :drop_location_text,
                drop_location_id = :drop_location_id,
                booked_by_agent_id = :booked_by_agent_id,
                payment_type = :payment_type,
                cash_amount = :cash_amount,
                visa_type_id = :visa_type_id,
                pickup_hotel_id = :pickup_hotel_id,
                drop_hotel_id = :drop_hotel_id,
                car_type_id = :car_type_id,
                no_of_adults = :no_of_adults,
                no_of_childs = :no_of_childs,
                no_of_infants = :no_of_infants,
                total_passengers = :total_passengers,
                airline_company_id = :airline_company_id,
                flight_number = :flight_number,
                flight_details = :flight_details,
                arrival_departure_date = :arrival_departure_date,
                arrival_departure_time = :arrival_departure_time,
                extra_information = :extra_information,
                trip_fare = :trip_fare,
                grand_total = :grand_total
            WHERE id = :booking_id
        ");

        $stmt->execute([
            ':guest_name' => $guest_name,
            ':guest_contact_no' => $guest_contact_no,
            ':guest_whatsapp_no' => $guest_whatsapp_no,
            ':pickup_date' => $pickup_date,
            ':pickup_time' => $pickup_time,
            ':pickup_location_text' => $pickup_location_text,
            ':pickup_location_id' => $pickup_location_id,
            ':drop_location_text' => $drop_location_text,
            ':drop_location_id' => $drop_location_id,
            ':booked_by_agent_id' => $booked_by_agent_id,
            ':payment_type' => $payment_type,
            ':cash_amount' => $cash_amount,
            ':visa_type_id' => $visa_type_id,
            ':pickup_hotel_id' => $pickup_hotel_id,
            ':drop_hotel_id' => $drop_hotel_id,
            ':car_type_id' => $car_type_id,
            ':no_of_adults' => $no_of_adults,
            ':no_of_childs' => $no_of_childs,
            ':no_of_infants' => $no_of_infants,
            ':total_passengers' => $total_passengers,
            ':airline_company_id' => $airline_company_id,
            ':flight_number' => $flight_number,
            ':flight_details' => $flight_details,
            ':arrival_departure_date' => $arrival_departure_date,
            ':arrival_departure_time' => $arrival_departure_time,
            ':extra_information' => $extra_information,
            ':trip_fare' => $trip_fare,
            ':grand_total' => $grand_total,
            ':booking_id' => $booking_id
        ]);

        // Delete existing child bookings
        $pdo->prepare("DELETE FROM bookings WHERE parent_booking_id = ?")->execute([$booking_id]);

        // Insert child bookings
        $child_counter = 1;
        if (!empty($_POST['pickup_location_second'])) {
            foreach ($_POST['pickup_location_second'] as $index => $pickup_location_second) {
                $child_booking_id = sprintf('%05d', (int)$booking['booking_id'] + $child_counter);
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE booking_id = ?");
                $stmt_check->execute([$child_booking_id]);
                while ($stmt_check->fetchColumn() > 0) {
                    $child_counter++;
                    $child_booking_id = sprintf('%05d', (int)$booking['booking_id'] + $child_counter);
                    $stmt_check->execute([$child_booking_id]);
                }
                $child_counter++;

                $child_pickup_date = $_POST['pickup_date_second'][$index] ?? null;
                if ($child_pickup_date) {
                    $child_pickup_date = date('Y-m-d', strtotime($child_pickup_date));
                }
                $child_pickup_time = $_POST['pickup_time_second'][$index] ?? null;
                $child_pickup_location_id = filter_var($pickup_location_second, FILTER_VALIDATE_INT) ?: null;
                $child_drop_location_id = filter_var($_POST['dropoff_location_second'][$index] ?? '', FILTER_VALIDATE_INT) ?: null;
                $child_payment_type = htmlspecialchars($_POST['payment_type_second'][$index] ?? 'cash');
                $child_cash_amount = is_numeric($_POST['cash_amount_second'][$index] ?? '') ? max(0, (float)$_POST['cash_amount_second'][$index]) : 0.00;
                $child_pickup_hotel_id = filter_var($_POST['pickup_hotel_second'][$index] ?? '', FILTER_VALIDATE_INT) ?: null;
                $child_drop_hotel_id = filter_var($_POST['dropoff_hotel_second'][$index] ?? '', FILTER_VALIDATE_INT) ?: null;
                $child_no_of_adults = max(0, filter_var($_POST['noOfAdults_second'][$index] ?? 0, FILTER_VALIDATE_INT));
                $child_no_of_childs = max(0, filter_var($_POST['no_of_childs_second'][$index] ?? 0, FILTER_VALIDATE_INT));
                $child_no_of_infants = max(0, filter_var($_POST['no_of_infants_second'][$index] ?? 0, FILTER_VALIDATE_INT));
                $child_total_passengers = $child_no_of_adults + $child_no_of_childs;
                $child_airline_company_id = filter_var($_POST['airlineName_second'][$index] ?? '', FILTER_VALIDATE_INT) ?: null;
                $child_flight_number = htmlspecialchars(trim($_POST['flight_number_second'][$index] ?? ''));
                $child_flight_details = htmlspecialchars(trim($_POST['flight_details_second'][$index] ?? ''));
                $child_arrival_departure_date = !empty($_POST['arrival_departure_date_second'][$index]) ? date('Y-m-d', strtotime($_POST['arrival_departure_date_second'][$index])) : null;
                $child_arrival_departure_time = !empty($_POST['arrival_departure_time_second'][$index]) ? $_POST['arrival_departure_time_second'][$index] : null;
                $child_extra_information = htmlspecialchars(trim($_POST['extra_information_second'][$index] ?? ''));
                $child_car_type_id = filter_var($_POST['vehicle_second_' . ($index + 1)][0] ?? '', FILTER_VALIDATE_INT) ?: null;
                $child_trip_fare = is_numeric($_POST['vehicle_fare_second_' . ($index + 1)][0] ?? '') ? max(0, (float)$_POST['vehicle_fare_second_' . ($index + 1)][0]) : 0.00;

                // Fetch location names for child booking
                $child_pickup_location_text = '';
                if ($child_pickup_location_id) {
                    $stmt = $pdo->prepare("SELECT name FROM pickup_locations WHERE id = ?");
                    $stmt->execute([$child_pickup_location_id]);
                    $child_pickup_location_text = $stmt->fetchColumn() ?: '';
                }

                $child_drop_location_text = '';
                if ($child_drop_location_id) {
                    $stmt = $pdo->prepare("SELECT name FROM drop_locations WHERE id = ?");
                    $stmt->execute([$child_drop_location_id]);
                    $child_drop_location_text = $stmt->fetchColumn() ?: '';
                }

                // Validation for child booking
                if (empty($child_pickup_date) || empty($child_pickup_time) || empty($child_pickup_location_id) || empty($child_drop_location_id) || empty($child_car_type_id) || $child_no_of_adults < 1) {
                    throw new Exception("Please fill all required fields for additional trip " . ($index + 1) . ".");
                }

                $stmt = $pdo->prepare("
                    INSERT INTO bookings (
                        parent_booking_id, booking_id, booking_type, customer_id, booked_by_agent_id,
                        pickup_date, pickup_time, status, pickup_location_text, pickup_location_id,
                        drop_location_text, drop_location_id, booked_by, booked_by_user_id,
                        guest_name, guest_contact_no, guest_whatsapp_no, payment_type, cash_amount,
                        visa_type_id, pickup_hotel_id, drop_hotel_id, car_type_id,
                        no_of_adults, no_of_childs, no_of_infants, total_passengers,
                        airline_company_id, flight_number, flight_details,
                        arrival_departure_date, arrival_departure_time, extra_information,
                        trip_fare, grand_total
                    ) VALUES (
                        :parent_booking_id, :booking_id, :booking_type, :customer_id, :booked_by_agent_id,
                        :pickup_date, :pickup_time, :status, :pickup_location_text, :pickup_location_id,
                        :drop_location_text, :drop_location_id, :booked_by, :booked_by_user_id,
                        :guest_name, :guest_contact_no, :guest_whatsapp_no, :payment_type, :cash_amount,
                        :visa_type_id, :pickup_hotel_id, :drop_hotel_id, :car_type_id,
                        :no_of_adults, :no_of_childs, :no_of_infants, :total_passengers,
                        :airline_company_id, :flight_number, :flight_details,
                        :arrival_departure_date, :arrival_departure_time, :extra_information,
                        :trip_fare, :grand_total
                    )
                ");

                $stmt->execute([
                    ':parent_booking_id' => $booking_id,
                    ':booking_id' => $child_booking_id,
                    ':booking_type' => 'child',
                    ':customer_id' => null,
                    ':booked_by_agent_id' => $booked_by_agent_id,
                    ':pickup_date' => $child_pickup_date,
                    ':pickup_time' => $child_pickup_time,
                    ':status' => 'pending',
                    ':pickup_location_text' => $child_pickup_location_text,
                    ':pickup_location_id' => $child_pickup_location_id,
                    ':drop_location_text' => $child_drop_location_text,
                    ':drop_location_id' => $child_drop_location_id,
                    ':booked_by' => isset($_SESSION['admin_id']) ? 'admin' : 'agent',
                    ':booked_by_user_id' => $_SESSION['admin_id'] ?? $_SESSION['agent_id'] ?? 0,
                    ':guest_name' => $guest_name,
                    ':guest_contact_no' => $guest_contact_no,
                    ':guest_whatsapp_no' => $guest_whatsapp_no,
                    ':payment_type' => $child_payment_type,
                    ':cash_amount' => $child_cash_amount,
                    ':visa_type_id' => $visa_type_id,
                    ':pickup_hotel_id' => $child_pickup_hotel_id,
                    ':drop_hotel_id' => $child_drop_hotel_id,
                    ':car_type_id' => $child_car_type_id,
                    ':no_of_adults' => $child_no_of_adults,
                    ':no_of_childs' => $child_no_of_childs,
                    ':no_of_infants' => $child_no_of_infants,
                    ':total_passengers' => $child_total_passengers,
                    ':airline_company_id' => $child_airline_company_id,
                    ':flight_number' => $child_flight_number,
                    ':flight_details' => $child_flight_details,
                    ':arrival_departure_date' => $child_arrival_departure_date,
                    ':arrival_departure_time' => $child_arrival_departure_time,
                    ':extra_information' => $child_extra_information,
                    ':trip_fare' => $child_trip_fare,
                    ':grand_total' => $child_trip_fare
                ]);
            }
        }

        $pdo->commit();
        $_SESSION['success_message'] = "Booking #$booking_id successfully updated!";
        header("Location: bookings-all.php");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Booking update error: " . $e->getMessage());
        $_SESSION['error_message'] = "Error updating booking: " . $e->getMessage();
        header("Location: booking-edit.php?id=$booking_id");
        exit;
    }
}

$logoPath = $settings['default_logo'] ?? 'assets/images/default-logo.png';
if (isset($settings['company_logo']) && !empty($settings['company_logo'])) {
    $logoPath = '../' . $settings['company_logo'];
}

$pageTitle = "Edit Booking";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>UMRAHCAR - <?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" as="style" onload="this.rel='stylesheet'">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" as="style" onload="this.rel='stylesheet'">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" as="style" onload="this.rel='stylesheet'">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" as="style" onload="this.rel='stylesheet'">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fc;
            color: #333;
        }
        .select2-container .select2-selection--single { height: 38px; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; }
        .error_div { color: red; font-size: 0.875em; }
        .loader1 {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
        }
        .loader1::after {
            content: "Loading...";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 24px;
        }
        .topbar {
            background-color: #fff;
            padding: 10px 20px;
            border-bottom: 1px solid #e3e6f0;
        }
        .admin-main-content {
            padding: 20px;
        }
        .card {
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
        }
        .sticky-footer {
            background-color: #fff;
            padding: 20px;
            border-top: 1px solid #e3e6f0;
            text-align: center;
        }
        .form-control {
            border-radius: 4px;
        }
        .btn {
            border-radius: 4px;
        }
        .alert {
            border-radius: 4px;
        }
    </style>
</head>
<body id="page-top">
    <div id="wrapper">
        <?php require_once '../includes/sidebar.php'; ?>
        <div id="content-wrapper" class="d-flex flex-column admin-main-content">
            <div id="content">
                <nav class="topbar d-flex justify-content-between align-items-center px-4 shadow-sm">
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?php echo htmlspecialchars($logoPath); ?>" alt="Logo" style="height: 40px;">
                        <div class="fw-bold text-primary">📊 Dashboard</div>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-light d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?php echo htmlspecialchars($userLogo); ?>" alt="User" style="width: 35px; height: 35px; border-radius: 50%; object-fit: cover;">
                            <span class="fw-semibold"><?php echo htmlspecialchars($userName); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">👤 Profile</a></li>
                            <li><a class="dropdown-item" href="logout.php">🔒 Logout</a></li>
                        </ul>
                    </div>
                </nav>
                <div class="container-fluid">
                    <?php if (isset($_SESSION['success_message'])) { ?>
                        <div class="alert alert-success alert-dismissible fade show text-center" role="alert">
                            <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['success_message']); ?>
                    <?php } ?>
                    <?php if (isset($_SESSION['error_message'])) { ?>
                        <div class="alert alert-danger alert-dismissible fade show text-center" role="alert">
                            <?php echo htmlspecialchars($_SESSION['error_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['error_message']); ?>
                    <?php } ?>
                    <h2 class="h3 mb-4 text-gray-800">Edit Booking #<?php echo htmlspecialchars($booking['booking_id']); ?></h2>
                    <form id="bookingForm" action="booking-edit.php?id=<?php echo $booking_id; ?>" method="POST">
                        <input type="hidden" name="csrf_token" id="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">General Booking Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="bookedBy">Booked By Agent <span class="text-danger">*</span></label>
                                        <select id="bookedBy" name="bookedBy" class="form-control select2" required>
                                            <option value="">Select Agent</option>
                                            <option value="<?php echo $booking['booked_by_agent_id']; ?>" selected><?php echo htmlspecialchars($agent_name); ?></option>
                                        </select>
                                        <div class="error_div"><span id="error_bookedBy"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="guestName">Guest Name <span class="text-danger">*</span></label>
                                        <input type="text" id="guestName" name="guest_name" class="form-control" required placeholder="Enter Guest Name" value="<?php echo htmlspecialchars($booking['guest_name']); ?>">
                                        <div class="error_div"><span id="error_guestName"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="guestContactNo">Guest Contact No <span class="text-danger">*</span></label>
                                        <input type="text" id="guestContactNo" name="guest_contact_no" class="form-control" required placeholder="Enter Contact Number" pattern="\d{10,15}" value="<?php echo htmlspecialchars($booking['guest_contact_no']); ?>">
                                        <div class="error_div"><span id="error_guestContactNo"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="guestWhatsappNo">Guest Whatsapp No</label>
                                        <div class="input-group">
                                            <input type="text" id="guestWhatsappNo" name="guest_whatsapp_no" class="form-control" placeholder="Enter Whatsapp Number" pattern="\d{10,15}" value="<?php echo htmlspecialchars($booking['guest_whatsapp_no']); ?>">
                                            <div class="input-group-append input-group-text">
                                                <input type="checkbox" id="sameAsContact" aria-label="Same as Contact Number" <?php echo ($booking['guest_contact_no'] === $booking['guest_whatsapp_no']) ? 'checked' : ''; ?>>
                                                <label class="form-check-label ms-2 mb-0" for="sameAsContact">Same as Contact</label>
                                            </div>
                                        </div>
                                        <div class="error_div"><span id="error_guestWhatsappNo"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="visaType">Visa Type <span class="text-danger">*</span></label>
                                        <select id="visaType" name="visaType" class="form-control select2" required>
                                            <option value="">Select Visa Type</option>
                                            <option value="<?php echo $booking['visa_type_id']; ?>" selected><?php echo htmlspecialchars($visa_type_name); ?></option>
                                        </select>
                                        <div class="error_div"><span id="error_visaType"></span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Pickup / Drop Off Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="paymentType">Payment Type <span class="text-danger">*</span></label>
                                        <select id="paymentType" name="payment_type" class="form-control select2" required>
                                            <option value="">Select Payment Type</option>
                                            <option value="credit" <?php echo ($booking['payment_type'] === 'credit') ? 'selected' : ''; ?>>Credit</option>
                                            <option value="cash" <?php echo ($booking['payment_type'] === 'cash') ? 'selected' : ''; ?>>Cash</option>
                                        </select>
                                        <div class="error_div"><span id="error_paymentType"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3" id="cashAmountField" style="display:<?php echo ($booking['payment_type'] === 'cash') ? 'block' : 'none'; ?>;">
                                        <label for="cashAmount">Cash Received from Guest <span class="text-danger">*</span></label>
                                        <input type="number" id="cashAmount" name="cash_amount" class="form-control" placeholder="Enter Cash Amount" min="0" step="0.01" value="<?php echo htmlspecialchars($booking['cash_amount']); ?>">
                                        <div class="error_div"><span id="error_cashAmount"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="pickupLocation">Pickup Location <span class="text-danger">*</span></label>
                                        <select id="pickupLocation" name="pickup_location" class="form-control select2" required>
                                            <option value="">Select Pickup Location</option>
                                            <option value="<?php echo $booking['pickup_location_id']; ?>" selected><?php echo htmlspecialchars($pickup_location_name); ?></option>
                                        </select>
                                        <div class="error_div"><span id="error_pickupLocation"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="dropoffLocation">Dropoff Location <span class="text-danger">*</span></label>
                                        <select id="dropoffLocation" name="dropoff_location" class="form-control select2" required>
                                            <option value="">Select Dropoff Location</option>
                                            <option value="<?php echo $booking['drop_location_id']; ?>" selected><?php echo htmlspecialchars($drop_location_name); ?></option>
                                        </select>
                                        <div class="error_div"><span id="error_dropoffLocation"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="pickupHotel">Pickup Hotel</label>
                                        <select id="pickupHotel" name="pickup_hotel_id" class="form-control select2" <?php echo ($pickup_hotel_name && $booking['pickup_hotel_id']) ? '' : 'disabled'; ?>>
                                            <option value="">No Need To Select Hotel</option>
                                            <?php if ($pickup_hotel_name) { ?>
                                                <option value="<?php echo $booking['pickup_hotel_id']; ?>" selected><?php echo htmlspecialchars($pickup_hotel_name); ?></option>
                                            <?php } ?>
                                        </select>
                                        <div class="error_div"><span id="error_pickupHotel"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="dropoffHotel">Dropoff Hotel</label>
                                        <select id="dropoffHotel" name="dropoff_hotel_id" class="form-control select2" <?php echo ($drop_hotel_name && $booking['drop_hotel_id']) ? '' : 'disabled'; ?>>
                                            <option value="">No Need To Select Hotel</option>
                                            <?php if ($drop_hotel_name) { ?>
                                                <option value="<?php echo $booking['drop_hotel_id']; ?>" selected><?php echo htmlspecialchars($drop_hotel_name); ?></option>
                                            <?php } ?>
                                        </select>
                                        <div class="error_div"><span id="error_dropoffHotel"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="pickupDate">Pickup Date <span class="text-danger">*</span></label>
                                        <input type="text" id="pickupDate" name="pickup_date" class="form-control datepicker" placeholder="Choose Pickup Date" required readonly value="<?php echo date('d-M-Y', strtotime($booking['pickup_date'])); ?>">
                                        <div class="error_div"><span id="error_pickupDate"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="pickupTime">Pickup Time <span class="text-danger">*</span></label>
                                        <input type="text" id="pickupTime" name="pickup_time" class="form-control timepicker" placeholder="Choose Pickup Time (HH:MM)" required value="<?php echo htmlspecialchars($booking['pickup_time']); ?>">
                                        <div class="error_div"><span id="error_pickupTime"></span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Vehicle & Passengers Information</h6>
                            </div>
                            <div class="card-body">
                                <div id="validationMessage" class="alert alert-danger" style="display:none;"></div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="carType_0_1">Car Type <span class="text-danger">*</span></label>
                                        <select id="carType_0_1" name="vehicle[]" class="form-control select2" required>
                                            <option value="">Select Car</option>
                                            <option value="<?php echo $booking['car_type_id']; ?>" selected><?php echo htmlspecialchars($car_type_name); ?></option>
                                        </select>
                                        <input type="number" id="vehicleFare_0_1" name="vehicle_fare[]" class="form-control" value="<?php echo htmlspecialchars($booking['trip_fare']); ?>" style="display:none;">
                                        <div class="error_div"><span id="error_carType_0_1"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3 form-group mb-3">
                                        <label for="noOfAdults">No Of Adults <span class="text-danger">*</span></label>
                                        <input type="number" id="noOfAdults" name="noOfAdults" class="form-control input-passenger-cls" value="<?php echo htmlspecialchars($booking['no_of_adults']); ?>" min="1" required>
                                        <div class="error_div"><span id="error_noOfAdults"></span></div>
                                    </div>
                                    <div class="col-md-3 form-group mb-3">
                                        <label for="noOfChilds">No Of Childs</label>
                                        <input type="number" id="noOfChilds" name="noOfChilds" class="form-control input-passenger-cls" value="<?php echo htmlspecialchars($booking['no_of_childs']); ?>" min="0">
                                        <div class="error_div"><span id="error_noOfChilds"></span></div>
                                    </div>
                                    <div class="col-md-3 form-group mb-3">
                                        <label for="noOfInfants">No Of Infants</label>
                                        <input type="number" id="noOfInfants" name="noOfInfants" class="form-control input-passenger-cls" value="<?php echo htmlspecialchars($booking['no_of_infants']); ?>" min="0">
                                        <div class="error_div"><span id="error_noOfInfants"></span></div>
                                    </div>
                                    <div class="col-md-3 form-group mb-3">
                                        <label for="totalPassengers">Total No Of Passengers</label>
                                        <input type="text" id="totalPassengers" name="total_passengers" class="form-control" value="<?php echo htmlspecialchars($booking['total_passengers']); ?>" readonly>
                                        <div class="error_div"><span id="error_totalPassengers"></span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Flight/Train Details <small class="text-muted">(Optional, based on location type)</small></h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="airlineName">Airline Name</label>
                                        <select id="airlineName" name="airlineName" class="form-control select2" <?php echo ($airlineName && $booking['airline_company_id']) ? '' : 'disabled'; ?>>
                                            <option value="">Please Choose</option>
                                            <?php if ($airlineName) { ?>
                                                <option value="<?php echo htmlspecialchars($booking['airline_company_id']); ?>" selected><?php echo htmlspecialchars($airlineName); ?></option>
                                            <?php } ?>
                                        </select>
                                        <div class="error_div"><span id="error_airlineName"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="flightDetails">Flight Details (e.g., JED/LHR)</label>
                                        <input type="text" id="flightDetails" name="flight_details" class="form-control" placeholder="Please enter flight details" <?php echo ($booking['flight_details']) ? '' : 'disabled'; ?> value="<?php echo htmlspecialchars($booking['flight_details']); ?>">
                                        <div class="error_div"><span id="error_flightDetails"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="flightNumber">Flight Number</label>
                                        <input type="text" id="flightNumber" name="flight_number" class="form-control" placeholder="Please enter flight number" <?php echo ($booking['flight_number']) ? '' : 'disabled'; ?> value="<?php echo htmlspecialchars($booking['flight_number']); ?>">
                                        <div class="error_div"><span id="error_flightNumber"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="arrivalDepartureDate">Arrival/Departure Date</label>
                                        <input type="text" id="arrivalDepartureDate" name="arrival_departure_date" class="form-control datepicker" placeholder="Please choose exact date of arrival/departure date" <?php echo ($booking['arrival_departure_date']) ? '' : 'disabled'; ?> readonly value="<?php echo $booking['arrival_departure_date'] ? date('d-M-Y', strtotime($booking['arrival_departure_date'])) : ''; ?>">
                                        <div class="error_div"><span id="error_arrivalDepartureDate"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="arrivalDepartureTime">Arrival/Departure Time</label>
                                        <input type="text" id="arrivalDepartureTime" name="arrival_departure_time" class="form-control timepicker" placeholder="Please choose exact time of arrival/departure time" <?php echo ($booking['arrival_departure_time']) ? '' : 'disabled'; ?> value="<?php echo htmlspecialchars($booking['arrival_departure_time']); ?>">
                                        <div class="error_div"><span id="error_arrivalDepartureTime"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="extraInformation">Extra Information / Train Timings</label>
                                        <textarea id="extraInformation" name="extra_information" class="form-control" rows="3" placeholder="Please enter extra information OR Train Details"><?php echo htmlspecialchars($booking['extra_information']); ?></textarea>
                                        <div class="error_div"><span id="error_extraInformation"></span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="additionalTrips">
                            <?php foreach ($child_bookings as $index => $child) { ?>
                                <div class="card shadow mb-4 trip-section" id="trip_<?php echo $index + 1; ?>">
                                    <div class="card-header py-3">
                                        <h6 class="m-0 font-weight-bold text-primary">Additional Trip <?php echo $index + 1; ?> <a href="javascript:void(0)" onclick="removeTrip(<?php echo $index + 1; ?>)" class="btn btn-warning btn-sm float-end"><i class="fas fa-minus"></i></a></h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="paymentType_<?php echo $index + 1; ?>">Payment Type <span class="text-danger">*</span></label>
                                                <select id="paymentType_<?php echo $index + 1; ?>" name="payment_type_second[]" class="form-control select2" required>
                                                    <option value="">Select Payment Type</option>
                                                    <option value="credit" <?php echo ($child['payment_type'] === 'credit') ? 'selected' : ''; ?>>Credit</option>
                                                    <option value="cash" <?php echo ($child['payment_type'] === 'cash') ? 'selected' : ''; ?>>Cash</option>
                                                </select>
                                                <div class="error_div"><span id="error_paymentType_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3" id="cashAmountField_<?php echo $index + 1; ?>" style="display:<?php echo ($child['payment_type'] === 'cash') ? 'block' : 'none'; ?>;">
                                                <label for="cashAmount_<?php echo $index + 1; ?>">Cash Received from Guest <span class="text-danger">*</span></label>
                                                <input type="number" id="cashAmount_<?php echo $index + 1; ?>" name="cash_amount_second[]" class="form-control" placeholder="Enter Cash Amount" min="0" step="0.01" value="<?php echo htmlspecialchars($child['cash_amount']); ?>">
                                                <div class="error_div"><span id="error_cashAmount_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="pickupLocation_<?php echo $index + 1; ?>">Pickup Location <span class="text-danger">*</span></label>
                                                <select id="pickupLocation_<?php echo $index + 1; ?>" name="pickup_location_second[]" class="form-control select2" required>
                                                    <option value="">Select Pickup Location</option>
                                                    <option value="<?php echo $child['pickup_location_id']; ?>" selected><?php echo htmlspecialchars($child['pickup_location_name']); ?></option>
                                                </select>
                                                <div class="error_div"><span id="error_pickupLocation_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="dropoffLocation_<?php echo $index + 1; ?>">Dropoff Location <span class="text-danger">*</span></label>
                                                <select id="dropoffLocation_<?php echo $index + 1; ?>" name="dropoff_location_second[]" class="form-control select2" required>
                                                    <option value="">Select Dropoff Location</option>
                                                    <option value="<?php echo $child['drop_location_id']; ?>" selected><?php echo htmlspecialchars($child['drop_location_name']); ?></option>
                                                </select>
                                                <div class="error_div"><span id="error_dropoffLocation_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="pickupHotel_<?php echo $index + 1; ?>">Pickup Hotel</label>
                                                <select id="pickupHotel_<?php echo $index + 1; ?>" name="pickup_hotel_second[]" class="form-control select2" <?php echo ($child['pickup_hotel_name'] && $child['pickup_hotel_id']) ? '' : 'disabled'; ?>>
                                                    <option value="">No Need To Select Hotel</option>
                                                    <?php if ($child['pickup_hotel_name']) { ?>
                                                        <option value="<?php echo $child['pickup_hotel_id']; ?>" selected><?php echo htmlspecialchars($child['pickup_hotel_name']); ?></option>
                                                    <?php } ?>
                                                </select>
                                                <div class="error_div"><span id="error_pickupHotel_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="dropoffHotel_<?php echo $index + 1; ?>">Dropoff Hotel</label>
                                                <select id="dropoffHotel_<?php echo $index + 1; ?>" name="dropoff_hotel_second[]" class="form-control select2" <?php echo ($child['drop_hotel_name'] && $child['drop_hotel_id']) ? '' : 'disabled'; ?>>
                                                    <option value="">No Need To Select Hotel</option>
                                                    <?php if ($child['drop_hotel_name']) { ?>
                                                        <option value="<?php echo $child['drop_hotel_id']; ?>" selected><?php echo htmlspecialchars($child['drop_hotel_name']); ?></option>
                                                    <?php } ?>
                                                </select>
                                                <div class="error_div"><span id="error_dropoffHotel_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="pickupDate_<?php echo $index + 1; ?>">Pickup Date <span class="text-danger">*</span></label>
                                                <input type="text" id="pickupDate_<?php echo $index + 1; ?>" name="pickup_date_second[]" class="form-control datepicker" placeholder="Choose Pickup Date" required readonly value="<?php echo date('d-M-Y', strtotime($child['pickup_date'])); ?>">
                                                <div class="error_div"><span id="error_pickupDate_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="pickupTime_<?php echo $index + 1; ?>">Pickup Time <span class="text-danger">*</span></label>
                                                <input type="text" id="pickupTime_<?php echo $index + 1; ?>" name="pickup_time_second[]" class="form-control timepicker" placeholder="Choose Pickup Time (HH:MM)" required value="<?php echo htmlspecialchars($child['pickup_time']); ?>">
                                                <div class="error_div"><span id="error_pickupTime_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="carType_<?php echo $index + 1; ?>_1">Car Type <span class="text-danger">*</span></label>
                                                <select id="carType_<?php echo $index + 1; ?>_1" name="vehicle_second_<?php echo $index + 1; ?>[]" class="form-control select2" required>
                                                    <option value="">Select Car</option>
                                                    <option value="<?php echo $child['car_type_id']; ?>" selected><?php echo htmlspecialchars($child['car_type_name']); ?></option>
                                                </select>
                                                <input type="number" id="vehicleFare_<?php echo $index + 1; ?>_1" name="vehicle_fare_second_<?php echo $index + 1; ?>[]" class="form-control" value="<?php echo htmlspecialchars($child['trip_fare']); ?>" style="display:none;">
                                                <div class="error_div"><span id="error_carType_<?php echo $index + 1; ?>_1"></span></div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-3 form-group mb-3">
                                                <label for="noOfAdults_<?php echo $index + 1; ?>">No Of Adults <span class="text-danger">*</span></label>
                                                <input type="number" id="noOfAdults_<?php echo $index + 1; ?>" name="noOfAdults_second[]" class="form-control input-passenger-cls-second" value="<?php echo htmlspecialchars($child['no_of_adults']); ?>" min="1" required>
                                                <div class="error_div"><span id="error_noOfAdults_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-3 form-group mb-3">
                                                <label for="noOfChilds_<?php echo $index + 1; ?>">No Of Childs</label>
                                                <input type="number" id="noOfChilds_<?php echo $index + 1; ?>" name="no_of_childs_second[]" class="form-control input-passenger-cls-second" value="<?php echo htmlspecialchars($child['no_of_childs']); ?>" min="0">
                                                <div class="error_div"><span id="error_noOfChilds_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-3 form-group mb-3">
                                                <label for="noOfInfants_<?php echo $index + 1; ?>">No Of Infants</label>
                                                <input type="number" id="noOfInfants_<?php echo $index + 1; ?>" name="no_of_infants_second[]" class="form-control input-passenger-cls-second" value="<?php echo htmlspecialchars($child['no_of_infants']); ?>" min="0">
                                                <div class="error_div"><span id="error_noOfInfants_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-3 form-group mb-3">
                                                <label for="totalPassengers_<?php echo $index + 1; ?>">Total No Of Passengers</label>
                                                <input type="text" id="totalPassengers_<?php echo $index + 1; ?>" name="total_passengers_second[]" class="form-control" value="<?php echo htmlspecialchars($child['total_passengers']); ?>" readonly>
                                                <div class="error_div"><span id="error_totalPassengers_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                        </div>
                                        <div class="row flight-train-field-second" id="flightTrainField_<?php echo $index + 1; ?>" style="display:<?php echo ($child['airline_company_id'] || $child['flight_details'] || $child['flight_number'] || $child['arrival_departure_date'] || $child['arrival_departure_time']) ? 'block' : 'none'; ?>;">
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="airlineName_<?php echo $index + 1; ?>">Airline Name</label>
                                                <select id="airlineName_<?php echo $index + 1; ?>" name="airlineName_second[]" class="form-control select2" <?php echo ($child['airlineName'] && $child['airline_company_id']) ? '' : 'disabled'; ?>>
                                                    <option value="">Please Choose</option>
                                                    <?php if ($child['airlineName']) { ?>
                                                        <option value="<?php echo htmlspecialchars($child['airline_company_id']); ?>" selected><?php echo htmlspecialchars($child['airlineName']); ?></option>
                                                    <?php } ?>
                                                </select>
                                                <div class="error_div"><span id="error_airlineName_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="flightDetails_<?php echo $index + 1; ?>">Flight Details (e.g., JED/LHR)</label>
                                                <input type="text" id="flightDetails_<?php echo $index + 1; ?>" name="flight_details_second[]" class="form-control" placeholder="Please enter flight details" <?php echo ($child['flight_details']) ? '' : 'disabled'; ?> value="<?php echo htmlspecialchars($child['flight_details']); ?>">
                                                <div class="error_div"><span id="error_flightDetails_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="flightNumber_<?php echo $index + 1; ?>">Flight Number</label>
                                                <input type="text" id="flightNumber_<?php echo $index + 1; ?>" name="flight_number_second[]" class="form-control" placeholder="Please enter flight number" <?php echo ($child['flight_number']) ? '' : 'disabled'; ?> value="<?php echo htmlspecialchars($child['flight_number']); ?>">
                                                <div class="error_div"><span id="error_flightNumber_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="arrivalDepartureDate_<?php echo $index + 1; ?>">Arrival/Departure Date</label>
                                                <input type="text" id="arrivalDepartureDate_<?php echo $index + 1; ?>" name="arrival_departure_date_second[]" class="form-control datepicker" placeholder="Please choose exact date of arrival/departure date" <?php echo ($child['arrival_departure_date']) ? '' : 'disabled'; ?> readonly value="<?php echo $child['arrival_departure_date'] ? date('d-M-Y', strtotime($child['arrival_departure_date'])) : ''; ?>">
                                                <div class="error_div"><span id="error_arrivalDepartureDate_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="arrivalDepartureTime_<?php echo $index + 1; ?>">Arrival/Departure Time</label>
                                                <input type="text" id="arrivalDepartureTime_<?php echo $index + 1; ?>" name="arrival_departure_time_second[]" class="form-control timepicker" placeholder="Please choose exact time of arrival/departure time" <?php echo ($child['arrival_departure_time']) ? '' : 'disabled'; ?> value="<?php echo htmlspecialchars($child['arrival_departure_time']); ?>">
                                                <div class="error_div"><span id="error_arrivalDepartureTime_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 form-group mb-3">
                                                <label for="extraInformation_<?php echo $index + 1; ?>">Extra Information / Train Timings</label>
                                                <textarea id="extraInformation_<?php echo $index + 1; ?>" name="extra_information_second[]" class="form-control" rows="3" placeholder="Please enter extra information OR Train Details"><?php echo htmlspecialchars($child['extra_information']); ?></textarea>
                                                <div class="error_div"><span id="error_extraInformation_<?php echo $index + 1; ?>"></span></div>
                                            </div>
                                            <div class="col-md-6 form-group mb-3">
                                                <div id="errorMessage_<?php echo $index + 1; ?>" class="alert alert-danger" style="display:none;"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="card shadow mb-4">
                            <div class="card-body">
                                <div class="row justify-content-center">
                                    <div class="col-md-6 form-group mb-3 text-center">
                                        <label for="grand_total">Grand Total</label>
                                        <input type="number" id="grand_total" name="grand_total" class="form-control trip_fee clr_success" value="<?php echo htmlspecialchars($booking['grand_total']); ?>" readonly>
                                        <div class="error_div"><span id="error_grand_total"></span></div>
                                    </div>
                                </div>
                                <div class="row justify-content-center">
                                    <div class="col-md-6 form-group mb-3 d-flex justify-content-center gap-3">
                                        <button type="button" class="btn btn-primary" onclick="addTrip()">Add Trip</button>
                                        <button type="submit" class="btn btn-success" id="submitBookingBtn">Update Booking</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <footer class="sticky-footer bg-white">
                    <div class="container my-auto">
                        <div class="copyright text-center my-auto">
                            <span>Copyright © Your Website 2024</span>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
        <div class="loader1"></div>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script>
    let pickupLocationsData = {};
    let dropoffLocationsData = {};
    let carsData = {};
    let agentsData = {};
    let flightCompaniesData = {};
    let tripCount = <?php echo count($child_bookings); ?>;
    let bookedByAgentId = <?php echo json_encode($booking['booked_by_agent_id'] ?? ''); ?>;

    const HOTEL_TYPE_ID = <?php echo HOTEL_TYPE_ID; ?>;
    const AIRPORT_TYPE_ID = <?php echo AIRPORT_TYPE_ID; ?>;
    const TRAIN_TYPE_ID = <?php echo TRAIN_TYPE_ID; ?>;

    function htmlspecialchars(str) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(str).replace(/[&<>"']/g, m => map[m]);
    }

    function isNumberKey(evt) {
        const charCode = evt.which ? evt.which : event.keyCode;
        if (charCode != 46 && charCode > 31 && (charCode < 48 || charCode > 57)) {
            return false;
        }
        if (charCode == 46 && evt.target.value.indexOf('.') !== -1) {
            return false;
        }
        return true;
    }

    function initSelect2($element) {
        if ($element.data('select2')) {
            $element.select2('destroy');
        }
        $element.select2({ width: '100%' });
    }

    function initDateAndTimePickers(tripId = null) {
        const dateSelector = tripId === null ? '#pickupDate, #arrivalDepartureDate' : `#pickupDate_${tripId}, #arrivalDepartureDate_${tripId}`;
        const timeSelector = tripId === null ? '#pickupTime, #arrivalDepartureTime' : `#pickupTime_${tripId}, #arrivalDepartureTime_${tripId}`;
        flatpickr(dateSelector, {
            dateFormat: 'd-M-Y',
            enableTime: false,
            altInput: true,
            altFormat: 'd-F-Y',
            allowInput: true,
            clickOpens: true
        });
        flatpickr(timeSelector, {
            enableTime: true,
            noCalendar: true,
            dateFormat: 'H:i',
            time_24hr: true,
            minuteIncrement: 1,
            allowInput: true,
            clickOpens: true,
            enableSeconds: false
        });
    }

    function loadFlightCompanies(tripId = null, defaultValue = '') {
        $.ajax({
            url: 'get-flight-companies.php',
            method: 'GET',
            dataType: 'json',
            beforeSend: () => $('.loader1').show(),
            success: response => {
                if (response.success) {
                    let options = '<option value="">Please Choose</option>';
                    flightCompaniesData = {};
                    response.data.forEach(company => {
                        options += `<option value="${company.id}">${htmlspecialchars(company.name)}</option>`;
                        flightCompaniesData[company.id] = company;
                    });
                    const selector = tripId === null ? '#airlineName' : `#airlineName_${tripId}`;
                    $(selector).html(options).val(defaultValue).trigger('change');
                    initSelect2($(selector));
                }
            },
            error: () => toastr.error('Failed to load flight companies.'),
            complete: () => $('.loader1').hide()
        });
    }

    function loadPickupLocations(tripId = null) {
        $.ajax({
            url: 'get-pickup-locations.php',
            method: 'GET',
            dataType: 'json',
            beforeSend: () => $('.loader1').show(),
            success: response => {
                if (response.success) {
                    let options = '<option value="">Select Pickup Location</option>';
                    pickupLocationsData = {};
                    response.data.forEach(location => {
                        options += `<option value="${location.id}" data-type="${location.type_id}" data-city-id="${location.city_id}">${htmlspecialchars(location.name)}</option>`;
                        pickupLocationsData[location.id] = location;
                    });
                    const selector = tripId === null ? '#pickupLocation' : `#pickupLocation_${tripId}`;
                    $(selector).html(options).val(tripId === null ? <?php echo json_encode($booking['pickup_location_id'] ?? ''); ?> : '').trigger('change');
                    initSelect2($(selector));
                }
            },
            error: () => toastr.error('Failed to load pickup locations.'),
            complete: () => $('.loader1').hide()
        });
    }

    function loadDropoffLocations(pickupId, tripId = null) {
        const selector = tripId === null ? '#dropoffLocation' : `#dropoffLocation_${tripId}`;
        const $dropoffDropdown = $(selector);
        $dropoffDropdown.html('<option value="">Loading Dropoff...</option>').prop('disabled', true);
        dropoffLocationsData = {};

        const hotelSelector = tripId === null ? '#dropoffHotel' : `#dropoffHotel_${tripId}`;
        $(hotelSelector).html('<option value="">No Need To Select Hotel</option>').prop('disabled', true).val('');
        initSelect2($(hotelSelector));

        if (!pickupId) {
            $dropoffDropdown.html('<option value="">Select Pickup Location first</option>').prop('disabled', false);
            initSelect2($dropoffDropdown);
            return;
        }

        $.ajax({
            url: 'get-dropoffs.php',
            method: 'GET',
            dataType: 'json',
            data: { pickup_id: pickupId },
            beforeSend: () => $('.loader1').show(),
            success: response => {
                if (response && response.error) {
                    $dropoffDropdown.html('<option value="">Error loading</option>').prop('disabled', false);
                } else if (response && Array.isArray(response) && response.length > 0) {
                    let optionsHtml = '<option value="">Select Dropoff Location</option>';
                    response.forEach(location => {
                        optionsHtml += `<option value="${location.id}" data-type="${location.type_id}" data-city-id="${location.city_id}">${htmlspecialchars(location.name)}</option>`;
                        dropoffLocationsData[location.id] = location;
                    });
                    $dropoffDropdown.html(optionsHtml).prop('disabled', false).val(tripId === null ? <?php echo json_encode($booking['drop_location_id'] ?? ''); ?> : '').trigger('change');
                } else {
                    $dropoffDropdown.html('<option value="">No dropoff locations found</option>').prop('disabled', false);
                }
                initSelect2($dropoffDropdown);
            },
            error: () => {
                toastr.error('Failed to load dropoff locations.');
                $dropoffDropdown.html('<option value="">Error loading</option>').prop('disabled', false);
                initSelect2($dropoffDropdown);
            },
            complete: () => $('.loader1').hide()
        });
    }

    function loadHotels(locationId, selector, isPickup = true, tripId = null) {
        const $hotelDropdown = $(selector);
        $hotelDropdown.html('<option value="">Loading Hotels...</option>').prop('disabled', true);

        if (!locationId) {
            $hotelDropdown.html('<option value="">No Need To Select Hotel</option>').prop('disabled', true);
            initSelect2($hotelDropdown);
            return;
        }

        $.ajax({
            url: 'get-hotels.php',
            method: 'GET',
            dataType: 'json',
            data: { location_id: locationId, is_pickup: isPickup },
            beforeSend: () => $('.loader1').show(),
            success: response => {
                if (response && response.error) {
                    $hotelDropdown.html('<option value="">Error loading hotels</option>').prop('disabled', true);
                } else if (response && Array.isArray(response) && response.length > 0) {
                    let optionsHtml = '<option value="">No Need To Select Hotel</option>';
                    response.forEach(hotel => {
                        optionsHtml += `<option value="${hotel.id}">${htmlspecialchars(hotel.name)}</option>`;
                    });
                    $hotelDropdown.html(optionsHtml).prop('disabled', false).val('');
                } else {
                    $hotelDropdown.html('<option value="">No hotels found</option>').prop('disabled', true);
                }
                initSelect2($hotelDropdown);
            },
            error: () => {
                toastr.error('Failed to load hotels.');
                $hotelDropdown.html('<option value="">Error loading hotels</option>').prop('disabled', true);
                initSelect2($hotelDropdown);
            },
            complete: () => $('.loader1').hide()
        });
    }

    function loadCars(tripId = null, vehicleIndex = 1) {
        const selector = tripId === null ? `#carType_0_${vehicleIndex}` : `#carType_${tripId}_${vehicleIndex}`;
        const $carDropdown = $(selector);
        $carDropdown.html('<option value="">Loading Cars...</option>').prop('disabled', true);

        $.ajax({
            url: 'get-cars.php',
            method: 'GET',
            dataType: 'json',
            beforeSend: () => $('.loader1').show(),
            success: response => {
                if (response.success) {
                    let options = '<option value="">Select Car</option>';
                    carsData = {};
                    response.data.forEach(car => {
                        options += `<option value="${car.id}" data-capacity="${car.capacity}" data-price="${car.price}">${htmlspecialchars(car.name)}</option>`;
                        carsData[car.id] = car;
                    });
                    $carDropdown.html(options).prop('disabled', false).val(tripId === null ? <?php echo json_encode($booking['car_type_id'] ?? ''); ?> : '').trigger('change');
                    initSelect2($carDropdown);
                }
            },
            error: () => {
                toastr.error('Failed to load cars.');
                $carDropdown.html('<option value="">Error loading</option>').prop('disabled', false);
                initSelect2($carDropdown);
            },
            complete: () => $('.loader1').hide()
        });
    }

    function loadAgents() {
        $.ajax({
            url: 'get-agents.php',
            method: 'GET',
            dataType: 'json',
            beforeSend: () => $('.loader1').show(),
            success: response => {
                if (response.success) {
                    let options = '<option value="">Select Agent</option>';
                    agentsData = {};
                    response.data.forEach(agent => {
                        options += `<option value="${agent.id}">${htmlspecialchars(agent.name)}</option>`;
                        agentsData[agent.id] = agent;
                    });
                    $('#bookedBy').html(options).val(bookedByAgentId).trigger('change');
                    initSelect2($('#bookedBy'));
                }
            },
            error: () => toastr.error('Failed to load agents.'),
            complete: () => $('.loader1').hide()
        });
    }

    function loadVisaTypes() {
        $.ajax({
            url: 'get-visa-types.php',
            method: 'GET',
            dataType: 'json',
            beforeSend: () => $('.loader1').show(),
            success: response => {
                if (response.success) {
                    let options = '<option value="">Select Visa Type</option>';
                    response.data.forEach(visa => {
                        options += `<option value="${visa.id}">${htmlspecialchars(visa.name)}</option>`;
                    });
                    $('#visaType').html(options).val(<?php echo json_encode($booking['visa_type_id'] ?? ''); ?>).trigger('change');
                    initSelect2($('#visaType'));
                }
            },
            error: () => toastr.error('Failed to load visa types.'),
            complete: () => $('.loader1').hide()
        });
    }

    function toggleFlightTrainFields(tripId = null) {
        const pickupSelector = tripId === null ? '#pickupLocation' : `#pickupLocation_${tripId}`;
        const dropoffSelector = tripId === null ? '#dropoffLocation' : `#dropoffLocation_${tripId}`;
        const flightTrainField = tripId === null ? '.flight-train-field' : `#flightTrainField_${tripId}`;
        const fields = [
            tripId === null ? '#airlineName' : `#airlineName_${tripId}`,
            tripId === null ? '#flightDetails' : `#flightDetails_${tripId}`,
            tripId === null ? '#flightNumber' : `#flightNumber_${tripId}`,
            tripId === null ? '#arrivalDepartureDate' : `#arrivalDepartureDate_${tripId}`,
            tripId === null ? '#arrivalDepartureTime' : `#arrivalDepartureTime_${tripId}`
        ];

        const pickupId = $(pickupSelector).val();
        const dropoffId = $(dropoffSelector).val();

        if (pickupId && dropoffId && (
            pickupLocationsData[pickupId]?.type_id == AIRPORT_TYPE_ID ||
            pickupLocationsData[pickupId]?.type_id == TRAIN_TYPE_ID ||
            dropoffLocationsData[dropoffId]?.type_id == AIRPORT_TYPE_ID ||
            dropoffLocationsData[dropoffId]?.type_id == TRAIN_TYPE_ID
        )) {
            $(flightTrainField).show();
            fields.forEach(field => $(field).prop('disabled', false));
        } else {
            $(flightTrainField).hide();
            fields.forEach(field => $(field).prop('disabled', true).val(''));
        }
    }

    function updateTotalPassengers(tripId = null) {
        const adultSelector = tripId === null ? '#noOfAdults' : `#noOfAdults_${tripId}`;
        const childSelector = tripId === null ? '#noOfChilds' : `#noOfChilds_${tripId}`;
        const totalSelector = tripId === null ? '#totalPassengers' : `#totalPassengers_${tripId}`;

        const adults = parseInt($(adultSelector).val()) || 0;
        const children = parseInt($(childSelector).val()) || 0;
        const total = adults + children;
        $(totalSelector).val(total);

        const carSelector = tripId === null ? '#carType_0_1' : `#carType_${tripId}_1`;
        const carId = $(carSelector).val();
        const errorDiv = $(`#error_${carSelector.split('#')[1]}`);
        if (carId && carsData[carId] && total > carsData[carId].capacity) {
            errorDiv.text(`Total passengers (${total}) exceed car capacity (${carsData[carId].capacity}).`);
        } else {
            errorDiv.text('');
        }
    }

    function updateGrandTotal() {
        let total = 0;
        $('input[name="vehicle_fare[]"], input[name^="vehicle_fare_second_"]').each(function() {
            const fare = parseFloat($(this).val()) || 0;
            total += fare;
        });
        $('#grand_total').val(total.toFixed(2));
    }

    function addTrip() {
        tripCount++;
        const tripHtml = `
            <div class="card shadow mb-4 trip-section" id="trip_${tripCount}">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Additional Trip ${tripCount} <a href="javascript:void(0)" onclick="removeTrip(${tripCount})" class="btn btn-warning btn-sm float-end"><i class="fas fa-minus"></i></a></h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label for="paymentType_${tripCount}">Payment Type <span class="text-danger">*</span></label>
                            <select id="paymentType_${tripCount}" name="payment_type_second[]" class="form-control select2" required>
                                <option value="">Select Payment Type</option>
                                <option value="credit">Credit</option>
                                <option value="cash">Cash</option>
                            </select>
                            <div class="error_div"><span id="error_paymentType_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3" id="cashAmountField_${tripCount}" style="display:none;">
                            <label for="cashAmount_${tripCount}">Cash Received from Guest <span class="text-danger">*</span></label>
                            <input type="number" id="cashAmount_${tripCount}" name="cash_amount_second[]" class="form-control" placeholder="Enter Cash Amount" min="0" step="0.01">
                            <div class="error_div"><span id="error_cashAmount_${tripCount}"></span></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label for="pickupLocation_${tripCount}">Pickup Location <span class="text-danger">*</span></label>
                            <select id="pickupLocation_${tripCount}" name="pickup_location_second[]" class="form-control select2" required>
                                <option value="">Select Pickup Location</option>
                            </select>
                            <div class="error_div"><span id="error_pickupLocation_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label for="dropoffLocation_${tripCount}">Dropoff Location <span class="text-danger">*</span></label>
                            <select id="dropoffLocation_${tripCount}" name="dropoff_location_second[]" class="form-control select2" required>
                                <option value="">Select Dropoff Location</option>
                            </select>
                            <div class="error_div"><span id="error_dropoffLocation_${tripCount}"></span></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label for="pickupHotel_${tripCount}">Pickup Hotel</label>
                            <select id="pickupHotel_${tripCount}" name="pickup_hotel_second[]" class="form-control select2" disabled>
                                <option value="">No Need To Select Hotel</option>
                            </select>
                            <div class="error_div"><span id="error_pickupHotel_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label for="dropoffHotel_${tripCount}">Dropoff Hotel</label>
                            <select id="dropoffHotel_${tripCount}" name="dropoff_hotel_second[]" class="form-control select2" disabled>
                                <option value="">No Need To Select Hotel</option>
                            </select>
                            <div class="error_div"><span id="error_dropoffHotel_${tripCount}"></span></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label for="pickupDate_${tripCount}">Pickup Date <span class="text-danger">*</span></label>
                            <input type="text" id="pickupDate_${tripCount}" name="pickup_date_second[]" class="form-control datepicker" placeholder="Choose Pickup Date" required readonly>
                            <div class="error_div"><span id="error_pickupDate_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label for="pickupTime_${tripCount}">Pickup Time <span class="text-danger">*</span></label>
                            <input type="text" id="pickupTime_${tripCount}" name="pickup_time_second[]" class="form-control timepicker" placeholder="Choose Pickup Time (HH:MM)" required>
                            <div class="error_div"><span id="error_pickupTime_${tripCount}"></span></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label for="carType_${tripCount}_1">Car Type <span class="text-danger">*</span></label>
                            <select id="carType_${tripCount}_1" name="vehicle_second_${tripCount}[]" class="form-control select2" required>
                                <option value="">Select Car</option>
                            </select>
                            <input type="number" id="vehicleFare_${tripCount}_1" name="vehicle_fare_second_${tripCount}[]" class="form-control" style="display:none;">
                            <div class="error_div"><span id="error_carType_${tripCount}_1"></span></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 form-group mb-3">
                            <label for="noOfAdults_${tripCount}">No Of Adults <span class="text-danger">*</span></label>
                            <input type="number" id="noOfAdults_${tripCount}" name="noOfAdults_second[]" class="form-control input-passenger-cls-second" min="1" required>
                            <div class="error_div"><span id="error_noOfAdults_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-3 form-group mb-3">
                            <label for="noOfChilds_${tripCount}">No Of Childs</label>
                            <input type="number" id="noOfChilds_${tripCount}" name="no_of_childs_second[]" class="form-control input-passenger-cls-second" min="0">
                            <div class="error_div"><span id="error_noOfChilds_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-3 form-group mb-3">
                            <label for="noOfInfants_${tripCount}">No Of Infants</label>
                            <input type="number" id="noOfInfants_${tripCount}" name="no_of_infants_second[]" class="form-control input-passenger-cls-second" min="0">
                            <div class="error_div"><span id="error_noOfInfants_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-3 form-group mb-3">
                            <label for="totalPassengers_${tripCount}">Total No Of Passengers</label>
                            <input type="text" id="totalPassengers_${tripCount}" name="total_passengers_second[]" class="form-control" readonly>
                            <div class="error_div"><span id="error_totalPassengers_${tripCount}"></span></div>
                        </div>
                    </div>
                    <div class="row flight-train-field-second" id="flightTrainField_${tripCount}" style="display:none;">
                        <div class="col-md-6 form-group mb-3">
                            <label for="airlineName_${tripCount}">Airline Name</label>
                            <select id="airlineName_${tripCount}" name="airlineName_second[]" class="form-control select2" disabled>
                                <option value="">Please Choose</option>
                            </select>
                            <div class="error_div"><span id="error_airlineName_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label for="flightDetails_${tripCount}">Flight Details (e.g., JED/LHR)</label>
                            <input type="text" id="flightDetails_${tripCount}" name="flight_details_second[]" class="form-control" placeholder="Please enter flight details" disabled>
                            <div class="error_div"><span id="error_flightDetails_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label for="flightNumber_${tripCount}">Flight Number</label>
                            <input type="text" id="flightNumber_${tripCount}" name="flight_number_second[]" class="form-control" placeholder="Please enter flight number" disabled>
                            <div class="error_div"><span id="error_flightNumber_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label for="arrivalDepartureDate_${tripCount}">Arrival/Departure Date</label>
                            <input type="text" id="arrivalDepartureDate_${tripCount}" name="arrival_departure_date_second[]" class="form-control datepicker" placeholder="Please choose exact date of arrival/departure date" disabled readonly>
                            <div class="error_div"><span id="error_arrivalDepartureDate_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label for="arrivalDepartureTime_${tripCount}">Arrival/Departure Time</label>
                            <input type="text" id="arrivalDepartureTime_${tripCount}" name="arrival_departure_time_second[]" class="form-control timepicker" placeholder="Please choose exact time of arrival/departure time" disabled>
                            <div class="error_div"><span id="error_arrivalDepartureTime_${tripCount}"></span></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label for="extraInformation_${tripCount}">Extra Information / Train Timings</label>
                            <textarea id="extraInformation_${tripCount}" name="extra_information_second[]" class="form-control" rows="3" placeholder="Please enter extra information OR Train Details"></textarea>
                            <div class="error_div"><span id="error_extraInformation_${tripCount}"></span></div>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <div id="errorMessage_${tripCount}" class="alert alert-danger" style="display:none;"></div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        $('#additionalTrips').append(tripHtml);
        initSelect2($(`#paymentType_${tripCount}, #pickupLocation_${tripCount}, #dropoffLocation_${tripCount}, #pickupHotel_${tripCount}, #dropoffHotel_${tripCount}, #carType_${tripCount}_1, #airlineName_${tripCount}`));
        initDateAndTimePickers(tripCount);
        loadPickupLocations(tripCount);
        loadCars(tripCount);
        loadFlightCompanies(tripCount);
        updateGrandTotal();
    }

    function removeTrip(tripId) {
        $(`#trip_${tripId}`).remove();
        updateGrandTotal();
    }

    $(document).ready(function() {
        initSelect2($('select.select2'));
        initDateAndTimePickers();
        loadPickupLocations();
        loadCars();
        loadAgents();
        loadVisaTypes();
        loadFlightCompanies(null, <?php echo json_encode($booking['airline_company_id'] ?? ''); ?>);

        <?php foreach ($child_bookings as $index => $child) { ?>
            toggleFlightTrainFields(<?php echo $index + 1; ?>);
            loadPickupLocations(<?php echo $index + 1; ?>);
            loadCars(<?php echo $index + 1; ?>);
            loadFlightCompanies(<?php echo $index + 1; ?>, <?php echo json_encode($child['airline_company_id'] ?? ''); ?>);
            updateTotalPassengers(<?php echo $index + 1; ?>);
        <?php } ?>

        $('#sameAsContact').on('change', function() {
            if ($(this).is(':checked')) {
                $('#guestWhatsappNo').val($('#guestContactNo').val());
            } else {
                $('#guestWhatsappNo').val('');
            }
        });

        $(document).on('change', '#guestContactNo', function() {
            if ($('#sameAsContact').is(':checked')) {
                $('#guestWhatsappNo').val($(this).val());
            }
        });

        $(document).on('change', '[id^=paymentType]', function() {
            const tripId = $(this).attr('id').split('_')[1] || null;
            const cashField = tripId ? `#cashAmountField_${tripId}` : '#cashAmountField';
            if ($(this).val() === 'cash') {
                $(cashField).show();
                $(`${cashField} input`).prop('required', true);
            } else {
                $(cashField).hide();
                $(`${cashField} input`).prop('required', false).val('');
            }
        });

        $(document).on('change', '[id^=pickupLocation]', function() {
            const tripId = $(this).attr('id').split('_')[1] || null;
            const pickupId = $(this).val();
            const dropoffSelector = tripId ? `#dropoffLocation_${tripId}` : '#dropoffLocation';
            const pickupHotelSelector = tripId ? `#pickupHotel_${tripId}` : '#pickupHotel';
            loadDropoffLocations(pickupId, tripId);
            if (pickupId && pickupLocationsData[pickupId]?.type_id == HOTEL_TYPE_ID) {
                loadHotels(pickupId, pickupHotelSelector, true, tripId);
            } else {
                $(pickupHotelSelector).html('<option value="">No Need To Select Hotel</option>').prop('disabled', true).val('');
                initSelect2($(pickupHotelSelector));
            }
            toggleFlightTrainFields(tripId);
        });

        $(document).on('change', '[id^=dropoffLocation]', function() {
            const tripId = $(this).attr('id').split('_')[1] || null;
            const dropoffId = $(this).val();
            const dropoffHotelSelector = tripId ? `#dropoffHotel_${tripId}` : '#dropoffHotel';
            if (dropoffId && dropoffLocationsData[dropoffId]?.type_id == HOTEL_TYPE_ID) {
                loadHotels(dropoffId, dropoffHotelSelector, false, tripId);
            } else {
                $(dropoffHotelSelector).html('<option value="">No Need To Select Hotel</option>').prop('disabled', true).val('');
                initSelect2($(dropoffHotelSelector));
            }
            toggleFlightTrainFields(tripId);
        });

        $(document).on('change', '[id^=carType]', function() {
            const idParts = $(this).attr('id').split('_');
            const tripId = idParts[1] || null;
            const vehicleIndex = idParts[2];
            const carId = $(this).val();
            const fareInput = tripId ? `#vehicleFare_${tripId}_${vehicleIndex}` : `#vehicleFare_0_${vehicleIndex}`;
            if (carId && carsData[carId]) {
                $(fareInput).val(carsData[carId].price);
            } else {
                $(fareInput).val('');
            }
            updateTotalPassengers(tripId);
            updateGrandTotal();
        });

        $(document).on('input', '.input-passenger-cls, .input-passenger-cls-second', function() {
            const tripId = $(this).attr('id').split('_')[1] || null;
            updateTotalPassengers(tripId);
        });

        $('#bookingForm').validate({
            rules: {
                bookedBy: { required: true },
                guest_name: { required: true },
                guest_contact_no: { required: true, minlength: 10, maxlength: 15 },
                guest_whatsapp_no: { minlength: 10, maxlength: 15 },
                visaType: { required: true },
                payment_type: { required: true },
                cash_amount: { required: function(element) { return $('#paymentType').val() === 'cash'; } },
                pickup_location: { required: true },
                dropoff_location: { required: true },
                pickup_date: { required: true },
                pickup_time: { required: true },
                'vehicle[]': { required: true },
                noOfAdults: { required: true, min: 1 },
                noOfChilds: { min: 0 },
                noOfInfants: { min: 0 },
                airlineName: {
                    required: function() {
                        const pickupId = $('#pickupLocation').val();
                        const dropoffId = $('#dropoffLocation').val();
                        return pickupId && dropoffId && (
                            pickupLocationsData[pickupId]?.type_id == AIRPORT_TYPE_ID ||
                            dropoffLocationsData[dropoffId]?.type_id == AIRPORT_TYPE_ID
                        );
                    }
                },
                'payment_type_second[]': { required: true },
                'cash_amount_second[]': { required: function(element) { return $(`#paymentType_${element.name.match(/\d+/)}`).val() === 'cash'; } },
                'pickup_location_second[]': { required: true },
                'dropoff_location_second[]': { required: true },
                'pickup_date_second[]': { required: true },
                'pickup_time_second[]': { required: true },
                'noOfAdults_second[]': { required: true, min: 1 },
                'no_of_childs_second[]': { min: 0 },
                'no_of_infants_second[]': { min: 0 },
                'airlineName_second[]': {
                    required: function(element) {
                        const index = element.name.match(/\d+/);
                        const pickupId = $(`#pickupLocation_${index}`).val();
                        const dropoffId = $(`#dropoffLocation_${index}`).val();
                        return pickupId && dropoffId && (
                            pickupLocationsData[pickupId]?.type_id == AIRPORT_TYPE_ID ||
                            dropoffLocationsData[dropoffId]?.type_id == AIRPORT_TYPE_ID
                        );
                    }
                }
            },
            messages: {
                bookedBy: "Please select an agent.",
                guest_name: "Please enter guest name.",
                guest_contact_no: "Please enter a valid contact number (10-15 digits).",
                guest_whatsapp_no: "Please enter a valid WhatsApp number (10-15 digits).",
                visaType: "Please select a visa type.",
                payment_type: "Please select a payment type.",
                cash_amount: "Please enter the cash amount.",
                pickup_location: "Please select a pickup location.",
                dropoff_location: "Please select a dropoff location.",
                pickup_date: "Please select a pickup date.",
                pickup_time: "Please select a pickup time.",
                'vehicle[]': "Please select a car type.",
                noOfAdults: "Please enter at least 1 adult.",
                noOfChilds: "Please enter a valid number of children.",
                noOfInfants: "Please enter a valid number of infants.",
                airlineName: "Please select an airline for airport transfers.",
                'payment_type_second[]': "Please select a payment type for additional trip.",
                'cash_amount_second[]': "Please enter the cash amount for additional trip.",
                'pickup_location_second[]': "Please select a pickup location for additional trip.",
                'dropoff_location_second[]': "Please select a dropoff location for additional trip.",
                'pickup_date_second[]': "Please select a pickup date for additional trip.",
                'pickup_time_second[]': "Please select a pickup time for additional trip.",
                'noOfAdults_second[]': "Please enter at least 1 adult for additional trip.",
                'no_of_childs_second[]': "Please enter a valid number of children for additional trip.",
                'no_of_infants_second[]': "Please enter a valid number of infants for additional trip.",
                'airlineName_second[]': "Please select an airline for additional trip airport transfers."
            },
            errorPlacement: function(error, element) {
                const errorId = element.attr('id');
                $(`#error_${errorId}`).html(error);
            },
            submitHandler: function(form) {
                let isValid = true;
                $('[id^=carType]').each(function() {
                    const idParts = $(this).attr('id').split('_');
                    const tripId = idParts[1] || null;
                    const totalPassengers = parseInt(tripId ? $(`#totalPassengers_${tripId}`).val() : $('#totalPassengers').val()) || 0;
                    const carId = $(this).val();
                    if (carId && carsData[carId] && totalPassengers > carsData[carId].capacity) {
                        $(`#error_${$(this).attr('id')}`).text(`Total passengers (${totalPassengers}) exceed car capacity (${carsData[carId].capacity}).`);
                        isValid = false;
                    }
                });
                if (isValid) {
                    form.submit();
                } else {
                    toastr.error('Please correct the errors in the form.');
                }
            }
        });

        updateGrandTotal();
    });
</script>