<?php
require 'functions.php';
require_login(); // ต้องมี session 'driver_id' จากระบบล็อกอินของคุณ

$driver_id   = $_SESSION['driver_id'];
$lot_id      = (int)($_POST['lot_id'] ?? 0);
$vehicle     = $_POST['vehicle_type'] ?? 'car';
$method      = $_POST['method'] ?? 'qr-code';
$start_time  = $_POST['start_time'] ?? '';
$end_time    = $_POST['end_time'] ?? '';
$est_amount  = (float)($_POST['est_amount'] ?? 0);

if(!$lot_id || !$start_time || !$end_time){
  http_response_code(400);
  exit("Bad request");
}

$pdo = db();
$pdo->beginTransaction();
$calc = null;

try {
  // 1) คำนวนย้ำอีกครั้งเพื่อกันการแก้ค่าจาก client
  $calc = calc_price($lot_id, $vehicle, $start_time, $end_time);
  if(!$calc['ok']) throw new Exception($calc['msg']);
  $amount = $calc['amount'];

  // 2) จองล่วงหน้า (pending)
  $insRes = $pdo->prepare("INSERT INTO reservation(driver_id,lot_id,vehicle_type,start_time,end_time,pay_method,est_amount,status)
                           VALUES(?,?,?,?,?,?,?,'pending')");
  $insRes->execute([$driver_id,$lot_id,$vehicle,$start_time,$end_time,$method,$amount]);
  $res_id = (int)$pdo->lastInsertId();

  // 3) หา spot ว่าง (ถ้าไม่มี ให้ยกเลิก)
  $spot_id = find_free_spot($lot_id);
  if(!$spot_id){
    // ยกเลิก
    $pdo->prepare("UPDATE reservation SET status='cancelled' WHERE res_id=?")->execute([$res_id]);
    throw new Exception("ขออภัย ขณะนี้ไม่มีช่องว่างในล็อตนี้");
  }

  // 4) คอนเฟิร์ม + ล็อกช่อง
  $pdo->prepare("UPDATE spot SET status='occ' WHERE spot_id=?")->execute([$spot_id]);
  $pdo->prepare("UPDATE reservation SET status='confirmed', spot_id=? WHERE res_id=?")->execute([$spot_id,$res_id]);

  // 5) ออก ticket
  $insTk = $pdo->prepare("INSERT INTO ticket(spot_id, entry_time, exit_time, active_spot_token, active_vehicle_token)
                          VALUES(?, ?, ?, NULL, NULL)");
  $insTk->execute([$spot_id, $start_time, $end_time]);
  $ticket_id = (int)$pdo->lastInsertId();

  // 6) payment (บันทึกยอดและวิธีจ่าย — หากต้องการ “จ่ายจริง” เมื่อจบ ก็เลื่อนไปหลังออก)
  $insPay = $pdo->prepare("INSERT INTO payment(ticket_id, amount, method, paid_at) VALUES(?,?,?, NOW())");
  $insPay->execute([$ticket_id, $amount, $method]);

  $pdo->commit();

} catch(Throwable $e){
  $pdo->rollBack();
  $err = $e->getMessage();
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reservation Result</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-4" style="max-width:800px">
<?php if(isset($err)): ?>
  <div class="alert alert-danger"><?=$err?></div>
  <a class="btn btn-secondary" href="estimate.php">ลองใหม่</a>
<?php else: ?>
  <div class="card">
    <div class="card-body">
      <h1 class="h5">จองสำเร็จ 🎉</h1>
      <ul class="mb-3">
        <li>Reservation ID: <b><?=$res_id?></b></li>
        <li>Ticket ID: <b><?=$ticket_id?></b></li>
        <li>Lot ID: <?=$lot_id?>, Spot ID: <?=$spot_id?></li>
        <li>ช่วงเวลา: <?=$start_time?> → <?=$end_time?></li>
        <li>วิธีชำระ: <?=$method?></li>
        <li>จำนวนเงิน: <b><?=number_format($amount,2)?></b></li>
      </ul>
      <?php if(!empty($calc['segments'])): ?>
        <div class="table-responsive mb-3">
          <table class="table table-dark table-sm align-middle">
            <thead>
              <tr>
                <th>ช่วงเวลา</th>
                <th class="text-end">ชั่วโมงที่ใช้จริง</th>
                <th class="text-end">คิดเงิน (ชม.)</th>
                <th class="text-end">ยอด</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($calc['segments'] as $seg): ?>
                <?php
                  $rowClass = '';
                  if ($seg['billable_hours'] == 0) {
                    $rowClass = 'table-success text-dark';
                  } elseif (!empty($seg['capped'])) {
                    $rowClass = 'table-warning text-dark';
                  }
                ?>
                <tr class="<?=$rowClass?>">
                  <td><?=$seg['start']?> → <?=$seg['end']?></td>
                  <td class="text-end"><?=number_format($seg['raw_hours'],2)?></td>
                  <td class="text-end">
                    <?=$seg['billable_hours']?>
                    <?php if($seg['billable_hours']==0): ?>
                      <span class="badge text-bg-success">ฟรี</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end"><?=number_format($seg['amount'],2)?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="small text-secondary mb-3"><?=$calc['note'] ?? ''?></div>
      <?php endif; ?>
      <a class="btn btn-success" href="dashboard.php?lot_id=<?=$lot_id?>#tickets">ไปดูใน Dashboard</a>
    </div>
  </div>
<?php endif; ?>
</div>
</body>
</html>
