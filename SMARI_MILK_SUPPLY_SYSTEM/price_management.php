<?php
include 'config/database.php';
include 'includes/header.php';

if ($_POST) {
    if (isset($_POST['update_price'])) {
        $new_price = $_POST['price_per_liter'];
        $user_id = 1; // Admin user
        
        $sql = "INSERT INTO price_settings (price_per_liter, updated_by) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("di", $new_price, $user_id);
        
        if ($stmt->execute()) {
            $success = "Price updated successfully to RWF " . number_format($new_price, 2) . " per liter";
        } else {
            $error = "Failed to update price";
        }
    }
    
    if (isset($_POST['update_quality'])) {
        $min_quality = $_POST['min_quality'];
        $max_quality = $_POST['max_quality'];
        
        $sql = "UPDATE system_settings SET min_milk_quality = ?, max_milk_quality = ? WHERE id = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("dd", $min_quality, $max_quality);
        
        if ($stmt->execute()) {
            $quality_success = "Milk quality standards updated successfully";
        } else {
            $quality_error = "Failed to update milk quality standards";
        }
    }
}

// Get current price
$sql = "SELECT price_per_liter FROM price_settings ORDER BY updated_at DESC LIMIT 1";
$result = $conn->query($sql);
$current_price = $result->fetch_assoc()['price_per_liter'];

// Get milk quality settings
$sql = "SELECT * FROM system_settings LIMIT 1";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $settings = $result->fetch_assoc();
} else {
    // Insert default settings
    $sql = "INSERT INTO system_settings (min_milk_quality, max_milk_quality, flow_calibration) VALUES (3.0, 4.5, 450)";
    $conn->query($sql);
    $settings = ['min_milk_quality' => 3.0, 'max_milk_quality' => 4.5, 'flow_calibration' => 450];
}

// Get recent price history
$sql = "SELECT ps.*, u.username 
        FROM price_settings ps 
        LEFT JOIN users u ON ps.updated_by = u.id 
        ORDER BY ps.updated_at DESC 
        LIMIT 10";
$price_history = $conn->query($sql);
?>

<div class="container-fluid">
    <div class="row">
        <!-- Current Price Display -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Current Pricing</h5>
                </div>
                <div class="card-body text-center">
                    <h1 class="text-primary">RWF <?php echo number_format($current_price, 2); ?></h1>
                    <p class="text-muted">Price per Liter</p>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="bi bi-info-circle"></i>
                            1 Liter = 1000 ML<br>
                            Flow Sensor: <?php echo $settings['flow_calibration']; ?> pulses/liter
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Update Price -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Update Price</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label for="price" class="form-label">New Price per Liter (RWF)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="price" 
                                   name="price_per_liter" value="<?php echo $current_price; ?>" required>
                            <div class="form-text">
                                This will affect all new transactions immediately.
                            </div>
                        </div>
                        <button type="submit" name="update_price" class="btn btn-primary w-100">
                            <i class="bi bi-currency-exchange"></i> Update Price
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Milk Quality Standards -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Milk Quality Standards</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($quality_success)): ?>
                        <div class="alert alert-success"><?php echo $quality_success; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($quality_error)): ?>
                        <div class="alert alert-danger"><?php echo $quality_error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label for="min_quality" class="form-label">Minimum Quality Standard</label>
                            <input type="number" step="0.1" class="form-control" id="min_quality" 
                                   name="min_quality" value="<?php echo $settings['min_milk_quality']; ?>" required>
                            <div class="form-text">
                                Minimum acceptable milk quality level
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="max_quality" class="form-label">Maximum Quality Standard</label>
                            <input type="number" step="0.1" class="form-control" id="max_quality" 
                                   name="max_quality" value="<?php echo $settings['max_milk_quality']; ?>" required>
                            <div class="form-text">
                                Maximum acceptable milk quality level
                            </div>
                        </div>
                        <button type="submit" name="update_quality" class="btn btn-warning w-100">
                            <i class="bi bi-droplet"></i> Update Quality Standards
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Price Calculator -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5>Price Calculator</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Enter Amount (RWF)</label>
                                <input type="number" class="form-control" id="calc_amount" 
                                       placeholder="Enter amount in RWF">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Or Enter Quantity</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="calc_quantity" 
                                           placeholder="Enter quantity" step="0.001">
                                    <select class="form-select" id="quantity_unit" style="max-width: 100px;">
                                        <option value="liters">Liters</option>
                                        <option value="ml">ML</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">&nbsp;</label>
                                <div>
                                    <button class="btn btn-success w-100" onclick="calculatePrice()">
                                        <i class="bi bi-calculator"></i> Calculate
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div id="calculation_result" class="mt-3" style="display: none;">
                        <div class="alert alert-info">
                            <h6>Calculation Result:</h6>
                            <div id="result_details"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Price History -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5>Price History</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Price (RWF/L)</th>
                                    <th>Updated By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $price_history->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['updated_at']; ?></td>
                                    <td class="fw-bold"><?php echo number_format($row['price_per_liter'], 2); ?></td>
                                    <td><?php echo $row['username'] ?? 'System'; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function calculatePrice() {
    const pricePerLiter = <?php echo $current_price; ?>;
    const amount = parseFloat(document.getElementById('calc_amount').value);
    const quantity = parseFloat(document.getElementById('calc_quantity').value);
    const unit = document.getElementById('quantity_unit').value;
    
    let resultHtml = '';
    
    if (amount > 0) {
        // Calculate quantity from amount
        const liters = amount / pricePerLiter;
        const ml = liters * 1000;
        const flowPulses = Math.round(liters * <?php echo $settings['flow_calibration']; ?>);
        
        resultHtml = `
            <strong>Amount:</strong> RWF ${amount.toFixed(2)}<br>
            <strong>You will receive:</strong><br>
            - ${liters.toFixed(3)} Liters<br>
            - ${ml.toFixed(0)} ML<br>
            <strong>Flow Sensor Pulses:</strong> ${flowPulses} pulses<br>
            <strong>Unit Price:</strong> RWF ${pricePerLiter.toFixed(2)}/L
        `;
    } else if (quantity > 0) {
        // Calculate amount from quantity
        let liters = quantity;
        if (unit === 'ml') {
            liters = quantity / 1000;
        }
        
        const totalAmount = liters * pricePerLiter;
        const ml = liters * 1000;
        const flowPulses = Math.round(liters * <?php echo $settings['flow_calibration']; ?>);
        
        resultHtml = `
            <strong>Quantity:</strong> ${quantity.toFixed(3)} ${unit}<br>
            <strong>Total Amount:</strong> RWF ${totalAmount.toFixed(2)}<br>
            <strong>Equivalent:</strong> ${liters.toFixed(3)} L (${ml.toFixed(0)} ML)<br>
            <strong>Flow Sensor Pulses:</strong> ${flowPulses} pulses<br>
            <strong>Unit Price:</strong> RWF ${pricePerLiter.toFixed(2)}/L
        `;
    } else {
        alert('Please enter either amount or quantity');
        return;
    }
    
    document.getElementById('result_details').innerHTML = resultHtml;
    document.getElementById('calculation_result').style.display = 'block';
}

// Auto-calculate when inputs change
document.getElementById('calc_amount').addEventListener('input', function() {
    if (this.value > 0) {
        document.getElementById('calc_quantity').value = '';
    }
});

document.getElementById('calc_quantity').addEventListener('input', function() {
    if (this.value > 0) {
        document.getElementById('calc_amount').value = '';
    }
});
</script>

<?php include 'includes/footer.php'; ?>