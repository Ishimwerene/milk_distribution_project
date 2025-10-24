<?php
include 'config/database.php';
include 'includes/header.php';

// Calculate totals for different time periods
$today = date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week'));
$month_start = date('Y-m-01');

// Today's total
$sql_today = "SELECT SUM(amount_paid) as total_amount, SUM(milk_quantity) as total_quantity 
              FROM transactions 
              WHERE DATE(transaction_time) = '$today'";
$result_today = $conn->query($sql_today);
$today_totals = $result_today->fetch_assoc();

// This week's total
$sql_week = "SELECT SUM(amount_paid) as total_amount, SUM(milk_quantity) as total_quantity 
             FROM transactions 
             WHERE DATE(transaction_time) >= '$week_start'";
$result_week = $conn->query($sql_week);
$week_totals = $result_week->fetch_assoc();

// This month's total
$sql_month = "SELECT SUM(amount_paid) as total_amount, SUM(milk_quantity) as total_quantity 
              FROM transactions 
              WHERE DATE(transaction_time) >= '$month_start'";
$result_month = $conn->query($sql_month);
$month_totals = $result_month->fetch_assoc();

// All time total
$sql_all = "SELECT SUM(amount_paid) as total_amount, SUM(milk_quantity) as total_quantity 
            FROM transactions";
$result_all = $conn->query($sql_all);
$all_totals = $result_all->fetch_assoc();
?>

<div class="container-fluid">
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Today</h6>
                            <h4>RWF <?php echo number_format($today_totals['total_amount'] ?? 0, 0); ?></h4>
                            <small><?php echo number_format($today_totals['total_quantity'] ?? 0, 1); ?> L</small>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-calendar-day fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">This Week</h6>
                            <h4>RWF <?php echo number_format($week_totals['total_amount'] ?? 0, 0); ?></h4>
                            <small><?php echo number_format($week_totals['total_quantity'] ?? 0, 1); ?> L</small>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-calendar-week fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">This Month</h6>
                            <h4>RWF <?php echo number_format($month_totals['total_amount'] ?? 0, 0); ?></h4>
                            <small><?php echo number_format($month_totals['total_quantity'] ?? 0, 1); ?> L</small>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-calendar-month fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">All Time</h6>
                            <h4>RWF <?php echo number_format($all_totals['total_amount'] ?? 0, 0); ?></h4>
                            <small><?php echo number_format($all_totals['total_quantity'] ?? 0, 1); ?> L</small>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-graph-up fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="card mb-4">
        <div class="card-header">
            <h5>Filter Transactions</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">From Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" 
                           value="<?php echo $_GET['start_date'] ?? $week_start; ?>">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">To Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" 
                           value="<?php echo $_GET['end_date'] ?? $today; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="transactions.php" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Quick Filters</label>
                    <div>
                        <a href="?start_date=<?php echo $today; ?>&end_date=<?php echo $today; ?>" class="btn btn-outline-primary btn-sm">Today</a>
                        <a href="?start_date=<?php echo $week_start; ?>&end_date=<?php echo $today; ?>" class="btn btn-outline-success btn-sm">This Week</a>
                        <a href="?start_date=<?php echo $month_start; ?>&end_date=<?php echo $today; ?>" class="btn btn-outline-info btn-sm">This Month</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Transaction History</h5>
            <div>
                <?php if(isset($_GET['start_date']) && isset($_GET['end_date'])): ?>
                    <span class="badge bg-primary">
                        <?php echo $_GET['start_date']; ?> to <?php echo $_GET['end_date']; ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <?php
            // Build query with filters
            $where_conditions = [];
            $params = [];
            
            if(isset($_GET['start_date']) && !empty($_GET['start_date'])) {
                $where_conditions[] = "DATE(t.transaction_time) >= ?";
                $params[] = $_GET['start_date'];
            }
            
            if(isset($_GET['end_date']) && !empty($_GET['end_date'])) {
                $where_conditions[] = "DATE(t.transaction_time) <= ?";
                $params[] = $_GET['end_date'];
            }
            
            $where_sql = "";
            if(!empty($where_conditions)) {
                $where_sql = "WHERE " . implode(" AND ", $where_conditions);
            }
            
            $sql = "SELECT t.*, p.price_per_liter 
                    FROM transactions t 
                    LEFT JOIN price_settings p ON t.id = (SELECT id FROM price_settings ORDER BY updated_at DESC LIMIT 1)
                    $where_sql
                    ORDER BY t.transaction_time DESC";
            
            $stmt = $conn->prepare($sql);
            if(!empty($params)) {
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            // Calculate filtered total
            $filtered_total = 0;
            $filtered_quantity = 0;
            $transactions_data = [];
            while($row = $result->fetch_assoc()) {
                $transactions_data[] = $row;
                $filtered_total += $row['amount_paid'];
                $filtered_quantity += $row['milk_quantity'];
            }
            ?>
            
            <!-- Filtered Summary -->
            <?php if(isset($_GET['start_date']) || isset($_GET['end_date'])): ?>
            <div class="alert alert-info">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Filtered Total:</strong> RWF <?php echo number_format($filtered_total, 2); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Total Quantity:</strong> <?php echo number_format($filtered_quantity, 2); ?> Liters
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <table class="table table-striped table-hover" id="transactionsTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Date & Time</th>
                        <th>Amount (RWF)</th>
                        <th>Quantity (L)</th>
                        <th>Unit Price</th>
                        <th>Total Value</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $counter = 1;
                    foreach($transactions_data as $row) {
                        $total_value = $row['milk_quantity'] * $row['price_per_liter'];
                        echo '<tr>
                                <td>'.$counter.'</td>
                                <td>'.date('M j, Y H:i', strtotime($row['transaction_time'])).'</td>
                                <td class="fw-bold">'.number_format($row['amount_paid'], 2).'</td>
                                <td>'.number_format($row['milk_quantity'], 2).'</td>
                                <td>'.number_format($row['price_per_liter'], 2).'</td>
                                <td class="text-success fw-bold">'.number_format($total_value, 2).'</td>
                                <td><span class="badge bg-success">'.$row['status'].'</span></td>
                              </tr>';
                        $counter++;
                    }
                    
                    if(empty($transactions_data)) {
                        echo '<tr><td colspan="7" class="text-center text-muted py-4">No transactions found for the selected period.</td></tr>';
                    }
                    ?>
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <th colspan="2" class="text-end">Total:</th>
                        <th class="text-primary">RWF <?php echo number_format($filtered_total, 2); ?></th>
                        <th><?php echo number_format($filtered_quantity, 2); ?> L</th>
                        <th>-</th>
                        <th class="text-success">RWF <?php echo number_format($filtered_total, 2); ?></th>
                        <th>-</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<!--
 Export Buttons 
<div class="fixed-bottom m-3">
    <div class="btn-group shadow">
        <button class="btn btn-success" onclick="exportToExcel()">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </button>
        <button class="btn btn-danger" onclick="printTable()">
            <i class="bi bi-printer"></i> Print
        </button>
    </div>
</div>
                -->
<script>
$(document).ready(function() {
    $('#transactionsTable').DataTable({
        "order": [[1, "desc"]],
        "pageLength": 25,
        "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        "language": {
            "search": "Search transactions:",
            "lengthMenu": "Show _MENU_ entries",
            "info": "Showing _START_ to _END_ of _TOTAL_ transactions",
            "infoEmpty": "Showing 0 to 0 of 0 transactions",
            "paginate": {
                "previous": "Previous",
                "next": "Next"
            }
        }
    });
});

function exportToExcel() {
    // Simple table export (you can enhance this with proper Excel export library)
    let table = document.getElementById('transactionsTable');
    let html = table.outerHTML;
    let url = 'data:application/vnd.ms-excel,' + escape(html);
    let link = document.createElement('a');
    link.href = url;
    link.download = 'transactions_<?php echo date('Y-m-d'); ?>.xls';
    link.click();
}

function printTable() {
    window.print();
}
</script>

<style>
@media print {
    .card-header, .btn-group, .alert, .fixed-bottom {
        display: none !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    table {
        font-size: 12px;
    }
}

.table th {
    background-color: #343a40;
    color: white;
}

.fixed-bottom {
    right: 20px;
    bottom: 20px;
}
</style>

<?php include 'includes/footer.php'; ?>