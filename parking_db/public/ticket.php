<?php require_once __DIR__ . '/../inc/util.php';
include '_header.php';
require __DIR__ . '/../inc/db.php';
$res_id = (int)($_GET['res_id'] ?? 0);
$st = $pdo->prepare("SELECT t.*, r.vehicle_type, s.label, l.name lotname
  FROM ticket t
  JOIN reservation r ON r.res_id=t.res_id
  JOIN spot s ON s.spot_id=t.spot_id
  JOIN lot l ON l.lot_id=s.lot_id
  WHERE t.res_id=?");
$st->execute([$res_id]);
$t = $st->fetch();
if (!$t) {
  echo '<div class="card">ไม่พบตั๋ว</div>';
  include '_footer.php';
  exit;
}
?>
<div class="card">
  <h2>Reservation ticket</h2>
  <p><strong>Lot</strong> <?= h($t['lotname']) ?> | <strong>Channe</strong> #<?= h($t['label']) ?></p>
  <p><strong>Vehicle</strong> <?= h($t['vehicle_type']) ?> | <strong>Time</strong> <?= h($t['checkin_time']) ?> → <?= h($t['checkout_time']) ?></p>
  <p><strong>Payment amount</strong> <?= h($t['amount']) ?> THB</p>
  <p><a style="margin-top:8px; font-weight: 700; padding: 8px 12px; color:white; text-decoration: none; background-color: #121623; border-radius: 10px;" href="payments.php?ticket_id=<?= h($t['ticket_id']) ?>">Pay/Upload slip</a></p>
</div>
<?php include '_footer.php'; ?>