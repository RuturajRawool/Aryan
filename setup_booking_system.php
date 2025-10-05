<?php
// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'amboli_booking';

// Create connection without database
$conn = new mysqli($db_host, $db_user, $db_pass);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS $db_name";
if ($conn->query($sql) === TRUE) {
    echo "✅ Database created successfully<br>";
} else {
    die("❌ Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db($db_name);

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'admin',
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($sql) === TRUE) {
    echo "✅ Users table created successfully<br>";
} else {
    die("❌ Error creating users table: " . $conn->error);
}

// Create guides table
$sql = "CREATE TABLE IF NOT EXISTS guides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    status ENUM('available', 'booked', 'unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($sql) === TRUE) {
    echo "✅ Guides table created successfully<br>";
} else {
    die("❌ Error creating guides table: " . $conn->error);
}

// Create bookings table
$sql = "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    booking_date DATE NOT NULL,
    persons INT NOT NULL,
    message TEXT,
    payment_method VARCHAR(50) NOT NULL,
    guide_id INT,
    time_slot VARCHAR(50) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guide_id) REFERENCES guides(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($sql) === TRUE) {
    echo "✅ Bookings table created successfully<br>";
} else {
    die("❌ Error creating bookings table: " . $conn->error);
}

// Create waterfalls table
$sql = "CREATE TABLE IF NOT EXISTS waterfalls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($sql) === TRUE) {
    echo "✅ Waterfalls table created successfully<br>";
} else {
    die("❌ Error creating waterfalls table: " . $conn->error);
}

// Create booking_waterfalls table
$sql = "CREATE TABLE IF NOT EXISTS booking_waterfalls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    waterfall_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (waterfall_id) REFERENCES waterfalls(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($sql) === TRUE) {
    echo "✅ Booking_waterfalls table created successfully<br>";
} else {
    die("❌ Error creating booking_waterfalls table: " . $conn->error);
}

// Insert sample guides if none exist
$result = $conn->query("SELECT COUNT(*) as count FROM guides");
$row = $result->fetch_assoc();
if ($row['count'] == 0) {
    $guides = [
        ['Aryan Gawade', 'aryan@example.com', '1234567890', 'available'],
        ['Bhavesh Gawade', 'bhavesh@example.com', '9876543210', 'available'],
        ['Vinayak Natlekar', 'vinayak@example.com', '9876543211', 'available'],
        ['Local Guide - Raj', 'raj@example.com', '9876543212', 'available']
    ];
    
    $stmt = $conn->prepare("INSERT INTO guides (name, email, phone, status) VALUES (?, ?, ?, ?)");
    
    foreach ($guides as $guide) {
        $stmt->bind_param("ssss", $guide[0], $guide[1], $guide[2], $guide[3]);
        if ($stmt->execute()) {
            echo "✅ Added guide: " . $guide[0] . "<br>";
        } else {
            echo "❌ Error adding guide " . $guide[0] . ": " . $conn->error . "<br>";
        }
    }
}

// Insert sample waterfalls if none exist
$result = $conn->query("SELECT COUNT(*) as count FROM waterfalls");
$row = $result->fetch_assoc();
if ($row['count'] == 0) {
    $waterfalls = [
        ['Hiranyakeshi', 'A beautiful waterfall located in the heart of the forest.', 'hiryankeshihiddenwaterfall.jpg'],
        ['Twinning Kavlesaad', 'Known for its twin water streams and scenic beauty.', 'Twiningkavlesaadwaterfall.jpg'],
        ['Amboli Dam', 'A popular spot with a stunning waterfall near the dam.', 'fanaswadiwaterfall.jpg']
    ];
    
    $stmt = $conn->prepare("INSERT INTO waterfalls (name, description, image_url) VALUES (?, ?, ?)");
    
    foreach ($waterfalls as $waterfall) {
        $stmt->bind_param("sss", $waterfall[0], $waterfall[1], $waterfall[2]);
        if ($stmt->execute()) {
            echo "✅ Added waterfall: " . $waterfall[0] . "<br>";
        } else {
            echo "❌ Error adding waterfall " . $waterfall[0] . ": " . $conn->error . "<br>";
        }
    }
}

// Create or update admin user
$username = 'admin';
$password = 'admin123';
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Check if admin exists
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing admin password
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
    $stmt->bind_param("ss", $hashedPassword, $username);
    if ($stmt->execute()) {
        echo "✅ Admin password updated successfully<br>";
    } else {
        echo "❌ Error updating admin password: " . $conn->error . "<br>";
    }
} else {
    // Create new admin user
    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
    $stmt->bind_param("ss", $username, $hashedPassword);
    if ($stmt->execute()) {
        echo "✅ Admin user created successfully<br>";
    } else {
        echo "❌ Error creating admin user: " . $conn->error . "<br>";
    
    // Insert sample guides if none exist
    $result = $conn->query("SELECT COUNT(*) as count FROM guides");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        $guides = [
            ['John Doe', '1234567890'],
            ['Jane Smith', '9876543210'],
            ['Robert Johnson', '5551234567']
        ];
        
        $stmt = $conn->prepare("INSERT INTO guides (name, phone) VALUES (?, ?)");
        foreach ($guides as $guide) {
            $stmt->bind_param("ss", $guide[0], $guide[1]);
            $stmt->execute();
        }
        echo "Added sample guides<br>";
    }
}

// Create waterfalls table
$sql = "CREATE TABLE IF NOT EXISTS waterfalls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($sql) === TRUE) {
    echo "Waterfalls table created successfully<br>";
    
    // Insert sample waterfalls if none exist
    $result = $conn->query("SELECT COUNT(*) as count FROM waterfalls");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        $waterfalls = [
            ['Dabosa Waterfall', 'Beautiful waterfall with scenic views', 100.00],
            ['Mahadevgad Waterfall', 'Popular spot for nature lovers', 150.00],
            ['Nangartas Waterfall', 'Known for its height and beauty', 200.00]
        ];
        
        $stmt = $conn->prepare("INSERT INTO waterfalls (name, description, price) VALUES (?, ?, ?)");
        foreach ($waterfalls as $waterfall) {
            $stmt->bind_param("ssd", $waterfall[0], $waterfall[1], $waterfall[2]);
            $stmt->execute();
        }
        echo "Added sample waterfalls<br>";
    }
}

echo "<h2>Setup completed successfully!</h2>";
echo "<p>Database and tables have been created with sample data.</p>";
echo "<p><a href='index.php'>Go to Home</a> | <a href='admin/'>Go to Admin</a></p>";

$conn->close();
?>
