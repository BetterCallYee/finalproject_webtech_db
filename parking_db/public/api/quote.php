<?php
require_once __DIR__ . '/../../inc/util.php';
require __DIR__ . '/../../inc/db.php';
$input = json_decode(file_get_contents('php://input'), true);
$lot_id = (int)($input['lot_id'] ?? 0);
$vehicle_type = $input['vehicle_type'] ?? 'car';
$start_time = $input['start_time'] ?? '';
$end_time = $input['end_time'] ?? '';
header('Content-Type: application/json');
if (!$lot_id || !$vehicle_type || !$start_time || !$end_time) {
    echo json_encode(['ok' => false, 'error' => 'ข้อมูลไม่ครบ']);
    exit;
}
$rate = get_rate($pdo, $lot_id, $vehicle_type);
if (!$rate) {
    echo json_encode(['ok' => false, 'error' => 'ไม่พบเรทราคา']);
    exit;
}
$amount = calculate_price($vehicle_type, $start_time, $end_time, $rate);
echo json_encode(['ok' => true, 'amount' => $amount]);
