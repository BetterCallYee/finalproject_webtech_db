<?php
require 'functions.php';
require_login();
$pdo = db();

// ดึงล็อตสำหรับ select
$lots = $pdo->query("SELECT lot_id, lot_name, address_ FROM parking_lot ORDER BY lot_id")->fetchAll();

$lot_id = $_GET['lot_id'] ?? ($lots[0]['lot_id'] ?? '');
$vehicle_type = $_GET['vehicle_type'] ?? 'car';
$start_time = $_GET['start_time'] ?? '';
$end_time   = $_GET['end_time']   ?? '';
$method     = $_GET['method']     ?? 'qr-code';

$lotMeta = null;
$spotStats = null;
$rateInfo = null;
$rateTable = [];

if ($lot_id) {
  $st = $pdo->prepare("SELECT lot_name, address_ FROM parking_lot WHERE lot_id=? LIMIT 1");
  $st->execute([$lot_id]);
  $lotMeta = $st->fetch();

  $st = $pdo->prepare("SELECT
      COUNT(*) AS total,
      SUM(CASE WHEN status='free' THEN 1 ELSE 0 END) AS free_count,
      SUM(CASE WHEN status='occ'  THEN 1 ELSE 0 END) AS occ_count
    FROM spot WHERE lot_id=?");
  $st->execute([$lot_id]);
  $spotStats = $st->fetch();

  $st = $pdo->prepare("SELECT vehicle_type, hourly_rate, daily_max
                        FROM rate_plan WHERE lot_id=? ORDER BY vehicle_type");
  $st->execute([$lot_id]);
  $rateTable = $st->fetchAll();

  $st = $pdo->prepare("SELECT hourly_rate, daily_max FROM rate_plan WHERE lot_id=? AND vehicle_type=? LIMIT 1");
  $st->execute([$lot_id, $vehicle_type]);
  $rateInfo = $st->fetch();
}

$result = null;
if($lot_id && $vehicle_type && $start_time && $end_time){
  $result = calc_price((int)$lot_id, $vehicle_type, $start_time, $end_time);
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Estimate & Reserve</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-4" style="max-width:900px">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <h1 class="h3 mb-0">คำนวนราคาก่อนจอง</h1>
    <div class="text-secondary small">
      ผู้ใช้: <strong><?=htmlspecialchars($_SESSION['name'] ?? $_SESSION['driver_id'] ?? '-')?></strong>
    </div>
  </div>

  <?php if($lotMeta): ?>
    <div class="alert alert-info text-dark d-flex flex-column flex-md-row justify-content-between align-items-md-center" role="alert">
      <div>
        <div class="fw-semibold">ล็อตที่เลือก: <?=htmlspecialchars($lotMeta['lot_name'] ?? ('#'.$lot_id))?></div>
        <div class="small text-secondary">ที่ตั้ง: <?=htmlspecialchars($lotMeta['address_'] ?? 'ไม่ระบุ')?></div>
      </div>
      <?php if($spotStats): ?>
        <div class="mt-3 mt-md-0">
          <span class="badge text-bg-success me-2">ว่าง <?=$spotStats['free_count'] ?? 0?></span>
          <span class="badge text-bg-danger me-2">ไม่ว่าง <?=$spotStats['occ_count'] ?? 0?></span>
          <span class="badge text-bg-secondary">รวม <?=$spotStats['total'] ?? 0?></span>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <form class="row g-3" method="get">
    <div class="col-md-4">
      <label class="form-label">Lot</label>
      <select class="form-select" name="lot_id" required>
        <?php foreach($lots as $l): ?>
          <option value="<?=$l['lot_id']?>" <?=($lot_id==$l['lot_id']?'selected':'')?>>
            <?=$l['lot_name']?> (ID <?=$l['lot_id']?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">ประเภทรถ</label>
      <select class="form-select" name="vehicle_type">
        <option value="motorbike" <?= $vehicle_type==='motorbike'?'selected':''?>>มอเตอร์ไซต์ (motorbike)</option>
        <option value="car" <?= $vehicle_type==='car'?'selected':''?>>รถยนต์ (car)</option>
        <option value="van" <?= $vehicle_type==='van'?'selected':''?>>รถตู้ (van)</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">วิธีชำระ</label>
      <select class="form-select" name="method">
        <option value="qr-code" <?= $method==='qr-code'?'selected':''?>>qr-code</option>
        <option value="cash"    <?= $method==='cash'?'selected':''?>>cash</option>
        <option value="credit"  <?= $method==='credit'?'selected':''?>>credit</option>
      </select>
    </div>

    <div class="col-md-6">
      <label class="form-label">เริ่มจอด</label>
      <input type="datetime-local" class="form-control" name="start_time" value="<?=htmlspecialchars($start_time)?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">สิ้นสุด</label>
      <input type="datetime-local" class="form-control" name="end_time" value="<?=htmlspecialchars($end_time)?>" required>
    </div>

    <div class="col-12 d-flex gap-2">
      <button class="btn btn-primary">คำนวนราคา</button>
      <a class="btn btn-secondary" href="estimate.php">ล้างค่า</a>
    </div>
  </form>

  <?php if($rateInfo): ?>
    <div class="card bg-secondary bg-opacity-25 border-secondary mb-4">
      <div class="card-body py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
          <div class="fw-semibold">อัตราปัจจุบันสำหรับ <?=htmlspecialchars($vehicle_type)?></div>
          <div class="small text-secondary">ระบบจะปัดขึ้นเป็นรายชั่วโมง และเพดานจะรีเซ็ตทุก 12:00 น.</div>
        </div>
        <div class="text-end">
          <div>ค่า/ชั่วโมง: <strong><?=number_format($rateInfo['hourly_rate'], 2)?></strong></div>
          <div>เพดาน/วัน: <strong><?=number_format($rateInfo['daily_max'], 2)?></strong></div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if($rateTable): ?>
    <div class="table-responsive mb-4">
      <table class="table table-dark table-sm align-middle text-center">
        <thead>
          <tr>
            <th class="text-uppercase small text-secondary">Vehicle</th>
            <th>Hourly</th>
            <th>Daily max</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($rateTable as $rt): ?>
            <tr class="<?= $rt['vehicle_type']===$vehicle_type ? 'table-active' : '' ?>">
              <td><?=htmlspecialchars($rt['vehicle_type'])?></td>
              <td><?=number_format($rt['hourly_rate'],2)?></td>
              <td><?=number_format($rt['daily_max'],2)?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if($result): ?>
    <hr class="my-4">
    <?php if(!$result['ok']): ?>
      <div class="alert alert-danger"><?=$result['msg']?></div>
    <?php else: ?>
      <div class="card">
        <div class="card-body">
          <h2 class="h5">ผลการคำนวน</h2>
          <ul class="mb-3">
            <li>ชั่วโมงรวม (ปัดขึ้น): <b><?=$result['hours']?></b></li>
            <li>อัตราชั่วโมง: <?=number_format($result['hourly_rate'],2)?> / ชั่วโมง</li>
            <li>เพดานรายวัน: <?=number_format($result['daily_max'],2)?></li>
            <li>ประมาณการชำระ: <b><?=number_format($result['amount'],2)?></b></li>
          </ul>

          <?php if(!empty($result['segments'])): ?>
            <div class="table-responsive mb-3">
              <table class="table table-dark table-sm align-middle">
                <thead>
                  <tr>
                    <th>ช่วงเวลา</th>
                    <th class="text-end">ชั่วโมงที่ใช้จริง</th>
                    <th class="text-end">คิดเงิน (ชั่วโมง)</th>
                    <th class="text-end">ยอด</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach($result['segments'] as $seg): ?>
                    <?php
                      $rowClass = '';
                      if ($seg['billable_hours'] == 0) {
                        $rowClass = 'table-success text-dark';
                      } elseif ($seg['capped']) {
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
          <?php endif; ?>

          <div class="small text-secondary mb-3">
            <?=$result['note'] ?? ''?>
          </div>

          <!-- ปุ่มจอง: ส่งค่าไป reserve.php -->
          <form method="post" action="reserve.php">
            <input type="hidden" name="lot_id" value="<?=htmlspecialchars($lot_id)?>">
            <input type="hidden" name="vehicle_type" value="<?=htmlspecialchars($vehicle_type)?>">
            <input type="hidden" name="method" value="<?=htmlspecialchars($method)?>">
            <input type="hidden" name="start_time" value="<?=htmlspecialchars($start_time)?>">
            <input type="hidden" name="end_time" value="<?=htmlspecialchars($end_time)?>">
            <input type="hidden" name="est_amount" value="<?=htmlspecialchars($result['amount'])?>">
            <button class="btn btn-success">จองเลย</button>
          </form>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <div class="mt-4">
    <a href="dashboard.php" class="btn btn-outline-light">กลับ Dashboard</a>
  </div>
</div>
</body>
</html>
