<?php
header('Content-Type: application/json');
include '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

// Assign values from ESP payload (fix key names)
$user_id = $data['user_id'] ?? 1;
$tank_id = $data['tank_id'] ?? 1;
$amount_paid = $data['amount_paid'] ?? 0;
$milk_quantity = $data['milk_quantity_l'] ?? 0; // match JSON from ESP
$flow_pulses = $data['flow_pulses'] ?? 0;
$milk_quality = $data['milk_quality'] ?? null;
$flow_ml = $data['flow_ml'] ?? 0;

// Prepare statement
$sql = "INSERT INTO transactions 
        (user_id, tank_id, amount_paid, milk_quantity, flow_sensor_pulses, milk_quality, flow_ml) 
        VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

// bind_param: i=int, d=double, s=string
// use "d" for float/decimal, "i" for int
if ($milk_quality === null) {
    // if milk_quality is null, use NULL in SQL
    $sql = "INSERT INTO transactions 
            (user_id, tank_id, amount_paid, milk_quantity, flow_sensor_pulses, milk_quality, flow_ml) 
            VALUES (?, ?, ?, ?, ?, NULL, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iidiii", $user_id, $tank_id, $amount_paid, $milk_quantity, $flow_pulses, $flow_ml);
} else {
    $stmt->bind_param("iididii", $user_id, $tank_id, $amount_paid, $milk_quantity, $flow_pulses, $milk_quality, $flow_ml);
}

// Execute
if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Transaction recorded']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to record transaction', 'error' => $stmt->error]);
}
?>
