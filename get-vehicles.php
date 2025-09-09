<?php
// PHP error reporting (sirf debugging ke liye, production par hata den)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Header set karein taake browser ko pata chale ke response JSON hai
header('Content-Type: application/json');

// ***** ZAROORI: Database connection file include karein *****
// Yeh path aapki get-vehicles.php file se 'config/db.php' tak ka hai.
// Agar get-vehicles.php '/admin/' mein hai aur db.php '/config/' mein hai,
// to yeh path sahi hai.
include_once __DIR__ . '/../config/db.php'; 

$vehicles = []; // Default empty array agar koi error ya records na milen

try {
    // Yaqeen karein ke $pdo variable yahan available hai db.php include hone ke baad
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new Exception("Database connection (PDO) not available.");
    }

    // ***** 'capacity' column check karein *****
    // Apni 'vehicles' table mein 'capacity' column confirm karein.
    // Agar nahi hai, to ya to database mein add karein, ya query se remove kar den.
    // Agar remove karenge, to frontend JS mein 'capacity' use nahi kar payenge.
    $stmt = $pdo->prepare("SELECT id, name, capacity FROM vehicles"); // Yahan 'capacity' column ka naam confirm karein
    $stmt->execute();
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Agar koi record nahi milta, to empty array hi return ho
    if (!$vehicles) {
        $vehicles = [];
    }

} catch (PDOException $e) {
    // Database se related error ko log karein
    error_log("Error fetching vehicles: " . $e->getMessage());
    $vehicles = []; // Error ki soorat mein bhi empty array bhej den
} catch (Exception $e) {
    // General errors ko log karein
    error_log("An application error occurred in get-vehicles.php: " . $e->getMessage());
    $vehicles = []; // Error ki soorat mein bhi empty array bhej den
}

// Data ko JSON format mein encode karke bhej den
echo json_encode($vehicles);
?>