<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!is_logged_in() || !isset($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$response = ['success' => false, 'message' => ''];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $response['message'] = 'Invalid booking ID';
    echo json_encode($response);
    exit();
}

$booking_id = (int)$_GET['id'];

try {
    // Get booking details
    $stmt = $conn->prepare("
        SELECT b.*, g.name as guide_name
        FROM bookings b
        LEFT JOIN guides g ON b.guide_id = g.id
        WHERE b.id = ?
    ");
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Booking not found');
    }
    
    $booking = $result->fetch_assoc();
    
    // Get associated waterfalls
    $stmt = $conn->prepare("
        SELECT w.id, w.name 
        FROM booking_waterfalls bw
        JOIN waterfalls w ON bw.waterfall_id = w.id
        WHERE bw.booking_id = ?
    ");
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    $waterfalls = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $booking['waterfalls'] = $waterfalls;
    
    $response = [
        'success' => true,
        'data' => $booking
    ];
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
