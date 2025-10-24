<?php
include 'config/database.php';
include 'includes/header.php';

// Get single tank data with error handling
try {
    $sql = "SELECT * FROM milk_tanks LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $tank = $result->fetch_assoc();
        // Use current_level_percent directly
        $percentage = isset($tank['current_level_percent']) ? $tank['current_level_percent'] : 0;
        $bg_color = $percentage > 50 ? 'bg-success' : ($percentage > 20 ? 'bg-warning' : 'bg-danger');
    } else {
        // No tank data exists, set safe defaults
        $tank = null;
        $percentage = 0;
        $bg_color = 'bg-danger';
    }
    
    // Get today's transactions summary
    $today = date('Y-m-d');
    $sql_today = "SELECT COUNT(*) as transaction_count, 
                         SUM(milk_quantity) as total_quantity, 
                         SUM(amount_paid) as total_amount 
                  FROM transactions 
                  WHERE DATE(transaction_time) = '$today'";
    $result_today = $conn->query($sql_today);
    $today_stats = $result_today->fetch_assoc();
    
    // Get system settings for average transaction calculation
    $sql_settings = "SELECT * FROM system_settings LIMIT 1";
    $result_settings = $conn->query($sql_settings);
    if ($result_settings && $result_settings->num_rows > 0) {
        $settings = $result_settings->fetch_assoc();
    } else {
        $settings = ['flow_calibration' => 450];
    }
    
    // Calculate real average transaction from recent data
    $sql_avg = "SELECT AVG(milk_quantity) as avg_quantity 
                FROM transactions 
                WHERE transaction_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $result_avg = $conn->query($sql_avg);
    $avg_data = $result_avg->fetch_assoc();
    $avg_transaction = $avg_data['avg_quantity'] ? round($avg_data['avg_quantity'], 2) : 5.0;
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    // Set default values for display
    $tank = null;
    $percentage = 0;
    $bg_color = 'bg-danger';
    $today_stats = ['transaction_count' => 0, 'total_quantity' => 0, 'total_amount' => 0];
    $avg_transaction = 5.0;
}
?>

<div class="container-fluid">
    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Single Tank Display -->
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><?php echo $tank['tank_name']; ?> - Milk Level Monitoring</h4>
                    <span class="badge bg-light text-dark">
                        <i class="bi bi-arrow-clockwise"></i> Auto-refresh: 30s
                    </span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Visual Tank Representation -->
                        <div class="col-md-6">
                            <div class="text-center mb-4">
                                <h5>Visual Tank Level</h5>
                                <div class="tank-container mx-auto" style="width: 150px; height: 250px; border: 3px solid #333; border-radius: 10px; position: relative; background: #f8f9fa; overflow: hidden;">
                                    <!-- Tank Milk Level -->
                                    <div class="tank-level <?php echo $bg_color; ?>" 
                                         style="position: absolute; bottom: 0; width: 100%; height: <?php echo $percentage; ?>%; transition: height 0.5s ease;">
                                    </div>
                                    <!-- Percentage Text -->
                                    <div class="tank-percentage" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-weight: bold; font-size: 24px; color: #333; text-shadow: 1px 1px 2px white;">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </div>
                                    <!-- Capacity Markings -->
                                    <div class="capacity-markings" style="position: absolute; right: -25px; top: 0; bottom: 0; width: 20px;">
                                        <div style="position: absolute; top: 0; right: 0; font-size: 10px; background: white; padding: 2px;">100%</div>
                                        <div style="position: absolute; top: 25%; right: 0; font-size: 10px; background: white; padding: 2px;">75%</div>
                                        <div style="position: absolute; top: 50%; right: 0; font-size: 10px; background: white; padding: 2px;">50%</div>
                                        <div style="position: absolute; top: 75%; right: 0; font-size: 10px; background: white; padding: 2px;">25%</div>
                                        <div style="position: absolute; bottom: 0; right: 0; font-size: 10px; background: white; padding: 2px;">0%</div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle"></i>
                                        Visual representation of current milk level
                                    </small>
                                </div>
                            </div>
                            
                            <!-- Today's Summary -->
                            <div class="card mt-3">
                                <div class="card-header bg-info text-white">
                                    <h6 class="mb-0">Today's Activity</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-4">
                                            <h6 class="text-primary"><?php echo $today_stats['transaction_count']; ?></h6>
                                            <small>Transactions</small>
                                        </div>
                                        <div class="col-4">
                                            <h6 class="text-success"><?php echo number_format($today_stats['total_quantity'] ?? 0, 1); ?>L</h6>
                                            <small>Quantity</small>
                                        </div>
                                        <div class="col-4">
                                            <h6 class="text-warning">RWF <?php echo number_format($today_stats['total_amount'] ?? 0, 0); ?></h6>
                                            <small>Revenue</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Progress Bar and Details -->
                        <div class="col-md-6">
                            <div class="tank-details">
                                <h5>Level Details</h5>
                                
                                <!-- Progress Bar -->
                                <div class="mb-4">
                                    <label class="form-label">Current Level:</label>
                                    <div class="progress" style="height: 25px;">
                                        <div class="progress-bar <?php echo $bg_color; ?> progress-bar-striped progress-bar-animated" 
                                             style="width: <?php echo $percentage; ?>%">
                                            <?php echo number_format($percentage, 1); ?>%
                                        </div>
                                    </div>
                                </div>

                                <!-- Tank Statistics -->
                                <div class="tank-stats">
                                    <div class="row text-center">
                                        <div class="col-6 mb-3">
                                            <div class="card bg-light">
                                                <div class="card-body p-3">
                                                    <h6 class="card-title">Current Level</h6>
                                                    <h4 class="text-primary">
                                                        <?php echo number_format($tank['current_level_liters'], 2); ?> L
                                                    </h4>
                                                    <small class="text-muted">
                                                        <?php echo number_format($tank['current_level_liters'] * 1000, 0); ?> ML
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <div class="card bg-light">
                                                <div class="card-body p-3">
                                                    <h6 class="card-title">Total Capacity</h6>
                                                    <h4 class="text-info">
                                                        <?php echo number_format($tank['capacity_liters'], 2); ?> L
                                                    </h4>
                                                    <small class="text-muted">
                                                        <?php echo number_format($tank['capacity_liters'] * 1000, 0); ?> ML
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <div class="card bg-light">
                                                <div class="card-body p-3">
                                                    <h6 class="card-title">Available Space</h6>
                                                    <h4 class="text-success">
                                                        <?php echo number_format($tank['capacity_liters'] - $tank['current_level_liters'], 2); ?> L
                                                    </h4>
                                                    <small class="text-muted">
                                                        <?php echo number_format(($tank['capacity_liters'] - $tank['current_level_liters']) * 1000, 0); ?> ML
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <div class="card bg-light">
                                                <div class="card-body p-3">
                                                    <h6 class="card-title">Status</h6>
                                                    <h5>
                                                        <?php if ($percentage >= 80): ?>
                                                            <span class="badge bg-success">Full</span>
                                                        <?php elseif ($percentage >= 50): ?>
                                                            <span class="badge bg-primary">Good</span>
                                                        <?php elseif ($percentage >= 30): ?>
                                                            <span class="badge bg-warning">Medium</span>
                                                        <?php elseif ($percentage >= 10): ?>
                                                            <span class="badge bg-orange">Low</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Critical</span>
                                                        <?php endif; ?>
                                                    </h5>
                                                    <small class="text-muted">
                                                        <?php echo number_format($percentage, 1); ?>% full
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Usage Prediction -->
                                <div class="usage-prediction mt-3">
                                    <h6>Usage Information</h6>
                                    <div class="card">
                                        <div class="card-body">
                                            <?php
                                            // Calculate estimated transactions remaining based on real average
                                            $remaining_transactions = floor($tank['current_level_liters'] / $avg_transaction);
                                            $estimated_days = $remaining_transactions > 0 ? round($remaining_transactions / max($today_stats['transaction_count'], 1), 1) : 0;
                                            ?>
                                            <div class="row text-center">
                                                <div class="col-6">
                                                    <h6 class="text-primary"><?php echo $remaining_transactions; ?></h6>
                                                    <small>Est. Transactions</small>
                                                </div>
                                                <div class="col-6">
                                                    <h6 class="text-info"><?php echo $estimated_days; ?>d</h6>
                                                    <small>Est. Duration</small>
                                                </div>
                                            </div>
                                            <small class="text-muted d-block mt-2">
                                                Based on avg <?php echo $avg_transaction; ?>L per transaction<br>
                                                and <?php echo $today_stats['transaction_count']; ?> transactions today
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Last Updated -->
                <div class="card-footer text-muted d-flex justify-content-between">
                    <div>
                        <i class="bi bi-clock"></i>
                        Last updated: <?php echo $tank['last_updated']; ?>
                    </div>
                    <div>
                        <button class="btn btn-sm btn-outline-primary" onclick="refreshTankLevel()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh Now
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>


<style>
.tank-level {
    background: linear-gradient(to top, #28a745, #20c997);
    border-radius: 0 0 7px 7px;
    transition: height 0.5s ease;
}

.tank-level.bg-warning {
    background: linear-gradient(to top, #ffc107, #fd7e14);
}

.tank-level.bg-danger {
    background: linear-gradient(to top, #dc3545, #e83e8c);
}

.bg-orange {
    background-color: #fd7e14 !important;
}

.capacity-markings div {
    border-right: 2px solid #666;
    padding-right: 5px;
    font-size: 10px;
}

.tank-container {
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.progress-bar {
    font-weight: bold;
    transition: width 0.5s ease;
}

.card {
    transition: transform 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
}
</style>

<script>
function refreshTankLevel() {
    // Show loading state
    const refreshBtn = event?.target || document.querySelector('button[onclick="refreshTankLevel()"]');
    const originalText = refreshBtn.innerHTML;
    refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise spin"></i> Refreshing...';
    refreshBtn.disabled = true;
    
    location.reload();
}

// Auto-refresh every 1 seconds
setInterval(function() {
    // Only auto-refresh if not in the middle of a transaction
    if (!document.querySelector('.modal.show')) {
        location.reload();
    }
}, 1000);

// Add spinning animation
const style = document.createElement('style');
style.textContent = `
    .spin {
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);
</script>

<?php include 'includes/footer.php'; ?>