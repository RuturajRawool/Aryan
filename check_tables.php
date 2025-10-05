<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include config file
require_once 'includes/config.php';

header('Content-Type: text/plain');

echo "Checking database tables...\n\n";

// Check if database exists
$db_name = 'amboli_hillstation'; // Using the correct database name from phpMyAdmin

// First, connect without selecting a database to check if it exists
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if database exists
$result = $conn->query("SHOW DATABASES LIKE '$db_name'");
if ($result->num_rows === 0) {
    // Create the database if it doesn't exist
    if ($conn->query("CREATE DATABASE $db_name")) {
        echo "Database '$db_name' created successfully.\n";
    } else {
        die("Error creating database: " . $conn->error);
    }
}

// Now select the database
$conn->select_db($db_name);
if ($conn->error) {
    die("Error selecting database '$db_name': " . $conn->error);
}

// List of required tables and their creation SQL
$tables = [
    'bookings' => "
        CREATE TABLE IF NOT EXISTS `bookings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `full_name` varchar(100) NOT NULL,
            `email` varchar(100) NOT NULL,
            `phone` varchar(20) NOT NULL,
            `booking_date` date NOT NULL,
            `persons` int(11) NOT NULL,
            `message` text DEFAULT NULL,
            `payment_method` varchar(50) NOT NULL,
            `guide_id` int(11) DEFAULT NULL,
            `time_slot` varchar(50) NOT NULL,
            `status` enum('pending','confirmed','cancelled','completed') DEFAULT 'pending',
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "
];

// Check and create tables if they don't exist
foreach ($tables as $table => $sql) {
    echo "Checking table $table... ";
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    
    if ($result->num_rows === 0) {
        echo "Not found. Creating... ";
        if ($conn->query($sql)) {
            echo "Created successfully.\n";
        } else {
            echo "Error: " . $conn->error . "\n";
        }
    } else {
        echo "Exists.\n";
    }
}

echo "\nTable check complete.\n";

// Show current tables
$result = $conn->query("SHOW TABLES");
echo "\nCurrent tables in database:\n";
while ($row = $result->fetch_row()) {
    echo "- " . $row[0] . "\n";
}
?>
