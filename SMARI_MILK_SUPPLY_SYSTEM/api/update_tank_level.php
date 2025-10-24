<?php
include '../config/database.php';

// Get values from POST
$tank_id = $_POST['tank_id'] ?? 1;

// Match the names sent from ESP32
$current_level_liters = isset($_POST['current_level_liters']) ? floatval($_POST['current_level_liters']) : 0;
$current_level_percent = isset($_POST['current_level_percent']) ? floatval($_POST['current_level_percent']) : 0;

// Update both liters and percent in the database
$sql = "UPDATE milk_tanks 
        SET current_level_liters = ?, current_level_percent = ? 
        WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ddi", $current_level_liters, $current_level_percent, $tank_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Tank level updated",
        "liters" => $current_level_liters,
        "percent" => $current_level_percent
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Error updating tank level",
        "error" => $stmt->error
    ]);
}
?>
