<?php
header('Content-Type: application/json');
include '../config/database.php';

$sql = "SELECT price_per_liter FROM price_settings ORDER BY updated_at DESC LIMIT 1";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode(['price_per_liter' => $row['price_per_liter']]);
} else {
    echo json_encode(['price_per_liter' => 150.00]);
}
?>