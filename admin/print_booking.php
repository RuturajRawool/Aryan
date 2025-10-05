<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !isset($_SESSION['admin_logged_in'])) {
    die('Unauthorized access');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid booking ID');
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
        SELECT w.name 
        FROM booking_waterfalls bw
        JOIN waterfalls w ON bw.waterfall_id = w.id
        WHERE bw.booking_id = ?
    ");
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    $waterfalls = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Generate HTML for printing
    $html = '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Booking #' . $booking['id'] . ' - Amboli Hill Station</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            @media print {
                .no-print { display: none !important; }
                body { font-size: 12px; }
                .container { max-width: 100%; }
                .border-bottom { border-bottom: 1px solid #dee2e6 !important; }
            }
            .header { border-bottom: 2px solid #000; margin-bottom: 20px; padding-bottom: 10px; }
            .logo { font-size: 24px; font-weight: bold; }
            .booking-details { margin-bottom: 30px; }
            .section-title { font-size: 16px; font-weight: bold; margin: 20px 0 10px; border-bottom: 1px solid #eee; padding-bottom: 5px; }
            .text-right { text-align: right; }
            .waterfall-item { margin-bottom: 5px; }
        </style>
    </head>
    <body>
        <div class="container mt-4">
            <div class="row header mb-4">
                <div class="col-6">
                    <div class="logo">Amboli Hill Station</div>
                    <div>Tour Booking Confirmation</div>
                </div>
                <div class="col-6 text-right">
                    <div><strong>Booking #:</strong> ' . $booking['id'] . '</div>
                    <div><strong>Date:</strong> ' . date('M d, Y', strtotime($booking['created_at'])) . '</div>
                    <div><strong>Status:</strong> ' . ucfirst($booking['status']) . '</div>
                </div>
            </div>
            
            <div class="row booking-details">
                <div class="col-md-6">
                    <div class="section-title">Booking Information</div>
                    <p><strong>Tour Date:</strong> ' . date('F j, Y', strtotime($booking['booking_date'])) . '</p>
                    <p><strong>Time Slot:</strong> ' . $booking['time_slot'] . '</p>
                    <p><strong>Number of Persons:</strong> ' . $booking['persons'] . '</p>
                    <p><strong>Guide:</strong> ' . ($booking['guide_name'] ?: 'Not Assigned') . '</p>
                    <p><strong>Payment Method:</strong> ' . ucfirst($booking['payment_method']) . '</p>
                </div>
                <div class="col-md-6">
                    <div class="section-title">Customer Information</div>
                    <p><strong>Name:</strong> ' . htmlspecialchars($booking['full_name']) . '</p>
                    <p><strong>Email:</strong> ' . htmlspecialchars($booking['email']) . '</p>
                    <p><strong>Phone:</strong> ' . htmlspecialchars($booking['phone']) . '</p>';
                    
                    if (!empty($booking['message'])) {
                        $html .= '
                        <p><strong>Special Requests:</strong></p>
                        <p>' . nl2br(htmlspecialchars($booking['message'])) . '</p>';
                    }
                    
    $html .= '
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="section-title">Selected Waterfalls</div>';
                    
                    if (!empty($waterfalls)) {
                        foreach ($waterfalls as $waterfall) {
                            $html .= '
                            <div class="waterfall-item">
                                <i class="fas fa-check text-success"></i> ' . htmlspecialchars($waterfall['name']) . '
                            </div>';
                        }
                    } else {
                        $html .= '<p>No waterfalls selected</p>';
                    }
                    
    $html .= '
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-12">
                    <div class="alert alert-light border">
                        <p class="mb-1"><strong>Important Notes:</strong></p>
                        <ul class="mb-0">
                            <li>Please arrive at least 15 minutes before your scheduled time.</li>
                            <li>Carry a valid ID proof for verification.</li>
                            <li>The booking is non-transferable.</li>
                            <li>For any queries, contact us at +91 1234567890 or info@ambolihillstation.com</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4 no-print">
                <div class="col-12 text-center">
                    <button class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <a href="bookings.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Bookings
                    </a>
                </div>
            </div>
        </div>
        
        <script>
            // Auto-print when the page loads
            window.onload = function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            };
            
            // Return to bookings page after print
            window.onafterprint = function() {
                // Don't redirect if the user cancelled the print
                if (window.matchMedia) {
                    var mediaQueryList = window.matchMedia('print');
                    mediaQueryList.addListener(function(mql) {
                        if (!mql.matches) {
                            // User cancelled print
                            window.location.href = 'bookings.php';
                        }
                    });
                }
            };
        </script>
    </body>
    </html>';
    
    // Output the HTML
    echo $html;
    
} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}
?>
