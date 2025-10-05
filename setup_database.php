<?php
// Include config file
require_once 'includes/config.php';

// Create bookings table
$sql = "CREATE TABLE IF NOT EXISTS `bookings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `booking_date` DATE NOT NULL,
    `persons` INT NOT NULL,
    `message` TEXT,
    `payment_method` VARCHAR(20) NOT NULL,
    `time_slot` VARCHAR(20) NOT NULL,
    `status` VARCHAR(20) DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "Bookings table created successfully<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

// Create booking_waterfalls table
$sql = "CREATE TABLE IF NOT EXISTS `booking_waterfalls` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NOT NULL,
    `waterfall_name` VARCHAR(100) NOT NULL,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "Booking_waterfalls table created successfully<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

echo "<br>Database setup completed. <a href='index.php'>Go to Home</a>";
?>
