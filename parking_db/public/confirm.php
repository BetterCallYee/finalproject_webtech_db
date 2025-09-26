<?php
require_once __DIR__.'/../inc/util.php';
require_once __DIR__.'/../inc/auth.php';
require_login();
csrf_check();
require __DIR__.'/../inc/db.php';
$config = require __DIR__.'/../inc/config.php';
$uid = current_user()['user_id'];

$spot_id = (int)($_POST['spot_id'] ?? 0);
$lot_id = (int)($_POST['lot_id'] ?? 0);
$vehicle_type = $_POST['vehicle_type'] ?? 'car';
$vehicle_id = (int)($_POST['vehicle_id'] ?? 0);
$start_time = $_POST['start_time'] ?? '';
$end_time = $_POST['end_time'] ?? '';

if(!$spot_id || !$lot_id || !$start_time || !$end_time){ die('ข้อมูลไม่ครบ'); }

$hold_until = date('Y-m-d H:i:s', time() + ((int)$config['app']['hold_minutes']*60));

$st = $pdo->prepare("SELECT s.spot_id, s.status, s.lot_id FROM spot s WHERE s.spot_id=?");
$st->execute([$spot_id]); $spot = $st->fetch();
if(!$spot || (int)$spot['lot_id'] !== $lot_id){ die('Spot ไม่ตรงกับล็อต'); }

// If user selected a saved vehicle, validate ownership and sync type
if ($vehicle_id) {
  $vst = $pdo->prepare("SELECT vehicle_id, user_id, plate, type FROM vehicle WHERE vehicle_id=? AND user_id=?");
  $vst->execute([$vehicle_id, $uid]);
  $veh = $vst->fetch();
  if (!$veh) { die('Invalid vehicle selected.'); }
  $vehicle_type = $veh['type'];
}

$st = $pdo->prepare("INSERT INTO reservation (user_id, spot_id, vehicle_type, start_time, end_time, status, hold_expires_at)
VALUES (?,?,?,?,?,'hold',?)");
$st->execute([$uid, $spot_id, $vehicle_type, $start_time, $end_time, $hold_until]);
$res_id = $pdo->lastInsertId();

$rate = get_rate($pdo, $lot_id, $vehicle_type);
$amount = calculate_price($vehicle_type, $start_time, $end_time, $rate);

$pdo->beginTransaction();
try{
  $chk = $pdo->prepare("SELECT COUNT(*) FROM reservation
    WHERE spot_id=? AND status IN ('hold','confirmed')
    AND NOT (end_time <= ? OR start_time >= ?)");
  $chk->execute([$spot_id, $start_time, $end_time]);
  if((int)$chk->fetchColumn() > 1){
    throw new Exception('ช่องนี้ถูกจองทับซ้อน');
  }
  $pdo->prepare("UPDATE reservation SET status='confirmed' WHERE res_id=?")->execute([$res_id]);
  $pdo->prepare("UPDATE spot SET status='reserved' WHERE spot_id=?")->execute([$spot_id]);
  $pdo->prepare("INSERT INTO ticket (res_id, spot_id, checkin_time, checkout_time, amount) VALUES (?,?,?,?,?)")
      ->execute([$res_id, $spot_id, $start_time, $end_time, $amount]);
  $pdo->commit();
  // Audit reservation creation with optional vehicle context
  audit($pdo, 'reservation_create', [
    'res_id' => (int)$res_id,
    'spot_id' => (int)$spot_id,
    'lot_id' => (int)$lot_id,
    'vehicle_type' => $vehicle_type,
    'vehicle_id' => $vehicle_id ?: null
  ], $uid);
} catch(Exception $e){
  $pdo->rollBack();
  die('ยืนยันไม่ได้: ' . h($e->getMessage()));
}

header("Location: ticket.php?res_id=".$res_id);
