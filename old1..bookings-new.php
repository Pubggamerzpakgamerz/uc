<?php
// bookings-new.php (Consolidated Version)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include_once __DIR__ . '/../config/settings.php';
include_once __DIR__ . '/../config/db.php';
include_once __DIR__ . '/../includes/helpers.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['agent_id'])) {
    header('Location: login.php');
    exit;
}

// User role specific information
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

// FORM SUBMISSION HANDLING LOGIC
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error_message'] = "Invalid CSRF token.";
        header("Location: bookings-new.php");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Main booking data
        $guest_name = htmlspecialchars(trim($_POST['guest_name'] ?? ''));
        $guest_contact_no = htmlspecialchars(trim($_POST['guest_contact_no'] ?? ''));
        $guest_whatsapp_no = htmlspecialchars(trim($_POST['guest_whatsapp_no'] ?? ''));
        $pickup_date = !empty($_POST['pickup_date']) ? date('Y-m-d', strtotime($_POST['pickup_date'])) : null;
        $pickup_time = !empty($_POST['pickup_time']) ? $_POST['pickup_time'] : null;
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
        $arrival_departure_date = !empty($_POST['arrival_departure_date']) ? date('Y-m-d', strtotime($_POST['arrival_departure_date'])) : null;
        $arrival_departure_time = !empty($_POST['arrival_departure_time']) ? $_POST['arrival_departure_time'] : null;
        $extra_information = htmlspecialchars(trim($_POST['extra_information'] ?? ''));
        $grand_total = is_numeric($_POST['grand_total'] ?? '') ? max(0, (float)$_POST['grand_total']) : 0.00;
        $car_type_id = filter_var($_POST['vehicle'][0] ?? '', FILTER_VALIDATE_INT) ?: null;
        $trip_fare = is_numeric($_POST['vehicle_fare'][0] ?? '') ? max(0, (float)$_POST['vehicle_fare'][0]) : 0.00;

        // Validation for main booking
        if (empty($guest_name) || empty($guest_contact_no) || empty($pickup_date) || empty($pickup_time) || empty($pickup_location_id) || empty($drop_location_id) || empty($car_type_id) || $no_of_adults < 1 || $trip_fare == 0.00) {
            throw new Exception("Please fill all required booking fields (Guest Name, Contact No, Pickup Date, Pickup Time, Pickup Location, Dropoff Location, Car Type, at least one adult, and valid trip fare).");
        }

        // Fetch location names with fallback
        $pickup_location_text = '';
        if ($pickup_location_id) {
            $stmtLoc = $pdo->prepare("SELECT name FROM pickup_locations WHERE id = ?");
            $stmtLoc->execute([$pickup_location_id]);
            $pickup_location_text = $stmtLoc->fetchColumn() ?: "Pickup Location ID $pickup_location_id";
        }

        $drop_location_text = '';
        if ($drop_location_id) {
            $stmtLoc = $pdo->prepare("SELECT name FROM drop_locations WHERE id = ?");
            $stmtLoc->execute([$drop_location_id]);
            $drop_location_text = $stmtLoc->fetchColumn() ?: "Drop Location ID $drop_location_id";
        }

        // Log form data for debugging
        error_log("Main Booking Data: " . json_encode([
            'booking_id' => null,
            'guest_name' => $guest_name,
            'guest_contact_no' => $guest_contact_no,
            'guest_whatsapp_no' => $guest_whatsapp_no,
            'pickup_date' => $pickup_date,
            'pickup_time' => $pickup_time,
            'pickup_location_id' => $pickup_location_id,
            'pickup_location_text' => $pickup_location_text,
            'drop_location_id' => $drop_location_id,
            'drop_location_text' => $drop_location_text,
            'pickup_hotel_id' => $pickup_hotel_id,
            'drop_hotel_id' => $drop_hotel_id,
            'airline_company_id' => $airline_company_id,
            'flight_number' => $flight_number,
            'flight_details' => $flight_details,
            'arrival_departure_date' => $arrival_departure_date,
            'arrival_departure_time' => $arrival_departure_time,
            'car_type_id' => $car_type_id,
            'trip_fare' => $trip_fare,
            'grand_total' => $grand_total
        ]));

        // Insert main booking
        $customer_id = null;
        $booked_by = isset($_SESSION['admin_id']) ? 'admin' : (isset($_SESSION['agent_id']) ? 'agent' : 'unknown');
        $booked_by_user_id = $_SESSION['admin_id'] ?? $_SESSION['agent_id'] ?? 0;
        $booking_type = 'parent';

        // Generate numeric booking_id
        $stmt = $pdo->query("SELECT MAX(CAST(booking_id AS UNSIGNED)) as max_id FROM bookings WHERE booking_id REGEXP '^[0-9]+$'");
        $max_id = $stmt->fetchColumn();
        $booking_id = sprintf('%05d', ($max_id ? $max_id + 1 : 1));

        // Ensure uniqueness
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE booking_id = ?");
        $stmt_check->execute([$booking_id]);
        while ($stmt_check->fetchColumn() > 0) {
            $max_id++;
            $booking_id = sprintf('%05d', $max_id + 1);
            $stmt_check->execute([$booking_id]);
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
            ':parent_booking_id' => null,
            ':booking_id' => $booking_id,
            ':booking_type' => $booking_type,
            ':customer_id' => $customer_id,
            ':booked_by_agent_id' => $booked_by_agent_id,
            ':pickup_date' => $pickup_date,
            ':pickup_time' => $pickup_time,
            ':status' => 'pending',
            ':pickup_location_text' => $pickup_location_text,
            ':pickup_location_id' => $pickup_location_id,
            ':drop_location_text' => $drop_location_text,
            ':drop_location_id' => $drop_location_id,
            ':booked_by' => $booked_by,
            ':booked_by_user_id' => $booked_by_user_id,
            ':guest_name' => $guest_name,
            ':guest_contact_no' => $guest_contact_no,
            ':guest_whatsapp_no' => $guest_whatsapp_no,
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
            ':grand_total' => $grand_total
        ]);

        $parent_id = $pdo->lastInsertId();

        // Handle additional trips
        $child_counter = 1;
        if (!empty($_POST['pickup_location_second'])) {
            foreach ($_POST['pickup_location_second'] as $index => $pickup_location_second) {
                $child_booking_id = sprintf('%05d', (int)$booking_id + $child_counter);
                $stmt_check->execute([$child_booking_id]);
                while ($stmt_check->fetchColumn() > 0) {
                    $child_counter++;
                    $child_booking_id = sprintf('%05d', (int)$booking_id + $child_counter);
                    $stmt_check->execute([$child_booking_id]);
                }
                $child_counter++;

                $child_pickup_date = !empty($_POST['pickup_date_second'][$index]) ? date('Y-m-d', strtotime($_POST['pickup_date_second'][$index])) : null;
                $child_pickup_time = !empty($_POST['pickup_time_second'][$index]) ? $_POST['pickup_time_second'][$index] : null;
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

                // Validation for child booking
                if (empty($child_pickup_date) || empty($child_pickup_time) || empty($child_pickup_location_id) || empty($child_drop_location_id) || empty($child_car_type_id) || $child_no_of_adults < 1 || $child_trip_fare == 0.00) {
                    throw new Exception("Please fill all required fields for additional trip " . ($index + 1) . " (Pickup Date, Pickup Time, Pickup Location, Dropoff Location, Car Type, at least one adult, and valid trip fare).");
                }

                // Fetch location names for child booking
                $child_pickup_location_text = '';
                if ($child_pickup_location_id) {
                    $stmtLoc = $pdo->prepare("SELECT name FROM pickup_locations WHERE id = ?");
                    $stmtLoc->execute([$child_pickup_location_id]);
                    $child_pickup_location_text = $stmtLoc->fetchColumn() ?: "Pickup Location ID $child_pickup_location_id";
                }

                $child_drop_location_text = '';
                if ($child_drop_location_id) {
                    $stmtLoc = $pdo->prepare("SELECT name FROM drop_locations WHERE id = ?");
                    $stmtLoc->execute([$child_drop_location_id]);
                    $child_drop_location_text = $stmtLoc->fetchColumn() ?: "Drop Location ID $child_drop_location_id";
                }

                // Log child booking data
                error_log("Child Booking Data (Trip $child_counter): " . json_encode([
                    'booking_id' => $child_booking_id,
                    'parent_booking_id' => $parent_id,
                    'pickup_location_id' => $child_pickup_location_id,
                    'pickup_location_text' => $child_pickup_location_text,
                    'drop_location_id' => $child_drop_location_id,
                    'drop_location_text' => $child_drop_location_text,
                    'pickup_hotel_id' => $child_pickup_hotel_id,
                    'drop_hotel_id' => $child_drop_hotel_id,
                    'airline_company_id' => $child_airline_company_id,
                    'flight_number' => $child_flight_number,
                    'flight_details' => $child_flight_details,
                    'arrival_departure_date' => $child_arrival_departure_date,
                    'arrival_departure_time' => $child_arrival_departure_time,
                    'car_type_id' => $child_car_type_id,
                    'trip_fare' => $child_trip_fare
                ]));

                // Insert child booking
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
                    ':parent_booking_id' => $parent_id,
                    ':booking_id' => $child_booking_id,
                    ':booking_type' => 'child',
                    ':customer_id' => $customer_id,
                    ':booked_by_agent_id' => $booked_by_agent_id,
                    ':pickup_date' => $child_pickup_date,
                    ':pickup_time' => $child_pickup_time,
                    ':status' => 'pending',
                    ':pickup_location_text' => $child_pickup_location_text,
                    ':pickup_location_id' => $child_pickup_location_id,
                    ':drop_location_text' => $child_drop_location_text,
                    ':drop_location_id' => $child_drop_location_id,
                    ':booked_by' => $booked_by,
                    ':booked_by_user_id' => $booked_by_user_id,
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
        $_SESSION['success_message'] = "Booking #$booking_id successfully created!";
        // Ensure output is flushed before redirect
        flush();
        header("Location: bookings-new.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = $e->getMessage();
        header("Location: bookings-new.php");
        exit;
    }
}

// HTML ke liye variables
$logoPath = $settings['default_logo'] ?? 'assets/images/default-logo.png';
if (isset($settings['company_logo']) && !empty($settings['company_logo'])) {
    $logoPath = '../' . $settings['company_logo'];
}

$pageName = basename($_SERVER['PHP_SELF'], ".php");
$customTitles = [
    'index' => 'Home',
    'bookings-all' => 'Bookings',
    'dashboard' => 'Dashboard',
    'bookings-new' => 'New Booking',
];
$pageTitle = $customTitles[$pageName] ?? ucwords(str_replace('-', ' ', $pageName));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>UMRAHCAR - <?php echo $pageTitle; ?></title>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    
    <style>
    :root {
        --primary: #333333;
        --accent: #d4af37;
        --light-bg: #f8f9fc;
        --shadow: rgba(0, 0, 0, 0.15);
        --header-bg: linear-gradient(135deg, #333333, #4a4a4a);
        --button-hover: #555555;
        --input-glow: rgba(212, 175, 55, 0.4);
        --success: #28a745;
        --warning: #ffc107;
    }

    body, html {
        overflow-x: hidden;
        overflow-y: auto;
        scroll-behavior: smooth;
        font-size: 14px;
        font-family: 'Poppins', sans-serif;
        visibility: hidden;
    }

    body.loaded {
        visibility: visible;
    }

    #wrapper {
        overflow: hidden;
    }

    .admin-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 240px;
        height: 100vh;
        background: var(--header-bg);
        color: #ffffff;
        z-index: 1030;
        transition: width 0.3s ease-in-out, transform 0.3s ease;
        box-shadow: 5px 0 15px var(--shadow);
        transform: perspective(1000px) rotateY(0deg);
    }

    .admin-sidebar.toggled {
        width: 90px;
        transform: perspective(1000px) rotateY(5deg);
    }

    .admin-sidebar .nav-link {
        transition: all 0.3s ease;
        border-radius: 6px;
        margin: 4px 8px;
        font-size: 13px;
        color: #ffffff;
        display: block;
    }

    .admin-sidebar .nav-link:hover {
        background: rgba(212, 175, 55, 0.1);
        transform: translateY(-2px) scale(1.02);
        box-shadow: 0 3px 6px var(--shadow);
    }

    .admin-main-content {
        margin-left: 240px;
        width: calc(100% - 240px);
        min-height: 100vh;
        background-color: var(--light-bg);
        transition: margin-left 0.3s ease-in-out, width 0.3s ease-in-out;
        padding: 15px;
        overflow-y: auto;
        scroll-behavior: smooth;
        display: block;
    }

    .admin-sidebar.toggled ~ .admin-main-content {
        margin-left: 90px;
        width: calc(100% - 90px);
    }

    @media (max-width: 768px) {
        .admin-sidebar {
            width: 0;
            overflow: hidden;
            transform: perspective(1000px) rotateY(10deg);
        }
        .admin-sidebar.toggled {
            width: 240px;
            transform: perspective(1000px) rotateY(0deg);
        }
        .admin-main-content {
            margin-left: 0;
            width: 100%;
            padding: 10px;
        }
        .admin-sidebar.toggled ~ .admin-main-content {
            margin-left: 240px;
            width: calc(100% - 240px);
        }
    }

   .card {
    width: 100%;
    max-width: 1000px;
    margin: 15px auto;
    border: none;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 6px 18px var(--shadow);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    transform: perspective(1000px) translateZ(0);
    backface-visibility: hidden; /* Prevents blur on transform */
    display: block;
}

.card:hover {
    transform: perspective(1000px) translateZ(8px);
    box-shadow: 0 10px 24px var(--shadow);
    backface-visibility: hidden; /* Ensures no blur on hover */
}

.card-header, .card-body {
    backface-visibility: hidden; /* Prevents text blur */
    -webkit-font-smoothing: antialiased; /* Improves font rendering */
    -moz-osx-font-smoothing: grayscale;
}

    .card-header small {
        color: #007bff !important;
        background-color: transparent;
        font-size: 12px;
    }

    .card-body {
        padding: 15px;
        display: block;
    }

    .form-group {
        margin-bottom: 1rem;
        position: relative;
        display: block;
    }

    .form-control,
    .select2-container--default .select2-selection--single {
        border: 1px solid #ddd;
        border-radius: 6px;
        padding: 8px;
        height: 36px;
        font-size: 13px;
        transition: all 0.3s ease;
        background: #f9f9f9;
        box-shadow: inset 0 1px 3px var(--shadow);
        display: block;
    }

    .form-control:focus,
    .select2-container--default .select2-selection--single:focus {
        border-color: var(--accent);
        box-shadow: 0 0 8px var(--input-glow);
        transform: translateY(-1px);
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
        padding: 0 10px;
        font-size: 13px;
        display: flex;
        align-items: center;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
        width: 20px;
        display: flex;
        align-items: center;
    }

    .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow {
        transform: rotate(180deg);
    }

    .form-control textarea {
        height: 80px;
        resize: vertical;
        display: block;
    }

    label {
        font-size: 12px;
        font-weight: 500;
        margin-bottom: 5px;
        color: var(--primary);
        display: block;
    }

    .btn {
        border-radius: 6px;
        padding: 8px 16px;
        font-size: 13px;
        transition: all 0.3s ease;
        box-shadow: 0 3px 8px var(--shadow);
        transform: translateY(0);
        display: inline-block;
    }

    .btn-primary {
        background: var(--header-bg);
        border: none;
        color: var(--accent);
    }

    .btn-primary:hover {
        background: var(--button-hover);
        transform: translateY(-2px);
        box-shadow: 0 5px 12px var(--shadow);
    }

    .btn-success {
        background: linear-gradient(135deg, #28a745, #1e7e34);
        border: none;
        color: #ffffff;
    }

    .btn-success:hover {
        background: linear-gradient(135deg, #218838, #1a6d2c);
        transform: translateY(-2px);
        box-shadow: 0 5px 12px var(--shadow);
    }

    .btn-warning {
        background: linear-gradient(135deg, #ffc107, #e0a800);
        border: none;
        color: #333333;
        font-size: 12px;
        padding: 6px 12px;
    }

    .btn-warning:hover {
        background: linear-gradient(135deg, #e0a800, #c69500);
        transform: translateY(-2px);
        box-shadow: 0 5px 12px var(--shadow);
    }

    .btn:active {
        transform: translateY(1px);
        box-shadow: 0 2px 4px var(--shadow);
    }

    .error_div {
        color: #dc3545;
        font-size: 11px;
        font-weight: bold;
        margin-top: 4px;
        transition: opacity 0.3s ease;
        display: block;
    }

    .is-invalid {
        border-color: #dc3545 !important;
        box-shadow: 0 0 8px rgba(220, 53, 69, 0.3) !important;
    }

    .loader1 {
        position: fixed;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        z-index: 9999;
        background: url('assets/plugins/css/images/umrahcar.png') 50% 50% no-repeat rgba(249, 249, 249, 0.9);
        display: none;
        backdrop-filter: blur(5px);
    }

    .topbar {
        background: #ffffff;
        box-shadow: 0 3px 10px var(--shadow);
        padding: 8px 15px;
        border-radius: 0 0 12px 12px;
        position: fixed;
        top: 0;
        left: 240px;
        width: calc(100% - 240px);
        z-index: 1020;
        display: flex;
        align-items: center;
        transition: left 0.3s ease-in-out, width 0.3s ease-in-out;
    }

    .admin-sidebar.toggled ~ .topbar {
        left: 90px;
        width: calc(100% - 90px);
    }

    @media (max-width: 768px) {
        .topbar {
            left: 0;
            width: 100%;
            padding: 8px 10px;
        }
    }

    .topbar img {
        max-height: 40px;
        margin-right: 10px;
    }

    .topbar .fw-bold {
        font-size: 18px;
        color: var(--accent);
        margin: 0;
    }

    .container-fluid h2 {
        margin-top: 70px;
        font-size: 24px;
        color: var(--primary);
        margin-bottom: 20px;
    }

    .alert {
        border-radius: 6px;
        box-shadow: 0 3px 10px var(--shadow);
        transition: all 0.3s ease;
        font-size: 13px;
        padding: 8px 15px;
        display: block;
    }

    .alert:hover {
        transform: translateY(-1px);
    }

    .trip_fee.clr_success {
        border-color: var(--success);
        box-shadow: 0 0 8px rgba(40, 167, 69, 0.3);
        font-weight: bold;
        background: linear-gradient(135deg, #f0fff4, #e6fffa);
    }

    .form-group.text-center .form-control {
        max-width: 160px;
        margin: 0 auto;
        padding: 8px;
        font-size: 13px;
    }

    .form-group.text-center .error_div {
        text-align: center;
    }

    .form-group.text-center label {
        display: block;
        margin-bottom: 5px;
        font-size: 12px;
    }

    @media (max-width: 768px) {
        .form-group.text-center .form-control {
            max-width: 100%;
            min-width: 120px;
        }
        .form-group {
            margin-bottom: 0.8rem;
        }
        .card-body {
            padding: 10px;
        }
        .btn {
            padding: 6px 12px;
            font-size: 12px;
        }
        .container-fluid h2 {
            margin-top: 60px;
        }
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        align-items: center !important;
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
                        <img src="<?= htmlspecialchars($logoPath); ?>" alt="Logo" style="height: 40px;">
                        <div class="fw-bold text-primary">📊 Dashboard</div>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-light d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?= htmlspecialchars($userLogo); ?>" alt="User" style="width: 35px; height: 35px; border-radius: 50%; object-fit: cover;">
                            <span class="fw-semibold"><?= htmlspecialchars($userName); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">👤 Profile</a></li>
                            <li><a class="dropdown-item" href="logout.php">🔒 Logout</a></li>
                        </ul>
                    </div>
                </nav>
                <div class="container-fluid">
                    <?php
                    if (isset($_SESSION['success_message'])) {
                        echo '<div class="alert alert-success alert-dismissible fade show text-center" role="alert" id="successAlert">';
                        echo htmlspecialchars($_SESSION['success_message']);
                        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                        echo '</div>';
                        unset($_SESSION['success_message']);
                        error_log("Alert Displayed: " . $_SESSION['success_message']);
                    }
                    if (isset($_SESSION['error_message'])) {
                        echo '<div class="alert alert-danger alert-dismissible fade show text-center" role="alert">';
                        echo htmlspecialchars($_SESSION['error_message']);
                        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                        echo '</div>';
                        unset($_SESSION['error_message']);
                    }
                    ?>
                    <h2 class="h3 mb-4 text-gray-800">New Booking Form</h2>
                    <form id="bookingForm" action="bookings-new.php" method="POST">
                        <input type="hidden" name="csrf_token" id="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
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
                                        </select>
                                        <div class="error_div"><span id="error_bookedBy"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="guestName">Guest Name <span class="text-danger">*</span></label>
                                        <input type="text" id="guestName" name="guest_name" class="form-control" required placeholder="Enter Guest Name">
                                        <div class="error_div"><span id="error_guestName"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="guestContactNo">Guest Contact No <span class="text-danger">*</span></label>
                                        <input type="text" id="guestContactNo" name="guest_contact_no" class="form-control" required placeholder="Enter Contact Number" pattern="\d{10,15}">
                                        <div class="error_div"><span id="error_guestContactNo"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="guestWhatsappNo">Guest Whatsapp No</label>
                                        <div class="input-group">
                                            <input type="text" id="guestWhatsappNo" name="guest_whatsapp_no" class="form-control" placeholder="Enter Whatsapp Number" pattern="\d{10,15}">
                                            <div class="input-group-append input-group-text">
                                                <input type="checkbox" id="sameAsContact" aria-label="Same as Contact Number">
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
                                            <option value="credit">Credit</option>
                                            <option value="cash">Cash</option>
                                        </select>
                                        <div class="error_div"><span id="error_paymentType"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3" id="cashAmountField" style="display:none;">
                                        <label for="cashAmount">Cash Received from Guest <span class="text-danger">*</span></label>
                                        <input type="number" id="cashAmount" name="cash_amount" class="form-control" placeholder="Enter Cash Amount" min="0" step="0.01">
                                        <div class="error_div"><span id="error_cashAmount"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="pickupLocation">Pickup Location <span class="text-danger">*</span></label>
                                        <select id="pickupLocation" name="pickup_location" class="form-control select2" required>
                                            <option value="">Select Pickup Location</option>
                                        </select>
                                        <div class="error_div"><span id="error_pickupLocation"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="dropoffLocation">Dropoff Location <span class="text-danger">*</span></label>
                                        <select id="dropoffLocation" name="dropoff_location" class="form-control select2" required>
                                            <option value="">Select Dropoff Location</option>
                                        </select>
                                        <div class="error_div"><span id="error_dropoffLocation"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="pickupHotel">Pickup Hotel</label>
                                        <select id="pickupHotel" name="pickup_hotel_id" class="form-control select2">
                                            <option value="">No Need To Select Hotel</option>
                                        </select>
                                        <div class="error_div"><span id="error_pickupHotel"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="dropoffHotel">Dropoff Hotel</label>
                                        <select id="dropoffHotel" name="dropoff_hotel_id" class="form-control select2">
                                            <option value="">No Need To Select Hotel</option>
                                        </select>
                                        <div class="error_div"><span id="error_dropoffHotel"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="pickupDate">Pickup Date <span class="text-danger">*</span></label>
                                        <input type="text" id="pickupDate" name="pickup_date" class="form-control datepicker" placeholder="Choose Pickup Date" required readonly>
                                        <div class="error_div"><span id="error_pickupDate"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="pickupTime">Pickup Time <span class="text-danger">*</span></label>
                                        <input type="text" id="pickupTime" name="pickup_time" class="form-control timepicker" placeholder="Choose Pickup Time (HH:MM)" required>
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
                                        </select>
                                        <input type="number" id="vehicleFare_0_1" name="vehicle_fare[]" class="form-control" value="0" style="display:none;">
                                        <div class="error_div"><span id="error_carType_0_1"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3 form-group mb-3">
                                        <label for="noOfAdults">No Of Adults <span class="text-danger">*</span></label>
                                        <input type="number" id="noOfAdults" name="noOfAdults" class="form-control input-passenger-cls" value="0" min="0" required>
                                        <div class="error_div"><span id="error_noOfAdults"></span></div>
                                    </div>
                                    <div class="col-md-3 form-group mb-3">
                                        <label for="noOfChilds">No Of Childs</label>
                                        <input type="number" id="noOfChilds" name="noOfChilds" class="form-control input-passenger-cls" value="0" min="0">
                                        <div class="error_div"><span id="error_noOfChilds"></span></div>
                                    </div>
                                    <div class="col-md-3 form-group mb-3">
                                        <label for="noOfInfants">No Of Infants</label>
                                        <input type="number" id="noOfInfants" name="noOfInfants" class="form-control input-passenger-cls" value="0" min="0">
                                        <div class="error_div"><span id="error_noOfInfants"></span></div>
                                    </div>
                                    <div class="col-md-3 form-group mb-3">
                                        <label for="totalPassengers">Total No Of Passengers</label>
                                        <input type="text" id="totalPassengers" name="total_passengers" class="form-control" value="0" readonly>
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
                                        <select id="airlineName" name="airlineName" class="form-control select2">
                                            <option value="">Please Choose</option>
                                        </select>
                                        <div class="error_div"><span id="error_airlineName"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="flightDetails">Flight Details (e.g., JED/LHR)</label>
                                        <input type="text" id="flightDetails" name="flight_details" class="form-control" placeholder="Please enter flight details">
                                        <div class="error_div"><span id="error_flightDetails"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="flightNumber">Flight Number</label>
                                        <input type="text" id="flightNumber" name="flight_number" class="form-control" placeholder="Please enter flight number">
                                        <div class="error_div"><span id="error_flightNumber"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="arrivalDepartureDate">Arrival/Departure Date</label>
                                        <input type="text" id="arrivalDepartureDate" name="arrival_departure_date" class="form-control datepicker" placeholder="Please choose exact date of arrival/departure date" readonly>
                                        <div class="error_div"><span id="error_arrivalDepartureDate"></span></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-3 flight-train-field">
                                        <label for="arrivalDepartureTime">Arrival/Departure Time</label>
                                        <input type="text" id="arrivalDepartureTime" name="arrival_departure_time" class="form-control timepicker" placeholder="Please choose exact time of arrival/departure time">
                                        <div class="error_div"><span id="error_arrivalDepartureTime"></span></div>
                                    </div>
                                    <div class="col-md-6 form-group mb-3">
                                        <label for="extraInformation">Extra Information / Train Timings</label>
                                        <textarea id="extraInformation" name="extra_information" class="form-control" rows="3" placeholder="Please enter extra information OR Train Details"></textarea>
                                        <div class="error_div"><span id="error_extraInformation"></span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="additionalTrips"></div>
                        <div class="card shadow mb-4">
                            <div class="card-body">
                                <div class="row justify-content-center">
                                    <div class="col-md-6 form-group mb-3 text-center">
                                        <label for="grand_total">Grand Total</label>
                                        <input type="number" id="grand_total" name="grand_total" class="form-control trip_fee clr_success" value="0" readonly>
                                        <div class="error_div"><span id="error_grand_total"></span></div>
                                    </div>
                                </div>
                                <div class="row justify-content-center">
                                    <div class="col-md-6 form-group mb-3 d-flex justify-content-center gap-3">
                                        <button type="button" class="btn btn-primary" onclick="addTrip()">Add Trip</button>
                                        <button type="submit" class="btn btn-success" id="submitBookingBtn">Submit Booking</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <footer class="sticky-footer bg-white">
                    <div class="container my-auto">
                        <div class="copyright text-center my-auto">
                            <span>Copyright &copy; Your Website 2024</span>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
        <a class="scroll-to-top rounded" href="#page-top">
            <i class="fas fa-angle-up"></i>
        </a>

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="/assets/js/jquery.easing.min.js"></script>
        <script src="/assets/js/sb-admin-2.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
        <script>
    window.addEventListener('load', function() {
        document.body.classList.add('loaded');
    });
</script>
        <script src="bookings-new.js"></script>
    </body>
</html>