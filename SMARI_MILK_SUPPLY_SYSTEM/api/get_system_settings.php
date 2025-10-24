<?php
header('Content-Type: application/json');
include '../config/database.php';

try {
    // Get current price
    $sql_price = "SELECT price_per_liter FROM price_settings ORDER BY updated_at DESC LIMIT 1";
    $result_price = $conn->query($sql_price);
    $price_data = $result_price->fetch_assoc();
    
    // Get system settings
    $sql_settings = "SELECT * FROM system_settings LIMIT 1";
    $result_settings = $conn->query($sql_settings);
    
    if ($result_settings->num_rows > 0) {
        $settings_data = $result_settings->fetch_assoc();
    } else {
        // Default settings if table doesn't exist
        $settings_data = [
            'min_milk_quality' => 3.0,
            'max_milk_quality' => 4.5,
            'flow_calibration' => 450
        ];
    }
    
    $response = [
        'price_per_liter' => $price_data['price_per_liter'] ?? 150.00,
        'min_milk_quality' => $settings_data['min_milk_quality'],
        'max_milk_quality' => $settings_data['max_milk_quality'],
        'flow_calibration' => $settings_data['flow_calibration']
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'price_per_liter' => 150.00,
        'min_milk_quality' => 3.0,
        'max_milk_quality' => 4.5,
        'flow_calibration' => 450
    ]);
}
?>