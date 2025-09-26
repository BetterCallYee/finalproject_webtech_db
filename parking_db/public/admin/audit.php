<?php
require_once __DIR__ . '/../../inc/util.php';
require_once __DIR__ . '/../../inc/auth.php';
require_admin();
require __DIR__ . '/../../inc/db.php';

function s($v) { return trim((string)($v ?? '')); }
function i($v) { return (int)($v ?? 0); }

// Filters
$q = s($_GET['q'] ?? '');
$action = s($_GET['action'] ?? '');
$user_id = i($_GET['user_id'] ?? 0);
$from = s($_GET['from'] ?? ''); // yyyy-mm-dd
$to = s($_GET['to'] ?? '');     // yyyy-mm-dd
$page = max(1, i($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

$where = [];
$params = [];
if ($action !== '') { $where[] = 'al.action = ?'; $params[] = $action; }
if ($user_id) { $where[] = 'al.actor_user_id = ?'; $params[] = $user_id; }
if ($q !== '') {
  $like = '%' . $q . '%';
  $where[] = '(al.action LIKE ? OR COALESCE(JSON_UNQUOTE(al.details), "") LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
  array_push($params, $like, $like, $like, $like);
}
if ($from !== '') { $where[] = 'DATE(al.created_at) >= ?'; $params[] = $from; }
if ($to !== '')   { $where[] = 'DATE(al.created_at) <= ?'; $params[] = $to; }

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// Total count for pagination
$stCnt = $pdo->prepare("SELECT COUNT(*) FROM audit_log al LEFT JOIN user u ON u.user_id = al.actor_user_id $whereSql");
$stCnt->execute($params);
$total = (int)$stCnt->fetchColumn();
$pages = max(1, (int)ceil($total / $limit));
if ($page > $pages) { $page = $pages; $offset = ($page - 1) * $limit; }

// Fetch rows
$sql = "SELECT al.log_id, al.actor_user_id, al.action, al.details, al.created_at,
               u.name AS actor_name, u.email AS actor_email
        FROM audit_log al
        LEFT JOIN user u ON u.user_id = al.actor_user_id
        $whereSql
        ORDER BY al.log_id DESC
        LIMIT $limit OFFSET $offset";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

// Popular actions for filter dropdown
$actions = $pdo->query("SELECT action, COUNT(*) cnt FROM audit_log GROUP BY action ORDER BY cnt DESC LIMIT 50")->fetchAll();

// Log view
audit($pdo, 'admin_audit_view', [
  'path' => $_SERVER['REQUEST_URI'] ?? '/admin/audit.php',
  'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
  'filters' => [ 'q'=>$q, 'action'=>$action, 'user_id'=>$user_id, 'from'=>$from, 'to'=>$to, 'page'=>$page ]
]);

function hsum($details) {
  if ($details === null || $details === '') return '';
  $arr = json_decode($details, true);
  if (json_last_error() === JSON_ERROR_NONE) {
    $oneLine = json_encode($arr, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if (strlen($oneLine) > 140) return substr($oneLine, 0, 140) . '…';
    return $oneLine;
  }
  $s = (string)$details;
  return strlen($s) > 140 ? substr($s, 0, 140) . '…' : $s;
}

function pretty_json($details) {
  if ($details === null || $details === '') return '';
  $arr = json_decode($details, true);
  if (json_last_error() === JSON_ERROR_NONE) {
    return json_encode($arr, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
  }
  return (string)$details;
}

function qs(array $overrides = []) {
  $q = $_GET;
  foreach ($overrides as $k=>$v) { $q[$k] = $v; }
  return '?' . http_build_query(array_filter($q, fn($v) => $v !== null && $v !== ''));
}
?>

<!-- Minimal CSS and the same admin navbar style as index admin -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background:#0f1219; color:#eaf0ff; font: 14px/1.5 system-ui, -apple-system, Segoe UI, Roboto, Inter, Arial }
  .container-narrow { max-width: 1100px; margin: 0 auto; padding: 16px }
  .card { background:#0f1219; border:1px solid #1f2937; border-radius:14px; padding:16px; box-shadow:0 2px 10px rgba(0,0,0,.25) }
  .table { color:#eaf0ff }
  .table thead th { border-color:#1f2937 }
  .table td, .table th { border-color:#1f2937; vertical-align: top }
  .muted { color:#9fb0d0 }
  /* Admin navbar copied style */
  .admin-nav { position: sticky; top: 0; z-index: 50; background: #111827; border-bottom: 1px solid #1f2937; backdrop-filter: saturate(120%) blur(6px); }
  .admin-nav .wrap { display: flex; gap: 12px; align-items: center; justify-content: space-between; padding: 10px 16px; max-width: 1200px; margin: 0 auto; }
  .admin-nav .links, .admin-nav .actions { display: flex; gap: 8px; align-items: center; overflow: auto; }
  .admin-nav a { color: #cbd5e1; text-decoration: none; padding: 6px 10px; border-radius: 8px; white-space: nowrap; transition: background .15s, color .15s; font-size: 14px; }
  .admin-nav a:hover { background: #1f2937; color: #fff; }
  .admin-nav a.brand { font-weight: 700; color: #fff; padding: 6px 0; margin-right: 4px; font-size: 15px; }
  .admin-nav a.danger { color: #fca5a5; }
  @media (max-width: 640px) { .admin-nav .wrap { padding: 8px 10px; } }
  details > summary { cursor: pointer; }
  .filters .form-control, .filters .form-select { background:#fff; color:#000; }
</style>

<nav class="admin-nav">
  <div class="wrap">
    <div class="links">
      <a href="index.php" class="brand">Admin Console</a>
      <a href="index.php#reports">Reports</a>
      <a href="index.php#dashboard">Dashboard</a>
      <a href="index.php#rates">Rates</a>
      <a href="index.php#reservations">Reservations</a>
      <a href="index.php#tickets">Tickets</a>
      <a href="audit.php">Audit Log</a>
    </div>
    <div class="actions">
      <a href="../index.php">Back to Site</a>
      <a href="../logout.php" class="danger">Logout</a>
    </div>
  </div>
  </nav>

<div class="container-narrow" style="margin-top:16px;">
  <div class="card">
    <h3 style="color:white; margin:0 0 12px 0; font-weight:700;">Audit Log</h3>

    <form method="get" class="row g-2 filters" style="align-items:end; margin-bottom:12px;">
      <div class="col-sm-4 col-md-3">
        <label class="form-label text-white">Action</label>
        <select name="action" class="form-select">
          <option value="">All</option>
          <?php foreach ($actions as $a): $val = (string)$a['action']; ?>
            <option value="<?= h($val) ?>" <?= $action === $val ? 'selected' : '' ?>><?= h($val) ?> (<?= (int)$a['cnt'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4 col-md-3">
        <label class="form-label text-white">Actor User ID</label>
        <input type="number" name="user_id" class="form-control" value="<?= $user_id ? (int)$user_id : '' ?>" placeholder="e.g. 1">
      </div>
      <div class="col-sm-8 col-md-4">
        <label class="form-label text-white">Search (action, details, name, email)</label>
        <input type="text" name="q" class="form-control" value="<?= h($q) ?>" placeholder="type to search...">
      </div>
      <div class="col-6 col-md-1">
        <label class="form-label text-white">From</label>
        <input type="date" name="from" class="form-control" value="<?= h($from) ?>">
      </div>
      <div class="col-6 col-md-1">
        <label class="form-label text-white">To</label>
        <input type="date" name="to" class="form-control" value="<?= h($to) ?>">
      </div>
      <div class="col-12 col-md-12">
        <button class="btn btn-primary">Search</button>
        <a class="btn btn-secondary" href="<?= strtok($_SERVER['REQUEST_URI'],'?') ?>">Reset</a>
      </div>
    </form>

    <div class="muted" style="margin-bottom:8px;">
      Total <?= (int)$total ?> rows • Page <?= (int)$page ?> / <?= (int)$pages ?>
    </div>

    <div class="table-responsive">
      <table class="table table-dark table-striped align-middle">
        <thead>
          <tr>
            <th style="width:100px;">ID</th>
            <th style="width:180px;">Time</th>
            <th style="width:160px;">Action</th>
            <th style="width:220px;">Actor</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>#<?= (int)$r['log_id'] ?></td>
              <td style="white-space:nowrap;"><?= h($r['created_at']) ?></td>
              <td><?= h($r['action']) ?></td>
              <td>
                <?php if ($r['actor_user_id']): ?>
                  #<?= (int)$r['actor_user_id'] ?>
                  <?php if ($r['actor_name'] || $r['actor_email']): ?>
                    <div class="muted" style="font-size:12px;">
                      <?= h($r['actor_name'] ?? '') ?> <?= $r['actor_email'] ? '(' . h($r['actor_email']) . ')' : '' ?>
                    </div>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="muted">(system)</span>
                <?php endif; ?>
              </td>
              <td>
                <?php $sum = hsum($r['details']); $pretty = pretty_json($r['details']); ?>
                <?php if ($pretty !== ''): ?>
                  <details>
                    <summary><?= h($sum) ?></summary>
                    <pre style="margin:8px 0; color:#eaf0ff; white-space:pre-wrap;"><?= h($pretty) ?></pre>
                  </details>
                <?php else: ?>
                  <span class="muted">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="d-flex justify-content-between align-items-center" style="margin-top:8px;">
      <div>
        <?php if ($page > 1): ?>
          <a class="btn btn-outline-light btn-sm" href="<?= qs(['page'=>$page-1]) ?>">« Prev</a>
        <?php endif; ?>
      </div>
      <div class="muted">Page <?= (int)$page ?> / <?= (int)$pages ?></div>
      <div>
        <?php if ($page < $pages): ?>
          <a class="btn btn-outline-light btn-sm" href="<?= qs(['page'=>$page+1]) ?>">Next »</a>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
