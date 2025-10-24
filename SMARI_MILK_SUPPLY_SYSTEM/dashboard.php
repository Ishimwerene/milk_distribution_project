<?php 
include 'config/database.php';
include 'includes/header.php';

// Initialize variables with default values
$tank_data = [];
$recent_transactions = [];
$today_stats = ['total_sales' => 0, 'total_quantity' => 0, 'transaction_count' => 0];
$current_price = 150.00;
$available_milk = 0;

try {
    // Get tank data
    $sql = "SELECT * FROM milk_tanks WHERE id = 1";
    $result = $conn->query($sql);
    if ($result) {
        $tank_data = $result->fetch_all(MYSQLI_ASSOC);
        $available_milk = $tank_data[0]['current_level_percent'] ?? 0;
    }
    
    // Get recent transactions with proper price per liter
    $sql = "SELECT t.*, 
                   (SELECT price_per_liter FROM price_settings ORDER BY updated_at DESC LIMIT 1) as price_per_liter
            FROM transactions t 
            ORDER BY t.transaction_time DESC 
            LIMIT 10";
    $result = $conn->query($sql);
    if ($result) {
        $recent_transactions = $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get today's statistics
    $today = date('Y-m-d');
    $sql = "SELECT 
                COUNT(*) as transaction_count,
                SUM(amount_paid) as total_sales,
                SUM(milk_quantity) as total_quantity
            FROM transactions 
            WHERE DATE(transaction_time) = '$today'";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $today_stats = $result->fetch_assoc();
        // Ensure values are not null
        $today_stats['total_sales'] = $today_stats['total_sales'] ?? 0;
        $today_stats['total_quantity'] = $today_stats['total_quantity'] ?? 0;
        $today_stats['transaction_count'] = $today_stats['transaction_count'] ?? 0;
    }
    
    // Get current price
    $sql = "SELECT price_per_liter FROM price_settings ORDER BY updated_at DESC LIMIT 1";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $price_data = $result->fetch_assoc();
        $current_price = $price_data['price_per_liter'] ?? 150.00;
    }
    
} catch (Exception $e) {
    $error = "Error fetching data: " . $e->getMessage();
}
?>



<div class="container-fluid">
    <!-- Display Error if any -->
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i>
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Tank Status -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-droplet-half"></i>
                        Tank Status
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($tank_data)): ?>
                        <?php foreach($tank_data as $tank): ?>
                            <?php 
                            $percentage = ($tank['current_level_liters'] / $tank['capacity_liters']) * 100;
                            $bg_color = $percentage > 50 ? 'bg-success' : ($percentage > 20 ? 'bg-warning' : 'bg-danger');
                            ?>
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0">
                                        <i class="bi bi-droplet"></i>
                                        <?php echo htmlspecialchars($tank['tank_name']); ?>
                                    </h6>
                                    <span class="badge <?php echo $bg_color; ?>">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </span>
                                </div>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar <?php echo $bg_color; ?> progress-bar-striped progress-bar-animated" 
                                         style="width: <?php echo $percentage; ?>%">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <i class="bi bi-droplet"></i>
                                        <?php echo number_format($tank['current_level_liters'], 2); ?> L / 
                                        <?php echo number_format($tank['capacity_liters'], 2); ?> L
                                    </small>
                                    <br>
                                    <small class="text-muted">
                                        <i class="bi bi-arrow-left-right"></i>
                                        Available: <?php echo number_format($tank['capacity_liters'] - $tank['current_level_liters'], 2); ?> L
                                    </small>
                                </div>
                            </div>
                            <hr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-droplet display-4"></i>
                            <p class="mt-3">No tank data available</p>
                            <a href="tank_management.php" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-circle"></i> Add Tank
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history"></i>
                        Recent Transactions
                    </h5>
                    <a href="transactions.php" class="btn btn-light btn-sm">
                        <i class="bi bi-arrow-right"></i> View All
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_transactions)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Amount (RWF)</th>
                                        <th>Quantity</th>
                                        <th>Unit Price</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recent_transactions as $transaction): ?>
                                        <tr>
                                            <td>
                                                <small>
                                                    <?php echo date('M j, Y', strtotime($transaction['transaction_time'])); ?><br>
                                                    <?php echo date('H:i:s', strtotime($transaction['transaction_time'])); ?>
                                                </small>
                                            </td>
                                            <td class="fw-bold text-success">
                                                RWF <?php echo number_format($transaction['amount_paid'], 2); ?>
                                            </td>
                                            <td>
                                                <?php echo number_format($transaction['milk_quantity'], 2); ?> L<br>
                                                <small class="text-muted">
                                                    <?php echo number_format($transaction['milk_quantity'] * 1000, 0); ?> ML
                                                </small>
                                            </td>
                                            <td>
                                                RWF <?php echo number_format($transaction['price_per_liter'], 2); ?><br>
                                                <small class="text-muted">per liter</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle"></i> Completed
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-receipt display-1"></i>
                            <h5 class="mt-3">No Transactions Yet</h5>
                            <p>Transactions will appear here once customers start using the system.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mt-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">
                                <i class="bi bi-cash-coin"></i>
                                Today's Sales
                            </h5>
                            <h2 class="mb-0">RWF <?php echo number_format($today_stats['total_sales'], 2); ?></h2>
                            <small>
                                <i class="bi bi-graph-up"></i>
                                <?php echo $today_stats['transaction_count']; ?> transactions
                            </small>
                        </div>
                        <i class="bi bi-currency-dollar display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">
                                <i class="bi bi-droplet"></i>
                                Today's Quantity
                            </h5>
                            <h2 class="mb-0"><?php echo number_format($today_stats['total_quantity'], 2); ?> L</h2>
                            <small>
                                <i class="bi bi-water"></i>
                                <?php echo number_format($today_stats['total_quantity'] * 1000, 0); ?> ML
                            </small>
                        </div>
                        <i class="bi bi-droplet display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">
                                <i class="bi bi-tag"></i>
                                Current Price
                            </h5>
                            <h2 class="mb-0">RWF <?php echo number_format($current_price, 2); ?></h2>
                            <small>
                                <i class="bi bi-percent"></i>
                                Per liter
                            </small>
                        </div>
                        <i class="bi bi-currency-exchange display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">
                                <i class="bi bi-database"></i>
                                Available Milk
                            </h5>
                            <h2 class="mb-0"><?php echo number_format($available_milk, 2); ?> L</h2>
                            <small>
                                <i class="bi bi-box"></i>
                                In storage
                            </small>
                        </div>
                        <i class="bi bi-database display-6 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Info -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-info-circle"></i>
                        System Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4">
                            <div class="p-3">
                                <i class="bi bi-cpu display-4 text-primary"></i>
                                <h5 class="mt-2">System Status</h5>
                                <span class="badge bg-success">Online</span>
                                <p class="text-muted mt-2">All systems operational</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3">
                                <i class="bi bi-clock display-4 text-warning"></i>
                                <h5 class="mt-2">Last Update</h5>
                                <span class="fw-bold"><?php echo date('M j, Y H:i:s'); ?></span>
                                <p class="text-muted mt-2">Auto-refreshing</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3">
                                <i class="bi bi-person display-4 text-info"></i>
                                <h5 class="mt-2">Logged in as</h5>
                                <span class="fw-bold">Admin</span>
                                <p class="text-muted mt-2">Full access</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh the page every 30 seconds to get updated data
setTimeout(function() {
    location.reload();
}, 30000);

// Add some interactivity
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to cards
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.style.transition = 'transform 0.2s ease, box-shadow 0.2s ease';
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 8px 25px rgba(0,0,0,0.15)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '';
        });
    });
});
</script>

<style>
.card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.progress {
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
}

.table th {
    border-top: none;
    font-weight: 600;
}

.badge {
    font-size: 0.75em;
}
</style>

<?php include 'includes/footer.php'; ?>