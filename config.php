<?php
// Start session
session_start();

// Check if user is logged in, if not then redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Database configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'truck_management');

// Attempt to connect to MySQL database
try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}

// Initialize variables
$number_plate = $diesel_capacity = $current_diesel = $status = "";
$name = $license_number = $phone = $address = $hire_date = $salary = "";
$cargo_weight = $diesel_used = $trip_date = $amount_paid = $notes = "";
$cargo_type_name = $description = "";

// Set timezone
date_default_timezone_set('Africa/Dar_es_Salaam');
?>