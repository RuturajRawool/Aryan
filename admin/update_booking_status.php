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

// Validate CSRF token
if (!isset($_POST['_token']) || $_POST['_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    $response['message'] = 'Invalid CSRF token';
    echo json_encode($response);
    exit();
}

// Validate input
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    $response['message'] = 'Invalid booking ID';
    echo json_encode($response);
    exit();
}

if (!isset($_POST['status']) || !in_array($_POST['status'], ['pending', 'confirmed', 'cancelled'])) {
    $response['message'] = 'Invalid status';
    echo json_encode($response);
    exit();
}

$booking_id = (int)$_POST['id'];
$status = $_POST['status'];

try {
    // Check if booking exists
    $stmt = $conn->prepare("SELECT id FROM bookings WHERE id = ?");
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception('Booking not found');
    }
    
    // Update booking status
    $stmt = $conn->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param('si', $status, $booking_id);
    
    if ($stmt->execute()) {
        $response = [
            'success' => true,
            'message' => 'Booking status updated successfully'
        ];
    } else {
        throw new Exception('Failed to update booking status');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
