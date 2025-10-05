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

$booking_id = (int)$_POST['id'];

try {
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete from booking_waterfalls first (due to foreign key constraint)
        $stmt = $conn->prepare("DELETE FROM booking_waterfalls WHERE booking_id = ?");
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        
        // Delete the booking
        $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->bind_param('i', $booking_id);
        
        if ($stmt->execute()) {
            $conn->commit();
            $response = [
                'success' => true,
                'message' => 'Booking deleted successfully'
            ];
        } else {
            throw new Exception('Failed to delete booking');
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
