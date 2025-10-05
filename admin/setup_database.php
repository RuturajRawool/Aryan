<?php
require_once '../includes/config.php';

// Check if tables already exist
$tables_exist = false;
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result && $result->num_rows > 0) {
    $tables_exist = true;
}

$success = false;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$tables_exist) {
    // Disable foreign key checks
    $conn->query('SET FOREIGN_KEY_CHECKS=0');
    
    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS `users` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($sql) === TRUE) {
        // Create guides table
        $sql = "CREATE TABLE IF NOT EXISTS `guides` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `email` varchar(100) DEFAULT NULL,
            `phone` varchar(20) DEFAULT NULL,
            `status` enum('available','booked','unavailable') DEFAULT 'available',
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if ($conn->query($sql) === TRUE) {
            // Create waterfalls table
            $sql = "CREATE TABLE IF NOT EXISTS `waterfalls` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(100) NOT NULL,
                `description` text DEFAULT NULL,
                `image_url` varchar(255) DEFAULT NULL,
                `status` enum('active','inactive') DEFAULT 'active',
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            
            if ($conn->query($sql) === TRUE) {
                // Create bookings table
                $sql = "CREATE TABLE IF NOT EXISTS `bookings` (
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
                    `status` enum('pending','confirmed','cancelled') DEFAULT 'pending',
                    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `guide_id` (`guide_id`),
                    CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`guide_id`) REFERENCES `guides` (`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
                
                if ($conn->query($sql) === TRUE) {
                    // Create booking_waterfalls table
                    $sql = "CREATE TABLE IF NOT EXISTS `booking_waterfalls` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `booking_id` int(11) NOT NULL,
                        `waterfall_id` int(11) NOT NULL,
                        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                        PRIMARY KEY (`id`),
                        UNIQUE KEY `booking_waterfall` (`booking_id`,`waterfall_id`),
                        KEY `waterfall_id` (`waterfall_id`),
                        CONSTRAINT `booking_waterfalls_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
                        CONSTRAINT `booking_waterfalls_ibfk_2` FOREIGN KEY (`waterfall_id`) REFERENCES `waterfalls` (`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
                    
                    if ($conn->query($sql) === TRUE) {
                        // Insert default admin user (username: admin, password: admin123)
                        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
                        $sql = "INSERT INTO `users` (`username`, `password`, `email`, `role`, `full_name`, `phone`) 
                                VALUES ('admin', '$hashed_password', 'admin@example.com', 'admin', 'Administrator', '1234567890')";
                        
                        if ($conn->query($sql) === TRUE) {
                            // Insert sample guides
                            $guides = [
                                ['Aryan Gawade', 'aryan@example.com', '1234567890', 'available'],
                                ['Bhavesh Gawade', 'bhavesh@example.com', '9876543210', 'available'],
                                ['Vinayak Natlekar', 'vinayak@example.com', '9876543211', 'available'],
                                ['Local Guide - Raj', 'raj@example.com', '9876543212', 'available']
                            ];
                            
                            $stmt = $conn->prepare("INSERT INTO `guides` (`name`, `email`, `phone`, `status`) VALUES (?, ?, ?, ?)");
                            $success = true;
                            
                            foreach ($guides as $guide) {
                                $stmt->bind_param('ssss', $guide[0], $guide[1], $guide[2], $guide[3]);
                                if (!$stmt->execute()) {
                                    $success = false;
                                    $message = 'Error inserting guide data: ' . $conn->error;
                                    break;
                                }
                            }
                            
                            if ($success) {
                                // Insert sample waterfalls
                                $waterfalls = [
                                    ['Hiranyakeshi', 'A beautiful waterfall located in the heart of the forest.', 'hiryankeshihiddenwaterfall.jpg'],
                                    ['Twinning Kavlesaad', 'Known for its twin water streams and scenic beauty.', 'Twiningkavlesaadwaterfall.jpg'],
                                    ['Amboli Dam', 'A popular spot with a stunning waterfall near the dam.', 'fanaswadiwaterfall.jpg']
                                ];
                                
                                $stmt = $conn->prepare("INSERT INTO `waterfalls` (`name`, `description`, `image_url`) VALUES (?, ?, ?)");
                                
                                foreach ($waterfalls as $waterfall) {
                                    $stmt->bind_param('sss', $waterfall[0], $waterfall[1], $waterfall[2]);
                                    if (!$stmt->execute()) {
                                        $success = false;
                                        $message = 'Error inserting waterfall data: ' . $conn->error;
                                        break;
                                    }
                                }
                                
                                if ($success) {
                                    $message = 'Database setup completed successfully! You can now login with username: admin and password: admin123';
                                }
                            }
                        } else {
                            $message = 'Error creating admin user: ' . $conn->error;
                        }
                    } else {
                        $message = 'Error creating booking_waterfalls table: ' . $conn->error;
                    }
                } else {
                    $message = 'Error creating bookings table: ' . $conn->error;
                }
            } else {
                $message = 'Error creating waterfalls table: ' . $conn->error;
            }
        } else {
            $message = 'Error creating guides table: ' . $conn->error;
        }
    } else {
        $message = 'Error creating users table: ' . $conn->error;
    }
    
    // Re-enable foreign key checks
    $conn->query('SET FOREIGN_KEY_CHECKS=1');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - Amboli Hill Station Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Database Setup</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($tables_exist): ?>
                            <div class="alert alert-info">
                                The database tables already exist. No setup is required.
                            </div>
                            <a href="login.php" class="btn btn-primary">Go to Login</a>
                        <?php elseif ($success): ?>
                            <div class="alert alert-success">
                                <?php echo $message; ?>
                            </div>
                            <a href="login.php" class="btn btn-primary">Go to Login</a>
                        <?php else: ?>
                            <?php if ($message): ?>
                                <div class="alert alert-danger">
                                    <?php echo $message; ?>
                                </div>
                            <?php endif; ?>
                            <p>Click the button below to set up the database tables and create an admin user.</p>
                            <form method="post">
                                <button type="submit" class="btn btn-primary">Setup Database</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
