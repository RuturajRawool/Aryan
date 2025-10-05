<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include config file
require_once 'includes/config.php';

// Test database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "✅ Database connection successful!<br>";

// Check if database exists
$result = $conn->query("SHOW DATABASES LIKE '" . DB_NAME . "'");
if ($result->num_rows === 0) {
    die("❌ Database '" . DB_NAME . "' does not exist!");
}
echo "✅ Database '" . DB_NAME . "' exists<br>";

// List all tables in the database
$tables = ['bookings', 'booking_waterfalls', 'waterfalls', 'guides'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows === 0) {
        echo "❌ Table '$table' does not exist!<br>";
    } else {
        // Show table structure
        echo "✅ Table '$table' exists. Structure:<br>";
        $structure = $conn->query("DESCRIBE `$table`");
        echo "<table border='1' style='margin-bottom: 20px;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $structure->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($row['Extra'] ?? '') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

// Test insert into bookings table
try {
    $testName = 'Test User';
    $testEmail = 'test@example.com';
    $testPhone = '1234567890';
    $testDate = date('Y-m-d');
    
    // Start transaction
    $conn->begin_transaction();
    
    // Insert test booking
    $stmt = $conn->prepare("INSERT INTO bookings (full_name, email, phone, booking_date, persons, payment_method, guide_id, time_slot, status) VALUES (?, ?, ?, ?, 1, 'offline', 1, 'morning', 'pending')");
    $stmt->bind_param("ssss", $testName, $testEmail, $testPhone, $testDate);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to insert test booking: " . $stmt->error);
    }
    
    $bookingId = $conn->insert_id;
    echo "✅ Successfully inserted test booking with ID: $bookingId<br>";
    
    // Insert test waterfall
    $stmt = $conn->prepare("INSERT INTO booking_waterfalls (booking_id, waterfall_id) VALUES (?, 'Test Waterfall')");
    $stmt->bind_param("i", $bookingId);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to insert test waterfall: " . $stmt->error);
    }
    
    echo "✅ Successfully inserted test waterfall for booking ID: $bookingId<br>";
    
    // Rollback the test data
    $conn->rollback();
    echo "✅ Test data rolled back successfully<br>";
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Show recent bookings
$result = $conn->query("SELECT b.*, GROUP_CONCAT(bw.waterfall_id) as waterfalls 
                       FROM bookings b 
                       LEFT JOIN booking_waterfalls bw ON b.id = bw.booking_id 
                       GROUP BY b.id ORDER BY b.id DESC LIMIT 5");

echo "<h3>Recent Bookings:</h3>";
if ($result->num_rows > 0) {
    echo "<table border='1' style='width:100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Date</th><th>Waterfalls</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['booking_date']) . "</td>";
        echo "<td>" . htmlspecialchars($row['waterfalls'] ?? 'None') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No bookings found in the database.<br>";
}
?>
