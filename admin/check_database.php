<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

require_once '../includes/config.php';

header('Content-Type: text/plain');

echo "Checking database and tables...\n\n";

// Check if database exists
$result = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
if ($result->num_rows === 0) {
    echo "Database " . DB_NAME . " does not exist. Creating...\n";
    if ($conn->query("CREATE DATABASE " . DB_NAME)) {
        echo "Database created successfully.\n";
        $conn->select_db(DB_NAME);
    } else {
        die("Failed to create database: " . $conn->error);
    }
} else {
    echo "Database " . DB_NAME . " exists.\n";
    $conn->select_db(DB_NAME);
}

// Check and create tables
$tables = [
    'users' => "
        CREATE TABLE IF NOT EXISTS `users` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `username` varchar(50) NOT NULL,
            `password` varchar(255) NOT NULL,
            `email` varchar(100) NOT NULL,
            `role` enum('admin','user') DEFAULT 'user',
            `phone` varchar(20) DEFAULT NULL,
            `full_name` varchar(100) DEFAULT NULL,
            `last_login` datetime DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `username` (`username`),
            UNIQUE KEY `email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    'guides' => "
        CREATE TABLE IF NOT EXISTS `guides` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `email` varchar(100) DEFAULT NULL,
            `phone` varchar(20) DEFAULT NULL,
            `status` enum('available','booked','unavailable') DEFAULT 'available',
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    'waterfalls' => "
        CREATE TABLE IF NOT EXISTS `waterfalls` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `description` text DEFAULT NULL,
            `status` enum('active','inactive') DEFAULT 'active',
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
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
            PRIMARY KEY (`id`),
            KEY `guide_id` (`guide_id`),
            CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`guide_id`) REFERENCES `guides` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    'booking_waterfalls' => "
        CREATE TABLE IF NOT EXISTS `booking_waterfalls` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `booking_id` int(11) NOT NULL,
            `waterfall_id` int(11) NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `booking_id` (`booking_id`),
            KEY `waterfall_id` (`waterfall_id`),
            CONSTRAINT `booking_waterfalls_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
            CONSTRAINT `booking_waterfalls_ibfk_2` FOREIGN KEY (`waterfall_id`) REFERENCES `waterfalls` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "
];

foreach ($tables as $table => $sql) {
    echo "Checking table $table... ";
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows === 0) {
        echo "Not found. Creating... ";
        if ($conn->query($sql)) {
            echo "Created.\n";
        } else {
            echo "Failed: " . $conn->error . "\n";
        }
    } else {
        echo "Exists.\n";
    }
}

echo "\nDatabase setup completed.\n";

// Add sample data if tables are empty
$sample_data = [
    'guides' => [
        ['name' => 'Bhavesh Gawade', 'email' => 'bhavesh@example.com', 'phone' => '1234567890'],
        ['name' => 'Rahul Patil', 'email' => 'rahul@example.com', 'phone' => '9876543210']
    ],
    'waterfalls' => [
        ['name' => 'Hiranyakeshi', 'description' => 'Beautiful waterfall with a temple nearby'],
        ['name' => 'Nivati', 'description' => 'Scenic waterfall in a forest area']
    ],
    'users' => [
        [
            'username' => 'admin',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'email' => 'admin@example.com',
            'role' => 'admin',
            'full_name' => 'Administrator'
        ]
    ]
];

foreach ($sample_data as $table => $rows) {
    $result = $conn->query("SELECT COUNT(*) as count FROM `$table`");
    $count = $result->fetch_assoc()['count'];
    
    if ($count == 0) {
        echo "Adding sample data to $table...\n";
        foreach ($rows as $row) {
            $columns = implode('`, `', array_keys($row));
            $values = array_map([$conn, 'real_escape_string'], array_values($row));
            $values = "'" . implode("', '", $values) . "'";
            $sql = "INSERT INTO `$table` (`$columns`) VALUES ($values)";
            
            if (!$conn->query($sql)) {
                echo "Error adding data to $table: " . $conn->error . "\n";
            }
        }
    }
}

echo "\nSample data added successfully.\n";

echo "\nAdmin Login Details:\n";
echo "Username: admin\n";
echo "Password: admin123\n\n";

echo "You can access the admin panel at: http://" . $_SERVER['HTTP_HOST'] . "/AmbolihillStation/admin/\n";
