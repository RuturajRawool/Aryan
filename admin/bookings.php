<?php
require_once '../includes/config.php';
require_once '../includes/session.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

try {
    // Build the base query
    $query = "FROM bookings b ";
    $where = [];
    $params = [];
    $types = '';

    // Add status filter
    if ($status !== 'all' && in_array($status, ['pending', 'confirmed', 'cancelled'])) {
        $where[] = "b.status = ?";
        $params[] = $status;
        $types .= 's';
    }

    // Add search filter
    if (!empty($search)) {
        $where[] = "(b.full_name LIKE ? OR b.email LIKE ? OR b.phone LIKE ?)";
        $search_param = "%$search%";
        $params = array_merge($params, [$search_param, $search_param, $search_param]);
        $types .= 'sss';
    }

    // Combine where conditions
    $where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    // Get total count for pagination
    $count_sql = "SELECT COUNT(*) as total $query $where_clause";
    $count_stmt = $conn->prepare($count_sql);
    
    if (!empty($params)) {
        $count_stmt->bind_param($types, ...$params);
    }
    
    $count_stmt->execute();
    $total_rows = $count_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_rows / $per_page);

    // Get bookings with pagination
    $sql = "SELECT b.*, GROUP_CONCAT(w.name SEPARATOR ', ') as waterfall_names 
            $query 
            LEFT JOIN waterfalls bw ON b.id = bw.id
            LEFT JOIN waterfalls w ON bw.id = w.id
            $where_clause
            GROUP BY b.id 
            ORDER BY b.booking_date DESC, b.time_slot ASC 
            LIMIT ? OFFSET ?";
            
    $stmt = $conn->prepare($sql);
    
    // Add pagination parameters
    $params[] = $per_page;
    $params[] = $offset;
    $types .= 'ii';
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    $error = "Error loading bookings: " . $e->getMessage();
    $bookings = [];
    $total_pages = 1;
}
?>

<?php include 'includes/header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Bookings</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="?status=all" class="btn btn-sm btn-outline-secondary <?= $status === 'all' ? 'active' : '' ?>">
                All (<?= $total_rows ?? 0 ?>)
            </a>
            <a href="?status=pending" class="btn btn-sm btn-outline-warning <?= $status === 'pending' ? 'active' : '' ?>">
                Pending (<?= $pending_count ?? 0 ?>)
            </a>
            <a href="?status=confirmed" class="btn btn-sm btn-outline-success <?= $status === 'confirmed' ? 'active' : '' ?>">
                Confirmed (<?= $confirmed_count ?? 0 ?>)
            </a>
            <a href="?status=cancelled" class="btn btn-sm btn-outline-danger <?= $status === 'cancelled' ? 'active' : '' ?>">
                Cancelled (<?= $cancelled_count ?? 0 ?>)
            </a>
        </div>
    </div>
</div>

<!-- Search and Filter Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search by name, email, or phone" value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                    <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-1"></i> Search
                </button>
            </div>
            <div class="col-md-3 text-end">
                <a href="bookings.php" class="btn btn-outline-secondary">
                    <i class="fas fa-sync-alt me-1"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Date & Time</th>
                        <th>Waterfalls</th>
                        <th>Persons</th>
                        <th>Guide</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">No bookings found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $index => $booking): ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($booking['full_name']) ?></div>
                                    <small class="text-muted">#<?= $booking['id'] ?></small>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars($booking['email']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($booking['phone']) ?></small>
                                </td>
                                <td>
                                    <div><?= date('M j, Y', strtotime($booking['booking_date'])) ?></div>
                                    <small class="text-muted"><?= $booking['time_slot'] ?></small>
                                </td>
                                <td><?= $booking['waterfall_names'] ?: 'N/A' ?></td>
                                <td><?= $booking['persons'] ?></td>
                                <td><?= htmlspecialchars($booking['guide_id'] ?? 'Not Assigned') ?></td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $booking['status'] === 'confirmed' ? 'success' : 
                                        ($booking['status'] === 'cancelled' ? 'danger' : 'warning')
                                    ?>">
                                        <?= ucfirst($booking['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary view-booking" 
                                                data-bs-toggle="modal" data-bs-target="#viewBookingModal"
                                                data-id="<?= $booking['id'] ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" 
                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <?php if ($booking['status'] !== 'confirmed'): ?>
                                                    <li>
                                                        <a class="dropdown-item update-status" 
                                                           href="#" 
                                                           data-id="<?= $booking['id'] ?>" 
                                                           data-status="confirmed">
                                                            <i class="fas fa-check text-success me-2"></i>Confirm
                                                        </a>
                                                    </li>
                                                <?php endif; ?>
                                                <?php if ($booking['status'] !== 'cancelled'): ?>
                                                    <li>
                                                        <a class="dropdown-item update-status" 
                                                           href="#" 
                                                           data-id="<?= $booking['id'] ?>" 
                                                           data-status="cancelled">
                                                            <i class="fas fa-times text-danger me-2"></i>Cancel
                                                        </a>
                                                    </li>
                                                <?php endif; ?>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger delete-booking" 
                                                       href="#" 
                                                       data-id="<?= $booking['id'] ?>">
                                                        <i class="fas fa-trash me-2"></i>Delete
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav class="px-3 py-2 border-top">
                <ul class="pagination mb-0 justify-content-end">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= $status ?>&search=<?= urlencode($search) ?>">
                                &laquo; Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&status=<?= $status ?>&search=<?= urlencode($search) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= $status ?>&search=<?= urlencode($search) ?>">
                                Next &raquo;
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- View Booking Modal -->
<div class="modal fade" id="viewBookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="bookingDetails">
                <!-- Booking details will be loaded here via AJAX -->
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" class="btn btn-primary" id="printBooking">
                    <i class="fas fa-print me-1"></i> Print
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteBookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this booking? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">
                    <i class="fas fa-trash me-1"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
$(document).ready(function() {
    // View booking details
    $('.view-booking').on('click', function() {
        const bookingId = $(this).data('id');
        const modal = $('#viewBookingModal');
        
        // Show loading state
        $('#bookingDetails').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        `);
        
        // Load booking details via AJAX
        $.get(`get_booking.php?id=${bookingId}`, function(response) {
            if (response.success) {
                const booking = response.data;
                let html = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Booking Information</h6>
                            <p class="mb-1"><strong>Booking ID:</strong> #${booking.id}</p>
                            <p class="mb-1"><strong>Status:</strong> 
                                <span class="badge bg-${booking.status === 'confirmed' ? 'success' : (booking.status === 'cancelled' ? 'danger' : 'warning')}">
                                    ${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}
                                </span>
                            </p>
                            <p class="mb-1"><strong>Date:</strong> ${new Date(booking.booking_date).toLocaleDateString()}</p>
                            <p class="mb-1"><strong>Time:</strong> ${booking.time_slot}</p>
                            <p class="mb-1"><strong>Persons:</strong> ${booking.persons}</p>
                            <p class="mb-1"><strong>Guide:</strong> ${booking.guide || 'Not Assigned'}</p>
                            <p class="mb-1"><strong>Payment Method:</strong> ${booking.payment_method}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Customer Details</h6>
                            <p class="mb-1"><strong>Name:</strong> ${booking.full_name}</p>
                            <p class="mb-1"><strong>Email:</strong> ${booking.email}</p>
                            <p class="mb-1"><strong>Phone:</strong> ${booking.phone}</p>
                            ${booking.message ? `<p class="mb-1"><strong>Message:</strong> ${booking.message}</p>` : ''}
                            
                            <h6 class="text-muted mt-3">Waterfalls</h6>
                            <ul class="mb-0">
                                ${booking.waterfalls ? booking.waterfalls.map(wf => 
                                    `<li>${wf.name}</li>`
                                ).join('') : '<li>No waterfalls selected</li>'}
                            </ul>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <h6 class="text-muted">Timeline</h6>
                            <p class="mb-1"><strong>Created:</strong> ${new Date(booking.created_at).toLocaleString()}</p>
                            ${booking.updated_at && booking.updated_at !== booking.created_at ? 
                                `<p class="mb-0"><strong>Last Updated:</strong> ${new Date(booking.updated_at).toLocaleString()}</p>` : ''}
                        </div>
                    </div>
                `;
                $('#bookingDetails').html(html);
                
                // Update print button
                $('#printBooking').attr('href', `print_booking.php?id=${bookingId}`);
            } else {
                $('#bookingDetails').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i> ${response.message || 'Failed to load booking details.'}
                    </div>
                `);
            }
        }).fail(function() {
            $('#bookingDetails').html(`
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i> An error occurred while loading booking details.
                </div>
            `);
        });
    });
    
    // Update booking status
    $('.update-status').on('click', function(e) {
        e.preventDefault();
        const bookingId = $(this).data('id');
        const newStatus = $(this).data('status');
        
        if (confirm(`Are you sure you want to mark this booking as ${newStatus}?`)) {
            $.post('update_booking_status.php', {
                id: bookingId,
                status: newStatus,
                _token: '<?= $_SESSION['csrf_token'] ?? '' ?>'
            }, function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.message || 'Failed to update booking status.');
                }
            }).fail(function() {
                alert('An error occurred while updating the booking status.');
            });
        }
    });
    
    // Delete booking
    let bookingToDelete = null;
    
    $('.delete-booking').on('click', function(e) {
        e.preventDefault();
        bookingToDelete = $(this).data('id');
        $('#deleteBookingModal').modal('show');
    });
    
    $('#confirmDelete').on('click', function() {
        if (!bookingToDelete) return;
        
        $.post('delete_booking.php', {
            id: bookingToDelete,
            _token: '<?= $_SESSION['csrf_token'] ?? '' ?>'
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.message || 'Failed to delete booking.');
                $('#deleteBookingModal').modal('hide');
            }
        }).fail(function() {
            alert('An error occurred while deleting the booking.');
            $('#deleteBookingModal').modal('hide');
        });
    });
    
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
});
</script>
