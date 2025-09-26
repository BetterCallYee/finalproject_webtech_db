<?php require_once __DIR__ . '/../inc/util.php';
require_once __DIR__ . '/../inc/auth.php';
require_login();
include '_header.php';
require __DIR__ . '/../inc/db.php';
$uid = current_user()['user_id'];
$rows = $pdo->prepare("SELECT r.res_id, s.label, l.name lot, r.start_time, r.end_time, r.status,
  (SELECT amount FROM ticket t WHERE t.res_id=r.res_id) amount
  FROM reservation r
  JOIN spot s ON s.spot_id=r.spot_id
  JOIN lot l ON l.lot_id=s.lot_id
  WHERE r.user_id=? ORDER BY r.res_id DESC");
$rows->execute([$uid]);
?>
<div style="margin: 5% 0px;">
  <div class="card" style="max-width:50% 0px;margin:auto; background-color: #0f1219;">
    <h2 style="color: white; margin: 24px 12px 24px 12px; font-weight: 700;">Booking history</h2>
    <div style="margin: 0px 12px;">
      <table class="table" style="margin:0px 0px 24px 0px;">
        <tr>
          <th style="font-weight:700;">Lot/Channel</th>
          <th style="font-weight:700;">Time</th>
          <th style="font-weight:700;">Status</th>
          <th style="font-weight:700;">Total</th>
          <th style="font-weight:700;">Ticket</th>
        </tr>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= h($r['lot']) ?> #<?= h($r['label']) ?></td>
            <td><?= h($r['start_time']) ?> → <?= h($r['end_time']) ?></td>
            <td><?= h($r['status']) ?></td>
            <td><?= h($r['amount'] ?? '-') ?></td>
            <td><?php if ($r['status'] === 'confirmed'): ?><a href="ticket.php?res_id=<?= h($r['res_id']) ?>">Open</a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>

<?php include '_footer.php'; ?>