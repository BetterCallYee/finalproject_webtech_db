<?php
/*******************************
 * Parking — All-in-one Dashboard (HTML + PHP + MySQL)
 * Requirements: PHP 8+, MySQL 5.7+/MariaDB, Bootstrap 5 (CDN)
 *******************************/

// ==== DB CONNECTION (เปลี่ยนให้ตรงของคุณ) ====
$DB_HOST = "127.0.0.1";
$DB_NAME = "parking_db";
$DB_USER = "root";
$DB_PASS = "Yeedbpassforpark"; // ใส่รหัสผ่านของคุณ

// ใช้ PDO (ปลอดภัยและใช้งานง่าย)
try {
  $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo "<h1>DB Connection Error</h1><pre>".htmlspecialchars($e->getMessage())."</pre>";
  exit;
}

// ==== รับค่าตัวกรองจาก URL ====
$lotId   = isset($_GET['lot_id'])   ? trim($_GET['lot_id'])   : '';
$vType   = isset($_GET['vtype'])    ? trim($_GET['vtype'])    : '';
$method  = isset($_GET['method'])   ? trim($_GET['method'])   : '';
$spotsQ  = isset($_GET['q'])        ? trim($_GET['q'])        : '';
$limitPy = 50;

// ==== ดึงข้อมูลหลัก ====
$lots = $pdo->query("SELECT lot_id, lot_name, address_ FROM parking_lot ORDER BY lot_id")->fetchAll();

// ค่าเริ่มต้นของ lot ถ้ายังไม่เลือก
if ($lotId === '' && $lots) $lotId = (string)$lots[0]['lot_id'];

// rate_plan + lot_name
$sqlRate = "SELECT r.rate_id, r.lot_id, COALESCE(pl.lot_name,'—') AS lot_name,
                   r.vehicle_type, r.hourly_rate, r.daily_max
            FROM rate_plan r
            LEFT JOIN parking_lot pl ON pl.lot_id = r.lot_id
            ".($vType!=='' ? "WHERE r.vehicle_type = :vt " : "")."
            ORDER BY r.lot_id, r.vehicle_type";
$st = $pdo->prepare($sqlRate);
if ($vType!=='') $st->bindValue(':vt', $vType);
$st->execute();
$ratePlans = $st->fetchAll();

// tickets กำลังใช้งาน + ผูก spot & lot (exit_time IS NULL = ยังจอดอยู่)
$sqlTk = "SELECT t.ticket_id, t.spot_id, t.entry_time, t.exit_time,
                 s.spot_number, s.spot_type, s.status,
                 pl.lot_id, pl.lot_name
          FROM ticket t
          JOIN spot s ON s.spot_id = t.spot_id
          JOIN parking_lot pl ON pl.lot_id = s.lot_id
          ".($lotId!=='' ? "WHERE pl.lot_id = :lid " : "WHERE 1 ")."
          ORDER BY t.ticket_id DESC
          LIMIT 200";
$st = $pdo->prepare($sqlTk);
if ($lotId!=='') $st->bindValue(':lid', $lotId, PDO::PARAM_INT);
$st->execute();
$tickets = $st->fetchAll();

// recent payments + tie back to lot
$sqlPay = "SELECT p.payment_id, p.ticket_id, p.amount, p.method, p.paid_at,
                  pl.lot_name, s.spot_number
           FROM payment p
           LEFT JOIN ticket t ON t.ticket_id = p.ticket_id
           LEFT JOIN spot s ON s.spot_id = t.spot_id
           LEFT JOIN parking_lot pl ON pl.lot_id = s.lot_id
           ".($method!=='' ? "WHERE p.method = :m " : "")."
           ORDER BY p.paid_at DESC
           LIMIT :lim";
$st = $pdo->prepare($sqlPay);
if ($method!=='') $st->bindValue(':m', $method);
$st->bindValue(':lim', (int)$limitPy, PDO::PARAM_INT);
$st->execute();
$payments = $st->fetchAll();

// spot ของล็อตที่เลือก + ช่องค้นหาแบบง่าย
$sqlSp = "SELECT spot_id, lot_id, spot_number, spot_type, status
          FROM spot
          WHERE lot_id = :lid ".
          ($spotsQ!=='' ? "AND (spot_number LIKE :q OR spot_type LIKE :q OR status LIKE :q) " : "").
          "ORDER BY spot_id";
$st = $pdo->prepare($sqlSp);
$st->bindValue(':lid', (int)$lotId, PDO::PARAM_INT);
if ($spotsQ!=='') $st->bindValue(':q', "%$spotsQ%");
$st->execute();
$spots = $st->fetchAll();

// map ค่าเพื่อแสดง badge/class
function statusBadgeClass($status) {
  return match ($status) {
    'free' => 'bg-success',
    'occ'  => 'bg-danger',
    'blk'  => 'bg-secondary',
    default => 'bg-dark'
  };
}
function spotTypeLabel($t) {
  return ucfirst($t);
}
?>
<!doctype html>
<html lang="th" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Parking Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, Inter, "Noto Sans Thai", sans-serif; }
    .page-wrap { max-width: 1200px; }
    .card { border-radius: 16px; }
    .spot-tile {
      border: 1px solid rgba(255,255,255,.1);
      border-radius: 12px;
      padding: .6rem .7rem;
      text-align: center;
      line-height: 1.1;
    }
    .spot-tile .num { font-weight: 700; }
    .legend .badge { font-size: .85rem; }
    .table th { white-space: nowrap; }
    .sticky-top-lite { position: sticky; top: 0; z-index: 100; background: rgba(0,0,0,.35); backdrop-filter: blur(6px); }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg border-bottom sticky-top-lite">
    <div class="container page-wrap">
      <a class="navbar-brand fw-bold" href="#">🚗 Parking Dashboard</a>
      <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div id="nav" class="collapse navbar-collapse">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link" href="#lots">Lots</a></li>
          <li class="nav-item"><a class="nav-link" href="#rates">Rate Plans</a></li>
          <li class="nav-item"><a class="nav-link" href="#spots">Spots</a></li>
          <li class="nav-item"><a class="nav-link" href="#tickets">Tickets</a></li>
          <li class="nav-item"><a class="nav-link" href="#payments">Payments</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container page-wrap py-4">

    <!-- Lots -->
    <section id="lots" class="mb-4">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="h4 m-0">🏢 Parking Lots</h2>
        <form class="d-flex gap-2" method="get">
          <select class="form-select" name="lot_id" onchange="this.form.submit()">
            <?php foreach($lots as $l): ?>
              <option value="<?= (int)$l['lot_id'] ?>" <?= ($lotId==$l['lot_id']?'selected':'') ?>>
                #<?= (int)$l['lot_id'] ?> — <?= htmlspecialchars($l['lot_name'] ?: 'Unnamed') ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if ($vType!=='') : ?><input type="hidden" name="vtype" value="<?= htmlspecialchars($vType) ?>"><?php endif; ?>
          <?php if ($method!=='') : ?><input type="hidden" name="method" value="<?= htmlspecialchars($method) ?>"><?php endif; ?>
          <?php if ($spotsQ!=='') : ?><input type="hidden" name="q" value="<?= htmlspecialchars($spotsQ) ?>"><?php endif; ?>
          <noscript><button class="btn btn-primary">Go</button></noscript>
        </form>
      </div>
      <div class="row g-3">
        <?php foreach($lots as $l): ?>
          <div class="col-md-6">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <div class="fw-bold"><?= htmlspecialchars($l['lot_name'] ?: 'Unnamed Lot') ?></div>
                    <div class="text-secondary small"><?= htmlspecialchars($l['address_'] ?: '—') ?></div>
                  </div>
                  <a class="btn btn-sm btn-outline-light" href="?lot_id=<?= (int)$l['lot_id'] ?>">View</a>
                </div>
                <div class="text-secondary small mt-2">Lot ID: <?= (int)$l['lot_id'] ?></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Rate Plans -->
    <section id="rates" class="mb-4">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="h4 m-0">💸 Rate Plans</h2>
        <form class="d-flex gap-2" method="get">
          <input type="hidden" name="lot_id" value="<?= htmlspecialchars($lotId) ?>">
          <select class="form-select" name="vtype" onchange="this.form.submit()">
            <option value="">All vehicle types</option>
            <option value="car"       <?= $vType==='car'?'selected':'' ?>>car</option>
            <option value="motorbike" <?= $vType==='motorbike'?'selected':'' ?>>motorbike</option>
            <option value="van"       <?= $vType==='van'?'selected':'' ?>>van</option>
          </select>
          <noscript><button class="btn btn-primary">Filter</button></noscript>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-dark table-hover align-middle">
          <thead><tr>
            <th>#</th><th>Lot</th><th>Vehicle</th><th class="text-end">Hourly</th><th class="text-end">Daily Max</th>
          </tr></thead>
          <tbody>
            <?php foreach($ratePlans as $r): ?>
              <tr>
                <td><?= (int)$r['rate_id'] ?></td>
                <td><?= htmlspecialchars($r['lot_name']) ?> (ID <?= (int)$r['lot_id'] ?>)</td>
                <td><span class="badge text-bg-info"><?= htmlspecialchars($r['vehicle_type']) ?></span></td>
                <td class="text-end"><?= number_format((float)$r['hourly_rate'], 2) ?></td>
                <td class="text-end"><?= is_null($r['daily_max']) ? '—' : number_format((float)$r['daily_max'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Spots Grid -->
    <section id="spots" class="mb-4">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="h4 m-0">🅿️ Spots — Lot #<?= htmlspecialchars($lotId) ?></h2>
        <form class="d-flex gap-2" method="get">
          <input type="hidden" name="lot_id" value="<?= htmlspecialchars($lotId) ?>">
          <input class="form-control" type="search" name="q" placeholder="Search number / type / status" value="<?= htmlspecialchars($spotsQ) ?>">
          <button class="btn btn-outline-light">Search</button>
        </form>
      </div>

      <div class="legend mb-2">
        <span class="badge <?= statusBadgeClass('free') ?>">free</span>
        <span class="badge <?= statusBadgeClass('occ') ?>">occ</span>
        <span class="badge <?= statusBadgeClass('blk') ?>">blk</span>
      </div>

      <?php if (!$spots): ?>
        <div class="alert alert-secondary">No spots found for this lot.</div>
      <?php endif; ?>

      <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-6 g-2">
        <?php foreach($spots as $s): ?>
          <div class="col">
            <div class="spot-tile h-100">
              <div class="d-flex justify-content-between">
                <span class="badge <?= statusBadgeClass($s['status']) ?>"><?= htmlspecialchars($s['status']) ?></span>
                <span class="badge text-bg-dark"><?= htmlspecialchars(spotTypeLabel($s['spot_type'])) ?></span>
              </div>
              <div class="num mt-2"><?= htmlspecialchars($s['spot_number']) ?></div>
              <div class="text-secondary small">ID <?= (int)$s['spot_id'] ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Tickets -->
    <section id="tickets" class="mb-4">
      <h2 class="h4 mb-2">🎟️ Tickets (latest, this lot first)</h2>
      <div class="table-responsive">
        <table class="table table-dark table-striped align-middle">
          <thead><tr>
            <th>#</th><th>Lot</th><th>Spot</th><th>Type</th><th>Status</th><th>Entry</th><th>Exit</th>
          </tr></thead>
          <tbody>
          <?php foreach($tickets as $t): ?>
            <tr>
              <td><?= (int)$t['ticket_id'] ?></td>
              <td><?= htmlspecialchars($t['lot_name']) ?></td>
              <td><?= htmlspecialchars($t['spot_number']) ?> (ID <?= (int)$t['spot_id'] ?>)</td>
              <td><span class="badge text-bg-dark"><?= htmlspecialchars($t['spot_type']) ?></span></td>
              <td><span class="badge <?= statusBadgeClass($t['status']) ?>"><?= htmlspecialchars($t['status']) ?></span></td>
              <td><?= htmlspecialchars($t['entry_time']) ?></td>
              <td><?= htmlspecialchars($t['exit_time'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Payments -->
    <section id="payments" class="mb-5">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <h2 class="h4 m-0">💳 Recent Payments (<?= (int)$limitPy ?>)</h2>
        <form class="d-flex gap-2" method="get">
          <input type="hidden" name="lot_id" value="<?= htmlspecialchars($lotId) ?>">
          <select class="form-select" name="method" onchange="this.form.submit()">
            <option value="">All methods</option>
            <option value="cash"    <?= $method==='cash'?'selected':'' ?>>cash</option>
            <option value="qr-code" <?= $method==='qr-code'?'selected':'' ?>>qr-code</option>
            <option value="credit"  <?= $method==='credit'?'selected':'' ?>>credit</option>
          </select>
          <noscript><button class="btn btn-primary">Filter</button></noscript>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-dark table-hover align-middle">
          <thead><tr>
            <th>#</th><th>Ticket</th><th>Lot</th><th>Spot</th><th class="text-end">Amount</th><th>Method</th><th>Paid at</th>
          </tr></thead>
          <tbody>
            <?php foreach($payments as $p): ?>
              <tr>
                <td><?= (int)$p['payment_id'] ?></td>
                <td>#<?= (int)$p['ticket_id'] ?></td>
                <td><?= htmlspecialchars($p['lot_name'] ?? '—') ?></td>
                <td><?= htmlspecialchars($p['spot_number'] ?? '—') ?></td>
                <td class="text-end"><?= number_format((float)$p['amount'], 2) ?></td>
                <td><span class="badge text-bg-primary"><?= htmlspecialchars($p['method']) ?></span></td>
                <td><?= htmlspecialchars($p['paid_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

  </main>

  <footer class="border-top py-4">
    <div class="container page-wrap text-center text-secondary small">
      Built for your schema — rate_plan, parking_lot, spot, ticket, payment
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
