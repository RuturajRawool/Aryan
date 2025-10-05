<?php
require_once 'includes/header.php';

// Get active alerts count
$stmt = $pdo->query("SELECT COUNT(*) FROM alerts WHERE is_active = 1");
$activeAlerts = $stmt->fetchColumn();
?>

<div class="container-fluid">
    <h1 class="mt-4">Dashboard</h1>
    
    <!-- Stats Cards -->
    <div class="row mt-4">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?php echo $activeAlerts; ?></h4>
                            <p class="mb-0">Active Alerts</p>
                        </div>
                        <i class="fas fa-exclamation-triangle fa-3x"></i>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="alerts.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Alerts -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-exclamation-circle me-1"></i>
            Recent Alerts
        </div>
        <div class="card-body">
            <?php
            $stmt = $pdo->query("SELECT * FROM alerts ORDER BY created_at DESC LIMIT 5");
            $recentAlerts = $stmt->fetchAll();
            
            if (count($recentAlerts) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAlerts as $alert): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($alert['title']); ?></td>
                                    <td><?php echo ucfirst(htmlspecialchars($alert['alert_type'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $alert['is_active'] ? 'danger' : 'secondary'; ?>">
                                            <?php echo $alert['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($alert['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No alerts found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
