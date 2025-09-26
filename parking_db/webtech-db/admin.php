<?php
require 'functions.php';
// คุณจะผูกสิทธิ์แอดมินเองได้ (เช็ค $_SESSION['role']==='admin')
$pdo = db();

// ปิดทิกเก็ต (action)
if(isset($_POST['close_ticket'])){
  $ticket_id = (int)$_POST['ticket_id'];
  // หา spot_id
  $st = $pdo->prepare("SELECT spot_id, entry_time, exit_time FROM ticket WHERE ticket_id=?");
  $st->execute([$ticket_id]);
  $tk = $st->fetch();
  if($tk){
    $spot_id = (int)$tk['spot_id'];
    // ถ้ายังไม่มี exit_time ให้ปิดตอนนี้
    if(empty($tk['exit_time'])){
      $pdo->prepare("UPDATE ticket SET exit_time=NOW() WHERE ticket_id=?")->execute([$ticket_id]);
    }
    // ปลดช่อง
    $pdo->prepare("UPDATE spot SET status='free' WHERE spot_id=?")->execute([$spot_id]);
  }
  header("Location: admin.php#tickets"); exit;
}

// ดึงข้อมูลแสดงผล
$reservations = $pdo->query("SELECT * FROM reservation ORDER BY res_id DESC LIMIT 200")->fetchAll();
$tickets = $pdo->query("SELECT t.*, s.spot_number, pl.lot_name
                        FROM ticket t
                        JOIN spot s ON s.spot_id=t.spot_id
                        JOIN parking_lot pl ON pl.lot_id=s.lot_id
                        ORDER BY t.ticket_id DESC LIMIT 200")->fetchAll();
$spots = $pdo->query("SELECT s.*, pl.lot_name FROM spot s JOIN parking_lot pl ON pl.lot_id=s.lot_id ORDER BY s.lot_id, s.spot_id")->fetchAll();
$rates = $pdo->query("SELECT * FROM rate_plan ORDER BY lot_id, vehicle_type")->fetchAll();
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Panel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-4" style="max-width:1200px">
  <h1 class="h4 mb-3">Admin Panel</h1>

  <h2 class="h5 mt-4" id="reservations">Reservations</h2>
  <div class="table-responsive mb-4">
    <table class="table table-dark table-sm align-middle">
      <thead><tr>
        <th>#</th><th>Driver</th><th>Lot</th><th>Spot</th><th>Vehicle</th><th>Time</th><th>Method</th><th>Est.Amount</th><th>Status</th>
      </tr></thead>
      <tbody>
        <?php foreach($reservations as $r): ?>
        <tr>
          <td><?=$r['res_id']?></td>
          <td><?=$r['driver_id']??'—'?></td>
          <td><?=$r['lot_id']?></td>
          <td><?=$r['spot_id']??'—'?></td>
          <td><?=$r['vehicle_type']?></td>
          <td><?=$r['start_time']?> → <?=$r['end_time']?></td>
          <td><?=$r['pay_method']?></td>
          <td class="text-end"><?=number_format($r['est_amount'],2)?></td>
          <td><span class="badge text-bg-<?=$r['status']==='confirmed'?'success':($r['status']==='pending'?'warning':'secondary')?>"><?=$r['status']?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <h2 class="h5" id="tickets">Tickets</h2>
  <div class="table-responsive mb-4">
    <table class="table table-dark table-sm align-middle">
      <thead><tr>
        <th>#</th><th>Lot</th><th>Spot</th><th>Entry</th><th>Exit</th><th>Action</th>
      </tr></thead>
      <tbody>
        <?php foreach($tickets as $t): ?>
        <tr>
          <td><?=$t['ticket_id']?></td>
          <td><?=$t['lot_name']?></td>
          <td><?=$t['spot_number']?> (<?=$t['spot_id']?>)</td>
          <td><?=$t['entry_time']?></td>
          <td><?=$t['exit_time'] ?: '—'?></td>
          <td>
            <?php if(empty($t['exit_time'])): ?>
            <form method="post" class="d-inline">
              <input type="hidden" name="ticket_id" value="<?=$t['ticket_id']?>">
              <button class="btn btn-sm btn-success" name="close_ticket" value="1">Close & Free spot</button>
            </form>
            <?php else: ?>
              <span class="text-secondary">Closed</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <h2 class="h5">Spots</h2>
  <div class="table-responsive mb-4">
    <table class="table table-dark table-sm">
      <thead><tr><th>Lot</th><th>Spot</th><th>Type</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($spots as $s): ?>
        <tr>
          <td><?=$s['lot_name']?> (<?=$s['lot_id']?>)</td>
          <td><?=$s['spot_number']?> (<?=$s['spot_id']?>)</td>
          <td><?=$s['spot_type']?></td>
          <td><?=$s['status']?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <h2 class="h5">Rate Plans</h2>
  <div class="table-responsive">
    <table class="table table-dark table-sm">
      <thead><tr><th>Lot</th><th>Vehicle</th><th>Hourly</th><th>Daily Max</th></tr></thead>
      <tbody>
        <?php foreach($rates as $r): ?>
        <tr>
          <td><?=$r['lot_name']?> (<?=$r['lot_id']?>)</td>
          <td><?=$r['vehicle_type']?></td>
          <td class="text-end"><?=number_format($r['hourly_rate'],2)?></td>
          <td class="text-end"><?=number_format($r['daily_max'],2)?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="mt-4">
    <a class="btn btn-outline-light" href="dashboard.php">กลับ Dashboard</a>
  </div>
</div>
</body>
</html>
