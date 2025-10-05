<?php
require_once 'includes/config.php';

// Sample waterfalls data
$waterfalls = [
    ['Hiranyakeshi Waterfall', 'Beautiful waterfall in the heart of nature'],
    ['Dabosa Waterfall', 'Picturesque waterfall with a natural pool'],
    ['Amboli Falls', 'Scenic waterfall near Amboli hill station']
];

// Add sample waterfalls
echo "<h2>Adding Sample Waterfalls</h2>";
foreach ($waterfalls as $waterfall) {
    $stmt = $conn->prepare("INSERT INTO waterfalls (name, description, status) VALUES (?, ?, 'active')");
    $stmt->bind_param("ss", $waterfall[0], $waterfall[1]);
    if ($stmt->execute()) {
        echo "✅ Added waterfall: " . htmlspecialchars($waterfall[0]) . "<br>";
    } else {
        echo "❌ Error adding waterfall " . htmlspecialchars($waterfall[0]) . ": " . $conn->error . "<br>";
    }
}

// Add a sample guide if none exists
$result = $conn->query("SELECT id FROM guides LIMIT 1");
if ($result->num_rows === 0) {
    $stmt = $conn->prepare("INSERT INTO guides (name, email, phone, status) VALUES ('Local Guide', 'guide@example.com', '9876543210', 'available')");
    if ($stmt->execute()) {
        echo "✅ Added sample guide<br>";
    } else {
        echo "❌ Error adding guide: " . $conn->error . "<br>";
    }
} else {
    echo "ℹ️ Guide already exists<br>";
}

echo "<h2>Current Waterfalls in Database:</h2>";
$result = $conn->query("SELECT * FROM waterfalls");
if ($result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Name</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No waterfalls found in the database.";
}
?>
