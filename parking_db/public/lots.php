<?php require_once __DIR__ . '/../inc/util.php';
include '_header.php';
require __DIR__ . '/../inc/db.php';
$lots = $pdo->query("SELECT lot_id,name FROM lot WHERE active=1 ORDER BY lot_id")->fetchAll();
$lot_id = (int)($_GET['lot_id'] ?? ($lots[0]['lot_id'] ?? 0));
?>
<div class="card" style="background-color: #0f1219;">
  <h2 style="color: white; margin: 24px 12px 24px 12px; font-weight: 700;">Parking map</h2>
  <form>
    <label><span style="color: white; margin: 0px 12px 0px 12px; font-weight: 700;">Select lot</span>
      <select style="font-weight:700; cursor: pointer; margin:8px 0px 0px 8px" name="lot_id" onchange="this.form.submit()" class="focus-ring">
        <?php foreach ($lots as $l) echo '<option value="' . $l['lot_id'] . '"' . ($lot_id == $l['lot_id'] ? ' selected' : '') . '>' . h($l['name']) . '</option>'; ?>
      </select>
    </label>
  </form>
  <div style="margin:24px 0px 0px 8px" class="legend">
    <span class="badge ok" style="font-weight:700;">Free</span>
    <span class="badge busy" style="font-weight:700;">Occupied</span>
    <span class="badge res" style="font-weight:700;">Booking</span>
    <span class="badge maint" style="font-weight:700;">Reserved</span>
  </div>
  <div class="row row-cols-5 g-3 gap-0" style="margin:8px 0px">
    <?php
    $spots = $pdo->prepare("SELECT spot_id,label,status FROM spot WHERE lot_id=? ORDER BY label");
    $spots->execute([$lot_id]);
    foreach ($spots as $s) {
      $bg = ['free' => '#123b2a', 'occupied' => '#3a1117', 'reserved' => '#3a2a12', 'maintenance' => '#2d2d2d'][$s['status']];
      echo '<div class="col"><div class="card" style="font-weight:700; color: white; background:' . $bg . '"><strong>' . h($s['label']) . '</strong><br><small>' . h($s['status']) . '</small></div></div>';
    }
    ?>
  </div>
</div>
<?php include '_footer.php'; ?>
