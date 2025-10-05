<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

// Check if user is logged in
if (!is_logged_in() || !isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

try {
    // Get booking counts for dashboard
    $result = $conn->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN DATE(booking_date) = CURDATE() THEN 1 ELSE 0 END) as today_bookings,
        SUM(CASE WHEN MONTH(booking_date) = MONTH(CURDATE()) THEN 1 ELSE 0 END) as month_bookings
        FROM bookings");
    
    $booking_counts = $result->fetch_assoc();
    
    // Get total revenue (if you have a payment_amount column)
    $revenue_result = $conn->query("SELECT COALESCE(SUM(payment_amount), 0) as total_revenue FROM bookings WHERE status = 'confirmed'");
    $revenue = $revenue_result ? $revenue_result->fetch_assoc()['total_revenue'] : 0;
    
    // Get all recent bookings with their waterfalls
    $result = $conn->query("SELECT 
        id, 
        full_name, 
        email, 
        phone, 
        booking_date, 
        persons,
        status,
        payment_method,
        created_at,
        selected_waterfalls as waterfalls
        FROM bookings 
        WHERE selected_waterfalls IS NOT NULL AND selected_waterfalls != ''
        ORDER BY created_at DESC 
        LIMIT 10");
        
    $recent_bookings = [];
    if ($result) {
        $recent_bookings = $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Format the data for display
    $stats = [
        'total_bookings' => $booking_counts['total'] ?? 0,
        'pending_bookings' => $booking_counts['pending'] ?? 0,
        'confirmed_bookings' => $booking_counts['confirmed'] ?? 0,
        'cancelled_bookings' => $booking_counts['cancelled'] ?? 0,
        'today_bookings' => $booking_counts['today_bookings'] ?? 0,
        'month_bookings' => $booking_counts['month_bookings'] ?? 0,
        'total_revenue' => number_format($revenue, 2),
        'recent_bookings' => $recent_bookings
    ];
    
} catch (Exception $e) {
    $error = "Error loading dashboard data: " . $e->getMessage();
    $stats = [
        'total_bookings' => 0,
        'pending_bookings' => 0,
        'confirmed_bookings' => 0,
        'cancelled_bookings' => 0,
        'today_bookings' => 0,
        'month_bookings' => 0,
        'total_revenue' => '0.00',
        'recent_bookings' => []
    ];
}
?>
<?php include 'includes/header.php'; ?>
        
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Dashboard</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="bookings.php?status=pending" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-clock"></i> Pending Bookings
            </a>
            <a href="bookings.php" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-list"></i> View All Bookings
            </a>
        </div>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="row mb-4">
    <!-- Total Bookings Card -->
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Bookings</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_bookings']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-calendar fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Bookings Card -->
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Pending Bookings</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pending_bookings']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmed Bookings Card -->
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Confirmed Bookings</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['confirmed_bookings']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Recent Bookings -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Recent Bookings</h6>
        <a href="bookings.php" class="btn btn-sm btn-primary">View All Bookings</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" id="recentBookingsTable" width="100%" cellspacing="0">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Persons</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_bookings)): ?>
                        <?php foreach ($recent_bookings as $booking): 
                            $status_class = [
                                'pending' => 'warning',
                                'confirmed' => 'success',
                                'cancelled' => 'danger'
                            ][$booking['status']] ?? 'secondary';
                            
                            // Decode the waterfalls if it's a JSON string
                            $waterfalls = [];
                            if (!empty($booking['waterfalls'])) {
                                $waterfalls = is_string($booking['waterfalls']) ? json_decode($booking['waterfalls'], true) : $booking['waterfalls'];
                                if (json_last_error() !== JSON_ERROR_NONE) {
                                    $waterfalls = [$booking['waterfalls']]; // Fallback to raw value if not valid JSON
                                }
                                if (!is_array($waterfalls)) {
                                    $waterfalls = [$waterfalls]; // Ensure it's an array
                                }
                            }
                        ?>
                        <tr>
                            <td>#<?php echo $booking['id']; ?></td>
                            <td>
                                <div class="font-weight-bold"><?php echo htmlspecialchars($booking['full_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($booking['email']); ?></small><br>
                                <small class="text-muted"><?php echo htmlspecialchars($booking['phone']); ?></small>
                            </td>
                            <td>
                                <?php echo date('d M Y', strtotime($booking['booking_date'])); ?>
                                <?php if (!empty($waterfalls)): ?>
                                    <div class="small text-muted">
                                        <strong>Waterfalls:</strong>
                                        <ul class="mb-0 pl-3">
                                            <?php foreach ($waterfalls as $waterfall): ?>
                                                <li><?php echo htmlspecialchars($waterfall); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?php echo $booking['persons']; ?></td>
                            <td class="text-center">
                                <span class="badge badge-<?php echo $status_class; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                                <?php if ($booking['payment_method']): ?>
                                    <div class="small mt-1">
                                        <span class="badge badge-info">
                                            <?php echo ucfirst($booking['payment_method']); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="view_booking.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if ($booking['status'] !== 'confirmed'): ?>
                                <a href="update_booking_status.php?id=<?php echo $booking['id']; ?>&status=confirmed" class="btn btn-sm btn-success" title="Confirm Booking">
                                    <i class="fas fa-check"></i>
                                </a>
                                <?php endif; ?>
                                <?php if ($booking['status'] !== 'cancelled'): ?>
                                <a href="update_booking_status.php?id=<?php echo $booking['id']; ?>&status=cancelled" class="btn btn-sm btn-danger" title="Cancel Booking" onclick="return confirm('Are you sure you want to cancel this booking?')">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h5>No Recent Bookings</h5>
                                <p class="text-muted">There are no recent bookings to display.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add DataTables for better table functionality -->
<script>
$(document).ready(function() {
    // Destroy any existing DataTable instance first
    if ($.fn.DataTable.isDataTable('#recentBookingsTable')) {
        $('#recentBookingsTable').DataTable().destroy();
    }
    
    // Initialize DataTable with proper column definitions
    $('#recentBookingsTable').DataTable({
        "order": [[0, "desc"]],
        "pageLength": 5,
        "language": {
            "search": "_INPUT_",
            "searchPlaceholder": "Search bookings...",
            "lengthMenu": "Show _MENU_ entries",
            "info": "Showing _START_ to _END_ of _TOTAL_ entries",
            "infoEmpty": "No entries found",
            "infoFiltered": "(filtered from _MAX_ total entries)",
            "paginate": {
                "previous": "<i class='fas fa-chevron-left'></i>",
                "next": "<i class='fas fa-chevron-right'></i>"
            }
        },
        "dom": "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
               "<'row'<'col-sm-12'tr>>" +
               "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
    });
});
</script>
<?php include 'includes/footer.php'; ?>