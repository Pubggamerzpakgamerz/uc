<?php
// process-booking.php
// Saare includes yahin par honge: settings.php, db.php, helpers.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/../config/settings.php';
include_once __DIR__ . '/../config/db.php';
include_once __DIR__ . '/../includes/helpers.php'; // For any helper functions

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.', 'booking_id' => null, 'errors' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Data Receive Karein
    $data = $_POST; // Ya file_get_contents("php://input") agar JSON bhej rahe hain

    // Debugging (Remove in production)
    error_log("Received data: " . print_r($data, true));

    // Input Validation (Bohat Zaroori!)
    // Har field ko validate karein, SQL injection se bachne ke liye prepare statements use karein
    // Misaal ke taur par:
    // $customer_id = filter_var($data['customer_id'], FILTER_VALIDATE_INT);
    // if (!$customer_id) { $response['errors'][] = "Invalid Customer ID"; }
    // ... baaki fields ke liye bhi validation ...

    if (!empty($response['errors'])) {
        $response['message'] = "Validation errors: " . implode(", ", $response['errors']);
        echo json_encode($response);
        exit();
    }

    // Database Transaction Shuru Karein
    // Agar koi bhi booking save na ho saki, toh saari bookings rollback ho jayengi
    $pdo->beginTransaction();

    try {
        $parent_booking_id = null; // Parent booking ki ID yahan store hogi

        // Har trip ko process karein (jo JavaScript se 'trips' array mein aayi hai)
        foreach ($data['trips'] as $index => $trip) {
            // Har trip ke data ko sanitize aur validate karein
            $pickup_location_id = filter_var($trip['pickup_location_id'], FILTER_VALIDATE_INT);
            $dropoff_location_id = filter_var($trip['dropoff_location_id'], FILTER_VALIDATE_INT);
            $car_type_id = filter_var($trip['car_type_id'], FILTER_VALIDATE_INT);
            $no_of_adults = filter_var($trip['no_of_adults'], FILTER_VALIDATE_INT);
            $no_of_childs = filter_var($trip['no_of_childs'], FILTER_VALIDATE_INT);
            $total_passengers = filter_var($trip['total_passengers'], FILTER_VALIDATE_INT);
            $trip_fare = filter_var($trip['trip_fare'], FILTER_VALIDATE_FLOAT);

            // Generate a unique booking_id for each trip
            // Aap apni logic yahan dal sakte hain, misaal ke taur par:
            $booking_id = 'BOOK' . strtoupper(uniqid());

            $booking_type = ($index == 0) ? 'parent' : 'child'; // Pehli trip parent, baaki child

            // SQL Query to Insert Booking
            $stmt = $pdo->prepare("INSERT INTO bookings (
                parent_booking_id, booking_id, booking_type, customer_id, booked_by_agent_id,
                pickup_location_id, dropoff_location_id, car_type_id, no_of_adults, no_of_childs,
                total_passengers, trip_fare,
                guest_name, guest_contact_no, guest_whatsapp_no, payment_type, cash_amount, visa_type_id,
                pickup_date, pickup_time, arrival_departure_date, arrival_departure_time,
                airline_company_id, flight_number, flight_details, extra_information,
                grand_total, booked_by, booked_by_user_id
                -- Add all other fields from your bookings table
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $parent_booking_id, // For child, this will be updated after parent is inserted
                $booking_id,
                $booking_type,
                $data['customer_id'], // Common field from parent form data
                $data['booked_by_agent_id'], // Common field
                $pickup_location_id,
                $dropoff_location_id,
                $car_type_id,
                $no_of_adults,
                $no_of_childs,
                $total_passengers,
                $trip_fare,
                $data['guest_name'], // Common field
                $data['guest_contact_no'], // Common field
                $data['guest_whatsapp_no'], // Common field
                $data['payment_type'], // Common field
                $data['cash_amount'], // Common field
                $data['visa_type_id'], // Common field
                // Date/Time/Flight/Extra info from current trip object (adapt field names from JS)
                $trip['pickup_date'], // Make sure these fields are in your JS tripData
                $trip['pickup_time'],
                $trip['arrival_departure_date'],
                $trip['arrival_departure_time'],
                $trip['airline_company_id'],
                $trip['flight_number'],
                $trip['flight_details'],
                $trip['extra_information'],
                $data['grand_total'], // Grand total from parent form data (usually set once)
                $_SESSION['admin_id'] ? 'admin' : 'agent', // Example: determine who booked
                $_SESSION['admin_id'] ?? $_SESSION['agent_id'], // User ID
                // ... baaki saare fields yahan aayenge ...
            ]);

            // Agar yeh parent booking hai, toh uski ID save kar lo
            if ($booking_type === 'parent') {
                $parent_booking_id = $pdo->lastInsertId();
                $response['booking_id'] = $booking_id; // Return the parent booking_id
                // Parent booking ko update karein uski apni ID ke saath (agar parent_booking_id field bhi ussi ke liye hai)
                $update_parent_stmt = $pdo->prepare("UPDATE bookings SET parent_booking_id = ? WHERE id = ?");
                $update_parent_stmt->execute([$parent_booking_id, $parent_booking_id]);
            }
            // Agar yeh child booking hai, toh iski parent_booking_id ko update karein
            else {
                $last_inserted_child_id = $pdo->lastInsertId();
                $update_child_stmt = $pdo->prepare("UPDATE bookings SET parent_booking_id = ? WHERE id = ?");
                $update_child_stmt->execute([$parent_booking_id, $last_inserted_child_id]);
            }
        }

        $pdo->commit(); // Sab kuch theek hai, changes save kar dein
        $response['success'] = true;
        $response['message'] = 'Booking(s) successfully created.';

    } catch (PDOException $e) {
        $pdo->rollBack(); // Error ho gaya, sab kuch wapas kar dein
        $response['message'] = 'Database error: ' . $e->getMessage();
        error_log("Booking save error: " . $e->getMessage()); // Error log mein save karein
    } catch (Exception $e) {
        $pdo->rollBack();
        $response['message'] = 'An application error occurred: ' . $e->getMessage();
        error_log("Booking application error: " . $e->getMessage());
    }
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
?>