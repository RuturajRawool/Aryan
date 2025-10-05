<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test MySQLi connection
if (function_exists('mysqli_connect')) {
    echo "<p style='color: green;'>MySQLi extension is enabled and working!</p>";
    
    // Try to connect to MySQL server (using default XAMPP credentials)
    $link = @mysqli_connect('localhost', 'root', '');
    
    if ($link) {
        echo "<p style='color: green;'>Successfully connected to MySQL server!</p>";
        mysqli_close($link);
    } else {
        echo "<p style='color: red;'>Could not connect to MySQL server. Error: " . mysqli_connect_error() . "</p>";
    }
} else {
    echo "<p style='color: red;'>MySQLi extension is NOT enabled!</p>";
}
?>
