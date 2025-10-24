<?php
header('Content-Type: application/json');
include '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

$user_id = $data['user_id'] ?? 1;
$tank_id = $data['tank_id'] ?? 1;
$amount_paid = $data['amount_paid'];
$milk_quantity = $data['milk_quantity'];
$flow_pulses = $data['flow_pulses'];

$sql = "INSERT INTO transactions (user_id, tank_id, amount_paid, milk_quantity, flow_sensor_pulses) 
        VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iiddi", $user_id, $tank_id, $amount_paid, $milk_quantity, $flow_pulses);

if ($stmt->execute()) {
    // Update tank level
    $update_sql = "UPDATE milk_tanks SET current_level_liters = current_level_liters - ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("di", $milk_quantity, $tank_id);
    $update_stmt->execute();
    
    echo json_encode(['status' => 'success', 'message' => 'Transaction recorded']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to record transaction']);
}
?>