<?php
// Enable full error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Start session
session_start();

// Function to send JSON response
function sendResponse($success, $message = '', $data = null) {
    header('Content-Type: application/json');
    $response = ['success' => $success];
    if ($message) $response['message'] = $message;
    if ($data) $response['data'] = $data;
    echo json_encode($response);
    exit();
}

// Function to redirect with error message
function redirectWithError($message) {
    $_SESSION['error_message'] = $message;
    header('Location: /AmbolihillStation/booking_error.php');
    exit();
}

// Function to redirect to success page
function redirectToSuccess($bookingId) {
    header('Location: /AmbolihillStation/booking_success.php?booking_id=' . $bookingId);
    exit();
}

// Check if config file exists
$configPath = __DIR__ . '/includes/config.php';
if (!file_exists($configPath)) {
    sendResponse(false, 'Config file not found');
}

require_once $configPath;

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    error_log('Database connection failed: ' . ($conn->connect_error ?? 'Connection not established'));
    sendResponse(false, 'Database connection failed');
}

// Ensure database exists
$db_name = 'amboli_booking';
if (!$conn->select_db($db_name)) {
    // Database doesn't exist, try to create it
    $createDbSql = "CREATE DATABASE IF NOT EXISTS `$db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    
    if ($conn->query($createDbSql) === TRUE) {
        $conn->select_db($db_name);
    } else {
        error_log('Failed to create database: ' . $conn->error);
        sendResponse(false, 'Database setup failed');
    }
}

// Create tables if they don't exist
$tables_sql = [
    "CREATE TABLE IF NOT EXISTS `bookings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `full_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `phone` VARCHAR(20) NOT NULL,
        `booking_date` DATE NOT NULL,
        `persons` INT NOT NULL,
        `message` TEXT,
        `payment_method` VARCHAR(20) NOT NULL,
        `guide_id` VARCHAR(50) NOT NULL,
        `time_slot` VARCHAR(20) NOT NULL,
        `status` VARCHAR(20) DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS `booking_waterfalls` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `booking_id` INT NOT NULL,
        `waterfall_id` VARCHAR(50) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables_sql as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Table created successfully or already exists<br>";
    } else {
        $error = 'Error creating table: ' . $conn->error;
        error_log($error);
        die($error);
    }
}

// Ensure tables exist
$tables_sql = [
    "CREATE TABLE IF NOT EXISTS `bookings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `full_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `phone` VARCHAR(20) NOT NULL,
        `booking_date` DATE NOT NULL,
        `persons` INT NOT NULL,
        `message` TEXT,
        `payment_method` VARCHAR(20) NOT NULL,
        `guide_id` VARCHAR(50) NOT NULL,
        `time_slot` VARCHAR(20) NOT NULL,
        `status` VARCHAR(20) DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS `booking_waterfalls` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `booking_id` INT NOT NULL,
        `waterfall_id` VARCHAR(50) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables_sql as $sql) {
    if (!$conn->query($sql)) {
        error_log('Error creating table: ' . $conn->error);
        // Continue even if table creation fails, as they might already exist
    }
}

// Enable error logging to a specific file
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/booking_errors.log');

error_log("POST Data: " . print_r($_POST, true));

try {
    // Get input data
    $input = [];
    
    // Check if we're receiving JSON
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? strtolower(trim($_SERVER['CONTENT_TYPE'])) : '';
    
    if (strpos($contentType, 'application/json') !== false) {
        // Get JSON input
        $json = file_get_contents('php://input');
        $input = json_decode($json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON data: ' . json_last_error_msg());
        }
    } else {
        // Get form data
        $input = $_POST;
        
        // Handle file uploads if any
        if (!empty($_FILES)) {
            $input = array_merge($input, $_FILES);
        }
    }
    
    // Debug log
    error_log('Received data: ' . print_r($input, true));
    
    // Validate required fields
    $required = ['full_name', 'email', 'phone', 'tourDate', 'persons'];
    $missing = [];
    
    foreach ($required as $field) {
        if (empty($input[$field])) {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        throw new Exception('Missing required fields: ' . implode(', ', $missing));
    }
    
    // Sanitize input
    $fullName = trim($input['full_name']);
    $email = filter_var(trim($input['email']), FILTER_SANITIZE_EMAIL);
    $phone = preg_replace('/[^0-9+]/', '', $input['phone']);
    $tourDate = $input['tourDate'];
    $persons = (int)$input['persons'];
    $waterfalls = isset($input['waterfalls']) ? $input['waterfalls'] : '';
    $message = isset($input['message']) ? trim($input['message']) : '';
    $paymentMethod = isset($input['payment']) ? $input['payment'] : 'offline';
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email address');
    }
    
    // Validate phone (basic validation)
    if (strlen($phone) < 10) {
        throw new Exception('Phone number must be at least 10 digits');
    }
    
    // Validate date
    $tourDateObj = DateTime::createFromFormat('Y-m-d', $tourDate);
    if (!$tourDateObj) {
        throw new Exception('Invalid date format. Please use YYYY-MM-DD');
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    // Insert booking
    $stmt = $conn->prepare("INSERT INTO bookings (full_name, email, phone, booking_date, persons, message, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("ssssiss", $fullName, $email, $phone, $tourDate, $persons, $message, $paymentMethod);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to save booking: ' . $stmt->error);
    }
    
    $bookingId = $stmt->insert_id;
    $stmt->close();
    
    // Insert waterfalls if any
    if (!empty($waterfalls)) {
        $waterfallList = is_array($waterfalls) ? $waterfalls : explode(',', $waterfalls);
        $waterfallStmt = $conn->prepare("INSERT INTO booking_waterfalls (booking_id, waterfall_name) VALUES (?, ?)");
        
        foreach ($waterfallList as $waterfall) {
            $waterfall = trim($waterfall);
            if (!empty($waterfall)) {
                $waterfallStmt->bind_param("is", $bookingId, $waterfall);
                if (!$waterfallStmt->execute()) {
                    throw new Exception('Failed to save waterfall: ' . $waterfallStmt->error);
                }
            }
        }
        $waterfallStmt->close();
    }
    
    // Commit transaction
    $conn->commit();
    
    // If this is an AJAX request, return JSON response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        sendResponse(true, 'Booking successful', ['booking_id' => $bookingId]);
    } else {
        // Otherwise, redirect to success page
        redirectToSuccess($bookingId);
    }
    
    // Format the tour date to YYYY-MM-DD
    if (empty($data['date'])) {
        error_log('No tour date provided in form data');
        throw new Exception('Tour date is required');
    }
    
    // Parse and validate the date
    $date = strtotime($data['date']);
    if ($date === false) {
        error_log('Invalid date format received: ' . $data['date']);
        throw new Exception('Invalid date format. Please select a valid date.');
    }
    
    // Format the date for MySQL
    $tourDate = date('Y-m-d', $date);
    error_log('Original date: ' . $data['tourDate'] . ' | Formatted date: ' . $tourDate);
    
    // Handle time slot with automatic selection and validation
    $defaultTime = '10:00 AM';
    $timeSlot = $defaultTime; // Default value
    
    // If slot is provided, validate it
    if (!empty($data['slot'])) {
        $inputSlot = trim($data['slot']);
        // Try to parse the time
        $timeParts = date_parse($inputSlot);
        
        // If it's a valid time, format it properly
        if ($timeParts['hour'] !== false && $timeParts['minute'] !== false) {
            $timeSlot = date('h:i A', mktime($timeParts['hour'], $timeParts['minute']));
        }
        // If invalid, it will use the default value
    }
    
    // Ensure we have a valid time slot for the database
    $timeSlot = date('h:i A', strtotime($timeSlot)) ?: $defaultTime;
    error_log('Using time slot: ' . $timeSlot);
    
    // Handle waterfalls array
    $waterfalls = [];
    
    // Check for waterfalls array in different formats
{{ ... }}
        // Convert waterfalls array to JSON string
        $waterfalls_json = json_encode($waterfalls);
        
        // Insert booking with waterfalls
        // Make sure slot is set, otherwise use a default value
        $timeSlot = $data['slot'] ?? $defaultTime; // Use the slot from form data or default value
        
        // Ensure all required fields are set
    $required = [
        'full_name' => 'Full name',
        'email' => 'Email',
        'phone' => 'Phone number',
        'date' => 'Date',
        'persons' => 'Number of persons',
        'payment_method' => 'Payment method'
    ];
    
    $missing = [];
    foreach ($required as $field => $label) {
        if (empty($data[$field])) {
            $missing[] = $label;
        }
    }
    
    if (!empty($missing)) {
        throw new Exception('Please fill in all required fields: ' . implode(', ', $missing));
    }
        }
        
        // Prepare waterfalls data
    $waterfalls = !empty($data['waterfalls']) ? $data['waterfalls'] : '[]';
    if (is_array($waterfalls)) {
        $waterfalls = json_encode($waterfalls);
    }
    
    // Insert booking with waterfalls
    $stmt = $conn->prepare("INSERT INTO bookings (
        full_name, email, phone, booking_date, persons, message, 
        payment_method, time_slot, selected_waterfalls, status, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
        
        if ($stmt === false) {
            throw new Exception('Failed to prepare SQL statement: ' . $conn->error);
        }
        
        // Bind parameters
    $stmt->bind_param(
        "ssssissss",
        $data['full_name'],
        $data['email'],
        $data['phone'],
        $tourDate, // Use the formatted date
        $data['persons'],
        $data['message'] ?? '',
        $data['payment_method'],
        $timeSlot,
        $waterfalls
    )    )
        );
        
        if (!$stmt->execute()) {
            $error = $stmt->error;
            error_log('Database error: ' . $error);
            throw new Exception("Failed to save booking. Please try again. Error: " . $error);
        }
        
        // Get the booking ID
        $booking_id = $conn->insert_id;
        error_log("Booking created successfully with ID: $booking_id");
        // Close statement
        $stmt->close();

{{ ... }}
        $conn->commit();

        // If we got here, everything was successful!
        sendResponse(true, 'Booking submitted successfully!', [
            'booking_id' => $booking_id,
            'redirect' => '/AmbolihillStation/booking_success.php'
        ]);

    } catch (Exception $e) {
    // Rollback transaction on error
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->rollback();
    }
    
    error_log('Booking error: ' . $e->getMessage());
    
    // If this is an AJAX request, return JSON response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        sendResponse(false, $e->getMessage());
    } else {
        // Otherwise, redirect to error page
        redirectWithError($e->getMessage());
    }
}        error_log('Error in process_booking.php: ' . $errorMessage);
        
        // Return error response
        sendResponse(false, $errorMessage);
    }
} catch (Exception $e) {
    error_log('Unexpected error in process_booking.php: ' . $e->getMessage());
    sendResponse(false, 'An unexpected error occurred. Please try again.');
}
