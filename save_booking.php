<?php
// Enable CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-Requested-With");
header('Content-Type: application/json');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Function to sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'bookingId' => '',
    'errors' => []
];

try {
    // Check if it's a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Get raw POST data
    $input = file_get_contents('php://input');
    $data = [];
    
    // Check if the content type is JSON
    if (strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        $data = json_decode($input, true);
    } else {
        // For form data
        parse_str($input, $data);
    }

    // Validate required fields
    $requiredFields = ['fullName', 'email', 'phone', 'date'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            $response['errors'][$field] = ucfirst($field) . ' is required';
        }
    }

    // If there are validation errors
    if (!empty($response['errors'])) {
        $response['message'] = 'Validation failed';
        http_response_code(400);
        echo json_encode($response);
        exit();
    }

    // Sanitize input
    $name = sanitizeInput($data['fullName']);
    $email = filter_var(sanitizeInput($data['email']), FILTER_SANITIZE_EMAIL);
    $phone = sanitizeInput($data['phone']);
    $date = sanitizeInput($data['date']);
    $persons = isset($data['persons']) ? intval($data['persons']) : 1;
    $waterfall = isset($data['waterfall']) ? sanitizeInput($data['waterfall']) : 'Not specified';
    $message = isset($data['message']) ? sanitizeInput($data['message']) : '';
    $paymentMethod = isset($data['paymentMethod']) ? sanitizeInput($data['paymentMethod']) : 'offline';

    // Here you would typically save to a database
    // For now, we'll just log the data and return a success response
    $bookingData = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'date' => $date,
        'persons' => $persons,
        'waterfall' => $waterfall,
        'message' => $message,
        'paymentMethod' => $paymentMethod,
        'bookingTime' => date('Y-m-d H:i:s')
    ];

    // In a real application, you would save to a database here
    // For example:
    // $db->insert('bookings', $bookingData);

    // For demo purposes, we'll just log to a file
    $logFile = __DIR__ . '/bookings.log';
    file_put_contents($logFile, json_encode($bookingData) . "\n", FILE_APPEND);

    // Generate a booking ID
    $bookingId = 'BK' . strtoupper(uniqid());

    // Set success response
    $response['success'] = true;
    $response['message'] = 'Booking successful!';
    $response['bookingId'] = $bookingId;

    // Set HTTP response code
    http_response_code(200);

} catch (Exception $e) {
    // Handle errors
    $response['message'] = 'Error: ' . $e->getMessage();
    http_response_code(500);
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>
