<?php
require 'functions.php';
require_login();
$pdo = db();

$driverId = $_SESSION['driver_id'];
$driverName = $_SESSION['name'] ?? $driverId;
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

// Lots + spot status (2 สถานที่ × 2 ล็อต × 25 ช่อง)
$lotsStmt = $pdo->query("SELECT pl.lot_id, pl.lot_name, pl.address_,
                                COUNT(s.spot_id) AS total_spots,
                                SUM(CASE WHEN s.status='free' THEN 1 ELSE 0 END) AS free_spots,
                                SUM(CASE WHEN s.status='occ'  THEN 1 ELSE 0 END) AS occ_spots,
                                SUM(CASE WHEN s.status='blk'  THEN 1 ELSE 0 END) AS blocked_spots
                         FROM parking_lot pl
                         LEFT JOIN spot s ON s.lot_id = pl.lot_id
                         GROUP BY pl.lot_id, pl.lot_name, pl.address_
                         ORDER BY pl.address_, pl.lot_name");
$lotsRaw = $lotsStmt->fetchAll();

$locations = [];
foreach ($lotsRaw as $lot) {
    $address = $lot['address_'] ?: 'ไม่ระบุสถานที่';
    if (!isset($locations[$address])) {
        $locations[$address] = [];
    }
    $locations[$address][] = $lot;
}

// Rate plan map per lot
$ratePlans = $pdo->query("SELECT lot_id, vehicle_type, hourly_rate, daily_max
                          FROM rate_plan ORDER BY lot_id, vehicle_type")->fetchAll();
$rateMap = [];
foreach ($ratePlans as $rp) {
    $rateMap[$rp['lot_id']][] = $rp;
}

// Latest reservations for the current driver (พร้อม Ticket + Payment)
$resStmt = $pdo->prepare("SELECT r.res_id, r.lot_id, r.spot_id, r.vehicle_type, r.start_time, r.end_time,
                                 r.status, r.est_amount, r.pay_method,
                                 pl.lot_name, pl.address_, s.spot_number,
                                 t.ticket_id, t.entry_time, t.exit_time,
                                 pay.payment_id, pay.amount AS paid_amount, pay.method AS paid_method, pay.paid_at
                          FROM reservation r
                          LEFT JOIN parking_lot pl ON pl.lot_id = r.lot_id
                          LEFT JOIN spot s ON s.spot_id = r.spot_id
                          LEFT JOIN ticket t ON t.spot_id = r.spot_id AND t.entry_time = r.start_time AND t.exit_time = r.end_time
                          LEFT JOIN payment pay ON pay.ticket_id = t.ticket_id
                          WHERE r.driver_id = ?
                          ORDER BY r.res_id DESC
                          LIMIT 10");
$resStmt->execute([$driverId]);
$reservations = $resStmt->fetchAll();

$vehicleLabels = [
    'motorbike' => 'มอเตอร์ไซต์',
    'car'       => 'รถยนต์',
    'van'       => 'รถตู้',
];

function fmtDatetime(?string $dt): string {
    if (!$dt) { return '—'; }
    $ts = strtotime($dt);
    if ($ts === false) { return htmlspecialchars($dt, ENT_QUOTES, 'UTF-8'); }
    return date('d/m/Y H:i', $ts);
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>แดชบอร์ดที่จอดรถ</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #111; color: #f8f9fa; font-family: 'Noto Sans Thai', 'Segoe UI', sans-serif; }
    .page-wrap { max-width: 1100px; }
    .lot-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; }
    .lot-card h3 { font-size: 1.05rem; margin-bottom: .25rem; }
    .metric-box { background: rgba(0,0,0,0.35); border-radius: 12px; padding: .85rem; text-align: center; }
    .metric-box .value { font-size: 1.75rem; font-weight: 700; }
    .section-title { border-left: 4px solid #0d6efd; padding-left: .75rem; margin-bottom: 1rem; }
    .table thead th { font-weight: 600; }
    .badge { font-size: .85rem; }
  </style>
</head>
<body>
  <div class="container page-wrap py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
      <div>
        <h1 class="h3 mb-1">ภาพรวมที่จอดรถ</h1>
        <div class="text-secondary">ระบบจัดการที่จอด: 2 สถานที่ × 2 ล็อต × 25 ช่อง/ล็อต</div>
      </div>
      <div class="text-md-end">
        <div>ผู้ใช้: <strong><?=htmlspecialchars($driverName)?></strong> (<?=htmlspecialchars($_SESSION['role'] ?? 'user')?>)</div>
        <div class="mt-1">
          <a class="btn btn-sm btn-outline-light me-2" href="logout.php">Logout</a>
          <?php if ($isAdmin): ?>
            <a class="btn btn-sm btn-warning" href="admin.php">ไปหน้า Admin</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="mb-4 d-flex flex-wrap gap-2">
      <a class="btn btn-primary" href="estimate.php">จอง/คำนวนค่าจอด</a>
      <a class="btn btn-outline-light" href="index.php">หน้าหลัก</a>
    </div>

    <section id="lots" class="mb-5">
      <div class="section-title h5">สถานะพื้นที่จอด</div>
      <?php if (empty($locations)): ?>
        <div class="alert alert-secondary text-dark">ยังไม่มีข้อมูลล็อตที่จอดรถ</div>
      <?php endif; ?>
      <div class="d-flex flex-column gap-4">
        <?php foreach ($locations as $address => $lots): ?>
          <div class="card bg-dark border-secondary">
            <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center">
              <div>
                <strong><?=htmlspecialchars($address)?></strong>
                <span class="badge text-bg-secondary ms-2"><?=count($lots)?> ล็อต</span>
              </div>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <?php foreach ($lots as $lot): ?>
                  <div class="col-md-6">
                    <div class="lot-card h-100 p-3">
                      <div class="d-flex justify-content-between align-items-start">
                        <div>
                          <h3><?=htmlspecialchars($lot['lot_name'] ?? ('Lot #'.$lot['lot_id']))?></h3>
                          <div class="text-secondary small">Lot ID: <?=$lot['lot_id']?></div>
                        </div>
                        <span class="badge text-bg-dark">รวม <?=$lot['total_spots'] ?? 0?> ช่อง</span>
                      </div>
                      <div class="row g-2 mt-3">
                        <div class="col-4">
                          <div class="metric-box text-success">
                            <div class="small">ว่าง</div>
                            <div class="value"><?= (int)($lot['free_spots'] ?? 0) ?></div>
                          </div>
                        </div>
                        <div class="col-4">
                          <div class="metric-box text-danger">
                            <div class="small">ไม่ว่าง</div>
                            <div class="value"><?= (int)($lot['occ_spots'] ?? 0) ?></div>
                          </div>
                        </div>
                        <div class="col-4">
                          <div class="metric-box text-secondary">
                            <div class="small">ปิดชั่วคราว</div>
                            <div class="value"><?= (int)($lot['blocked_spots'] ?? 0) ?></div>
                          </div>
                        </div>
                      </div>
                      <?php if (!empty($rateMap[$lot['lot_id']])): ?>
                        <div class="mt-3">
                          <div class="small text-secondary">อัตราค่าจอด (รีเซ็ตเพดานทุก 12:00 น.)</div>
                          <ul class="m-0 mt-1 ps-3 small">
                            <?php foreach ($rateMap[$lot['lot_id']] as $rate): ?>
                              <li>
                                <?=htmlspecialchars($vehicleLabels[$rate['vehicle_type']] ?? $rate['vehicle_type'])?>:
                                <?=number_format($rate['hourly_rate'], 2)?>/ชม. — สูงสุด <?=number_format($rate['daily_max'], 2)?>/วัน
                              </li>
                            <?php endforeach; ?>
                          </ul>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="reservations" class="mb-5">
      <div class="section-title h5">การจองล่าสุดของคุณ</div>
      <?php if (empty($reservations)): ?>
        <div class="alert alert-secondary text-dark">ยังไม่มีประวัติการจอง กรุณาเริ่มจากปุ่ม "จอง/คำนวนค่าจอด" ด้านบน</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-dark table-striped table-hover align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>ล็อต</th>
                <th>ประเภทรถ</th>
                <th>ช่วงเวลา</th>
                <th>สถานะ</th>
                <th>ช่องจอด</th>
                <th class="text-end">ยอดประมาณ</th>
                <th>ตั๋ว/ชำระเงิน</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($reservations as $res): ?>
                <tr>
                  <td><?=$res['res_id']?></td>
                  <td>
                    <div class="fw-semibold"><?=htmlspecialchars($res['lot_name'] ?? ('Lot #'.$res['lot_id']))?></div>
                    <div class="small text-secondary"><?=htmlspecialchars($res['address_'] ?? '')?></div>
                  </td>
                  <td><?=htmlspecialchars($vehicleLabels[$res['vehicle_type']] ?? $res['vehicle_type'])?></td>
                  <td>
                    <div><?=fmtDatetime($res['start_time'])?></div>
                    <div class="small text-secondary">ถึง <?=fmtDatetime($res['end_time'])?></div>
                  </td>
                  <td>
                    <?php
                      $statusClass = match($res['status']) {
                        'confirmed' => 'success',
                        'pending'   => 'warning',
                        'cancelled' => 'secondary',
                        default     => 'dark',
                      };
                    ?>
                    <span class="badge text-bg-<?=$statusClass?>"><?=$res['status']?></span>
                  </td>
                  <td>
                    <?php if (!empty($res['spot_number'])): ?>
                      <span class="badge text-bg-info">ช่อง <?=$res['spot_number']?></span>
                    <?php else: ?>
                      <span class="text-secondary">รอยืนยัน</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end"><?=number_format($res['est_amount'], 2)?></td>
                  <td>
                    <?php if (!empty($res['ticket_id'])): ?>
                      <div class="small">Ticket #<?=$res['ticket_id']?></div>
                      <div class="small text-secondary">เข้า: <?=fmtDatetime($res['entry_time'])?></div>
                      <div class="small text-secondary">ออก: <?=fmtDatetime($res['exit_time'])?></div>
                      <?php if (!empty($res['paid_amount'])): ?>
                        <div class="mt-1 small">ชำระ <?=number_format($res['paid_amount'],2)?> (<?=htmlspecialchars($res['paid_method'])?>)</div>
                        <div class="small text-secondary">เมื่อ <?=fmtDatetime($res['paid_at'])?></div>
                      <?php endif; ?>
                    <?php else: ?>
                      <span class="text-secondary small">ยังไม่มีตั๋ว</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <footer class="text-secondary small border-top border-secondary pt-3">
      อัตราค่าจอด: 20/30/40 บาทต่อชั่วโมง (มอเตอร์ไซต์/รถยนต์/รถตู้) และเพดาน 120/200/350 บาทต่อวัน — รีเซ็ตทุก 12:00 น.
    </footer>
  </div>
</body>
</html>
