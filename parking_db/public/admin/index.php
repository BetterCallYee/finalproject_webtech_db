<?php
require_once __DIR__ . '/../../inc/util.php';
require_once __DIR__ . '/../../inc/auth.php';
require_admin();
require __DIR__ . '/../../inc/db.php';

$notice = null; // ['type'=>'ok|err', 'msg'=>'...']

function enum_pick(string $val, array $allow, string $fallback)
{
  return in_array($val, $allow, true) ? $val : $fallback;
}
function i($v)
{
  return (int)($v ?? 0);
}
function f($v)
{
  return (float)($v ?? 0);
}
function s($v)
{
  return trim((string)($v ?? ''));
}

// Handle CRUD actions (single-page console)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $entity = $_POST['entity'] ?? '';
  $action = $_POST['action'] ?? '';

  try {
    if ($entity === 'user') {
      if ($action === 'create') {
        $name = s($_POST['name'] ?? '');
        $email = s($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $role = enum_pick($_POST['role'] ?? 'user', ['user', 'admin'], 'user');
        if ($name && $email && $password) {
          $st = $pdo->prepare("INSERT INTO user(name,email,password_hash,role) VALUES(?,?,?,?)");
          $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
          audit($pdo, 'user_create', ['email' => $email, 'role' => $role]);
          $notice = ['type' => 'ok', 'msg' => 'User created'];
        } else {
          $notice = ['type' => 'err', 'msg' => 'Missing required fields for user'];
        }
      } elseif ($action === 'update') {
        $user_id = i($_POST['user_id'] ?? 0);
        $name = s($_POST['name'] ?? '');
        $role = enum_pick($_POST['role'] ?? 'user', ['user', 'admin'], 'user');
        $st = $pdo->prepare("UPDATE user SET name=?, role=? WHERE user_id=?");
        $st->execute([$name, $role, $user_id]);
        audit($pdo, 'user_update', ['user_id' => $user_id, 'role' => $role]);
        $notice = ['type' => 'ok', 'msg' => 'User updated'];
      } elseif ($action === 'reset_password') {
        $user_id = i($_POST['user_id'] ?? 0);
        $password = (string)($_POST['password'] ?? '');
        if ($password) {
          $st = $pdo->prepare("UPDATE user SET password_hash=? WHERE user_id=?");
          $st->execute([password_hash($password, PASSWORD_DEFAULT), $user_id]);
          audit($pdo, 'user_reset_password', ['user_id' => $user_id]);
          $notice = ['type' => 'ok', 'msg' => 'Password reset'];
        } else {
          $notice = ['type' => 'err', 'msg' => 'Password cannot be empty'];
        }
      } elseif ($action === 'delete') {
        $user_id = i($_POST['user_id'] ?? 0);
        $st = $pdo->prepare("DELETE FROM user WHERE user_id=?");
        $st->execute([$user_id]);
        audit($pdo, 'user_delete', ['user_id' => $user_id]);
        $notice = ['type' => 'ok', 'msg' => 'User deleted'];
      }
    }

    if ($entity === 'lot') {
      if ($action === 'create') {
        $name = s($_POST['name'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        if ($name) {
          $pdo->prepare("INSERT INTO lot(name,active) VALUES(?,?)")->execute([$name, $active]);
          audit($pdo, 'lot_create', compact('name', 'active'));
          $notice = ['type' => 'ok', 'msg' => 'Lot created'];
        } else {
          $notice = ['type' => 'err', 'msg' => 'Lot name is required'];
        }
      } elseif ($action === 'update') {
        $lot_id = i($_POST['lot_id'] ?? 0);
        $name = s($_POST['name'] ?? '');
        $active = ((int)($_POST['active'] ?? 0)) ? 1 : 0;
        $pdo->prepare("UPDATE lot SET name=?, active=? WHERE lot_id=?")->execute([$name, $active, $lot_id]);
        audit($pdo, 'lot_update', compact('lot_id', 'name', 'active'));
        $notice = ['type' => 'ok', 'msg' => 'Lot updated'];
      } elseif ($action === 'delete') {
        $lot_id = i($_POST['lot_id'] ?? 0);
        $pdo->prepare("DELETE FROM lot WHERE lot_id=?")->execute([$lot_id]);
        audit($pdo, 'lot_delete', compact('lot_id'));
        $notice = ['type' => 'ok', 'msg' => 'Lot deleted'];
      }
    }

    if ($entity === 'spot') {
      if ($action === 'create') {
        $lot_id = i($_POST['lot_id'] ?? 0);
        $label = s($_POST['label'] ?? '');
        $status = enum_pick($_POST['status'] ?? 'free', ['free', 'occupied', 'reserved', 'maintenance'], 'free');
        if ($lot_id && $label) {
          $pdo->prepare("INSERT INTO spot(lot_id,label,status) VALUES(?,?,?)")->execute([$lot_id, $label, $status]);
          audit($pdo, 'spot_create', compact('lot_id', 'label', 'status'));
          $notice = ['type' => 'ok', 'msg' => 'Spot created'];
        } else {
          $notice = ['type' => 'err', 'msg' => 'Lot and label are required for spot'];
        }
      } elseif ($action === 'update') {
        $spot_id = i($_POST['spot_id'] ?? 0);
        $label = s($_POST['label'] ?? '');
        $status = enum_pick($_POST['status'] ?? 'free', ['free', 'occupied', 'reserved', 'maintenance'], 'free');
        $pdo->prepare("UPDATE spot SET label=?, status=? WHERE spot_id=?")->execute([$label, $status, $spot_id]);
        audit($pdo, 'spot_update', compact('spot_id', 'label', 'status'));
        $notice = ['type' => 'ok', 'msg' => 'Spot updated'];
      } elseif ($action === 'delete') {
        $spot_id = i($_POST['spot_id'] ?? 0);
        $pdo->prepare("DELETE FROM spot WHERE spot_id=?")->execute([$spot_id]);
        audit($pdo, 'spot_delete', compact('spot_id'));
        $notice = ['type' => 'ok', 'msg' => 'Spot deleted'];
      }
    }

    if ($entity === 'rate') {
      if ($action === 'create') {
        $lot_id = i($_POST['lot_id'] ?? 0);
        $vehicle_type = enum_pick(s($_POST['vehicle_type'] ?? ''), ['car', 'motorcycle', 'van'], 'car');
        $hourly_rate = f($_POST['hourly_rate'] ?? 0);
        $daily_max = f($_POST['daily_max'] ?? 0);
        $active = ((int)($_POST['active'] ?? 0)) ? 1 : 0;
        $pdo->prepare("INSERT INTO rate_plan(lot_id,vehicle_type,hourly_rate,daily_max,active) VALUES(?,?,?,?,?)")
          ->execute([$lot_id, $vehicle_type, $hourly_rate, $daily_max, $active]);
        audit($pdo, 'rate_plan_create', compact('lot_id', 'vehicle_type', 'hourly_rate', 'daily_max', 'active'));
        $notice = ['type' => 'ok', 'msg' => 'Rate plan created'];
      } elseif ($action === 'update') {
        $lot_id = i($_POST['lot_id'] ?? 0);
        $vehicle_type = enum_pick(s($_POST['vehicle_type'] ?? ''), ['car', 'motorcycle', 'van'], 'car');
        $hourly_rate = f($_POST['hourly_rate'] ?? 0);
        $daily_max = f($_POST['daily_max'] ?? 0);
        $active = ((int)($_POST['active'] ?? 0)) ? 1 : 0;
        $pdo->prepare("UPDATE rate_plan SET hourly_rate=?, daily_max=?, active=? WHERE lot_id=? AND vehicle_type=?")
          ->execute([$hourly_rate, $daily_max, $active, $lot_id, $vehicle_type]);
        audit($pdo, 'rate_plan_update', compact('lot_id', 'vehicle_type', 'hourly_rate', 'daily_max', 'active'));
        $notice = ['type' => 'ok', 'msg' => 'Rate plan updated'];
      } elseif ($action === 'delete') {
        $lot_id = i($_POST['lot_id'] ?? 0);
        $vehicle_type = enum_pick(s($_POST['vehicle_type'] ?? ''), ['car', 'motorcycle', 'van'], 'car');
        $pdo->prepare("DELETE FROM rate_plan WHERE lot_id=? AND vehicle_type=?")->execute([$lot_id, $vehicle_type]);
        audit($pdo, 'rate_plan_delete', compact('lot_id', 'vehicle_type'));
        $notice = ['type' => 'ok', 'msg' => 'Rate plan deleted'];
      }
    }

    if ($entity === 'reservation') {
      if ($action === 'update') {
        $res_id = i($_POST['res_id'] ?? 0);
        $status = enum_pick(s($_POST['status'] ?? ''), ['hold', 'confirmed', 'cancelled', 'completed'], 'hold');
        $pdo->prepare("UPDATE reservation SET status=? WHERE res_id=?")->execute([$status, $res_id]);
        audit($pdo, 'reservation_update', compact('res_id', 'status'));
        $notice = ['type' => 'ok', 'msg' => 'Reservation updated'];
      } elseif ($action === 'delete') {
        $res_id = i($_POST['res_id'] ?? 0);
        $pdo->prepare("DELETE FROM reservation WHERE res_id=?")->execute([$res_id]);
        audit($pdo, 'reservation_delete', compact('res_id'));
        $notice = ['type' => 'ok', 'msg' => 'Reservation deleted'];
      }
    }

    if ($entity === 'ticket') {
      if ($action === 'update') {
        $res_id = i($_POST['res_id'] ?? 0);
        $amount = f($_POST['amount'] ?? 0);
        $pdo->prepare("UPDATE ticket SET amount=? WHERE res_id=?")->execute([$amount, $res_id]);
        audit($pdo, 'ticket_update', compact('res_id', 'amount'));
        $notice = ['type' => 'ok', 'msg' => 'Ticket updated'];
      } elseif ($action === 'delete') {
        $res_id = i($_POST['res_id'] ?? 0);
        $pdo->prepare("DELETE FROM ticket WHERE res_id=?")->execute([$res_id]);
        audit($pdo, 'ticket_delete', compact('res_id'));
        $notice = ['type' => 'ok', 'msg' => 'Ticket deleted'];
      }
    }

    // No CRUD for contact_issue here; reports shown read-only at top
  } catch (Throwable $e) {
    // แปล error PDO ที่พบบ่อยให้อ่านง่าย
    $msg = $e->getMessage();
    if (stripos($msg, '1062') !== false || stripos($msg, 'Duplicate') !== false) {
      $notice = ['type' => 'err', 'msg' => 'Duplicate value (unique constraint).'];
    } elseif (stripos($msg, '1451') !== false || stripos($msg, 'foreign key') !== false) {
      $notice = ['type' => 'err', 'msg' => 'Cannot delete/update due to related records (FK constraint).'];
    } else {
      $notice = ['type' => 'err', 'msg' => 'DB error: ' . $msg];
    }
  }

  // PRG — redirect กลับหน้าเดิมเสมอ
  header('Location: ' . ($_SERVER['REQUEST_URI'] ?? 'index.php'));
  exit;
}

// KPI
$k = kpi_today($pdo);

// Visitor counter: log and compute admin page views and user visitors
audit($pdo, 'admin_page_view', [
  'path' => $_SERVER['REQUEST_URI'] ?? '/admin/index.php',
  'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
]);
$admin_visits_today = (int)$pdo->query("SELECT COUNT(*) FROM audit_log WHERE action='admin_page_view' AND DATE(created_at)=CURDATE()")->fetchColumn();
$admin_visits_total = (int)$pdo->query("SELECT COUNT(*) FROM audit_log WHERE action='admin_page_view'")->fetchColumn();
$total_users = (int)$pdo->query("SELECT COUNT(*) FROM user")->fetchColumn();
$user_visitors_today = (int)$pdo->query("SELECT COUNT(DISTINCT actor_user_id) FROM audit_log WHERE action='login_success' AND DATE(created_at)=CURDATE()")->fetchColumn();

// Data for CRUD sections
$lots = $pdo->query("SELECT lot_id, name, active FROM lot ORDER BY lot_id")->fetchAll();
$users = $pdo->query("SELECT user_id, name, email, COALESCE(role,'user') role FROM user ORDER BY user_id DESC LIMIT 200")->fetchAll();
$spots = $pdo->query("SELECT spot_id, lot_id, label, status FROM spot ORDER BY spot_id DESC LIMIT 200")->fetchAll();
$rates = $pdo->query("SELECT rp.*, l.name lot FROM rate_plan rp JOIN lot l ON l.lot_id=rp.lot_id ORDER BY l.lot_id, vehicle_type")->fetchAll();
$reservations = $pdo->query("SELECT r.res_id, r.user_id, r.spot_id, r.vehicle_type, r.start_time, r.end_time, r.status FROM reservation r ORDER BY r.res_id DESC LIMIT 100")->fetchAll();
$tickets = $pdo->query("SELECT res_id, spot_id, checkin_time, checkout_time, amount FROM ticket ORDER BY res_id DESC LIMIT 100")->fetchAll();

// Contacts search filters (Urgent Reports)
$contact_id = i($_GET['contact_id'] ?? 0);
$contact_q = s($_GET['contact_q'] ?? '');
$contact_status = s($_GET['contact_status'] ?? '');
$where = [];
$params = [];
// status: default open (new+triaged) unless 'all' or specific provided
if ($contact_status === 'all') {
  // no status filter
} elseif ($contact_status === 'new' || $contact_status === 'triaged') {
  $where[] = 'status = ?';
  $params[] = $contact_status;
} else {
  $where[] = "status IN ('new','triaged')";
}
if ($contact_id) { $where[] = 'id = ?'; $params[] = $contact_id; }
if ($contact_q !== '') {
  $like = '%' . $contact_q . '%';
  $where[] = '(subject LIKE ? OR message LIKE ? OR name LIKE ? OR email LIKE ?)';
  array_push($params, $like, $like, $like, $like);
}
$sql_contacts = "SELECT id, name, email, subject, message, page_url, user_agent, INET6_NTOA(ip_addr) ip, status, created_at FROM contact_issue";
if ($where) $sql_contacts .= ' WHERE ' . implode(' AND ', $where);
$sql_contacts .= ' ORDER BY created_at DESC LIMIT 100';
$stc = $pdo->prepare($sql_contacts);
$stc->execute($params);
$contacts = $stc->fetchAll();
?>

<!-- วาง CSS ไว้ตรงนี้ -->
 

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

<style>
  :root {
    --bg: #0f1219;
    --card: #0f1219;
    --text: #eaf0ff;
    --muted: #9fb0d0;
    --ok: #3ccf7a;
    --err: #ff5b6b;
    --warn: #f5a524;
    --line: #0f1219;
  }

  * {
    box-sizing: border-box
  }

  html,
  body {
    margin: 0;
    padding: 0;
    background: var(--bg);
    color: var(--text);
    font: 14px/1.5 system-ui, -apple-system, Segoe UI, Roboto, Inter, Arial
  }

  a {
    color: var(--brand);
    text-decoration: none
  }

  .muted {
    color: var(--muted);
    font-size: .9em
  }

  .grid {
    display: grid;
    gap: 12px
  }

  .cols-4 {
    grid-template-columns: repeat(4, minmax(0, 1fr))
  }

  @media (max-width:1200px) {
    .cols-4 {
      grid-template-columns: repeat(2, minmax(0, 1fr))
    }
  }

  @media (max-width:720px) {
    .cols-4 {
      grid-template-columns: 1fr
    }
  }

  .admin-sections {
    grid-template-columns: 1fr
  }

  .card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 14px 16px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, .25)
  }

  .card h3 {
    margin: .2rem 0 1rem 0;
    font-weight: 600
  }

  .kpi-value {
    font-size: 1.8rem;
    font-weight: 700;
    letter-spacing: .3px
  }

  .row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px
  }

  .stack {
    display: flex;
    flex-direction: column;
    gap: 8px
  }

  label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: .85rem
  }

  label>span {
    color: var(--muted)
  }

  input,
  select,
  button,
  .btn {
    appearance: none;
    border: 1px solid var(--line);
    background: white;
    color: black;
    padding: 9px 10px;
    border-radius: 10px;
    outline: none;
    min-height: 38px;
  }

  input:focus,
  select:focus {
    border-color: #2e7bff;
    box-shadow: 0 0 0 3px rgba(78, 139, 255, .15)
  }



  .table-wrap {
    border: 1px solid var(--line);
    border-radius: 12px;
    overflow: auto
  }

  .table-wrap.rows-5 {
    max-height: 320px
  }

  .table {
    border-collapse: collapse;
    width: 100%;
    min-width: 720px
  }

  .table th,
  .table td {
    padding: 10px 12px;
    border-bottom: 1px solid var(--line);
    text-align: left;
    white-space: nowrap
  }

  .table thead th {
    position: sticky;
    top: 0;
    background: #0f141a;
    z-index: 1;
    font-size: .85rem;
    color: #c8d2e1
  }

  /* Single-line clip with ellipsis for long text */
  .clip { max-width: 420px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

  details.edit summary {
    cursor: pointer;
    list-style: none;
    margin: 2px 0px;
  }

  details.edit summary::-webkit-details-marker {
    display: none;
  }

  details.edit summary {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 8px;


  }

  details.edit[open] summary {
    border-style: solid
  }

  .alert {
    padding: 8px 10px;
    border-radius: 10px;
    margin: 8px 0;
    border: 1px solid var(--line)
  }

  .alert.ok {
    background: rgba(24, 195, 126, .12);
    color: #a7f3c7
  }

  .alert.err {
    background: rgba(255, 107, 107, .12);
    color: #ffc7c7
  }

  .alert.warn {
    background: rgba(255, 183, 77, .12);
    color: #ffe1b5
  }
</style>

<!-- Admin Navbar (clean, minimal) -->
<style>
  .admin-nav { position: sticky; top: 0; z-index: 50; background: #111827; border-bottom: 1px solid #1f2937; backdrop-filter: saturate(120%) blur(6px); }
  .admin-nav .wrap { display: flex; gap: 12px; align-items: center; justify-content: space-between; padding: 10px 16px; max-width: 1200px; margin: 0 auto; }
  .admin-nav .links, .admin-nav .actions { display: flex; gap: 8px; align-items: center; overflow: auto; }
  .admin-nav a { color: #cbd5e1; text-decoration: none; padding: 6px 10px; border-radius: 8px; white-space: nowrap; transition: background .15s, color .15s; font-size: 14px; }
  .admin-nav a:hover { background: #1f2937; color: #fff; }
  .admin-nav a.brand { font-weight: 700; color: #fff; padding: 6px 0; margin-right: 4px; font-size: 15px; }
  .admin-nav a.danger { color: #fca5a5; }
  @media (max-width: 640px) { .admin-nav .wrap { padding: 8px 10px; } }
</style>
<nav class="admin-nav">
  <div class="wrap">
    <div class="links">
      <a href="#" class="brand" onclick="event.preventDefault(); window.scrollTo({top:0, behavior:'smooth'});">Admin Console</a>
      <a href="#reports">Reports</a>
      <a href="#dashboard">Dashboard</a>
      <a href="#rates">Rates</a>
      <a href="#reservations">Reservations</a>
      <a href="#tickets">Tickets</a>
      <a href="audit.php">Audit Log</a>
    </div>
    <div class="actions">
      <a href="../index.php">Back to Site</a>
      <a href="../logout.php" class="danger">Logout</a>
    </div>
  </div>
</nav>

<?php if ($notice): ?>
  <div class="alert <?= $notice['type'] === 'ok' ? 'ok' : 'err' ?>" style="padding:8px 10px;border-radius:8px;margin:8px 0">
    <?= h($notice['msg']) ?>
  </div>
<?php endif; ?>

<section class="card" style="background-color: #0f1219; margin: 5% 15%;">
  <div class="card">
    <h3 id="reports" style="color: white; font-weight: 700;">Urgent Reports</h3>
    <form method="get" class="row" style="margin:24px 0px; align-items:flex-end;">
      <label style="flex:1"><span style="color:#c8d2e1">Subject / Message / Name / Email</span>
        <input type="text" name="contact_q" value="<?= h($contact_q) ?>" placeholder="Search text...">
      </label>
      <label style="flex:0"><span style="color:#c8d2e1">Status</span>
        <select name="contact_status">
          <?php $cs = $contact_status; ?>
          <option value="" <?= ($cs === '' ? 'selected' : '') ?>>open (new + triaged)</option>
          <option value="new" <?= ($cs === 'new' ? 'selected' : '') ?>>new</option>
          <option value="triaged" <?= ($cs === 'triaged' ? 'selected' : '') ?>>triaged</option>
          <option value="all" <?= ($cs === 'all' ? 'selected' : '') ?>>all</option>
        </select>
      </label>
      <label style="flex:0"><button class="btn btn-primary" type="submit">Search</button></label>
      <label style="flex:0"><a class="btn btn-secondary" href="<?= strtok($_SERVER['REQUEST_URI'],'?') ?>">Reset</a></label>
    </form>
    <div class="table-wrap rows-5">
      <table class="table table-dark table-striped align-middle">
        <thead>
          <tr>
            <th>ID</th>
            <th>Subject</th>
            <th>Message</th>
            <th>From</th>
            <th>Status</th>
            <th>Submitted</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$contacts): ?>
            <tr>
              <td colspan="6" class="muted">No urgent reports</td>
            </tr>
            <?php else: foreach ($contacts as $c): ?>
            <tr>
              <td><?= (int)$c['id'] ?></td>
              <td><?= h($c['subject']) ?></td>
              <td class="clip" title="<?= h($c['message']) ?>"><?= h($c['message']) ?></td>
              <td><?= h($c['name']) ?> &lt;<?= h($c['email']) ?>&gt;</td>
              <td><?= h($c['status']) ?></td>
              <td style="white-space:nowrap;">&nbsp;<?= h($c['created_at']) ?></td>
            </tr>
          <?php endforeach;
          endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div id="dashboard" class="grid cols-4 admin-kpis ">
    <div class="card">
      <h3 style="color: white;">Today's income</h3>
      <div style="color: white;" class="kpi-value"><?= number_format($k['revenue_today'], 2) ?></div>
    </div>
    <div class="card">
      <h3 style="color: white;">Usage (approx.)</h3>
      <div style="color: white;" class="kpi-value"><?= number_format($k['occupancy'], 1) ?>%</div>
    </div>
    <div class="card">
      <h3 style="color: white;">Reserved space</h3>
      <div style="color: white;" class="kpi-value"><?= $k['active_reservations'] ?></div>
    </div>
    <div class="card">
      <h3 style="color: white;">Visitors</h3>
      <div style="color: white;" class="kpi-value" style="font-size:1.4rem">Users Today: <?= $user_visitors_today ?></div>
      <div class="muted">Admin Today: <?= $admin_visits_today ?> · Admin Total: <?= $admin_visits_total ?></div>
      <div class="muted">Total Users: <?= $total_users ?></div>
    </div>
  </div>

  <div class="grid cols-4 admin-sections" style="margin-top:12px">
    <!-- ==== Manage Users ==== -->
    <div class="card">
      <h3 style="color: white; margin: 24px 12px; font-weight: 700;">Manage Users</h3>
      <form method="post" class="row" style="margin-bottom:10px">
        <?php csrf_field(); ?>
        <input type="hidden" name="entity" value="user">
        <input type="hidden" name="action" value="create">
        <label style="flex:1; margin: 24px 8px; font-weight: 700;"><span style="color: white;">Name</span><input name="name" required></label>
        <label style="flex:2; margin: 24px 8px; font-weight: 700;"><span style="color: white;">Email</span><input name="email" type="email" required></label>
        <label style="flex:2; margin: 24px 8px; font-weight: 700;"><span style="color: white;">Password</span><input name="password" type="password" required></label>
        <label style="flex:0; margin: 24px 0px; font-weight: 700;"><span style="color: white;">Role</span>
          <select name="role">
            <option value="user">user</option>
            <option value="admin">admin</option>
          </select>
        </label>
        <label style="flex:1; margin: 46px 0px 12px 0px;"><button class="btn btn-success" type="submit">Add User</button></label>
      </form>
      <div class="table-wrap rows-5">
        <table class="table table-dark table-striped align-middle">
          <thead>
            <tr>
              <th style=>ID</th>
              <th style=>Name</th>
              <th style=>Email</th>
              <th style=>Role</th>
              <th style=>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><?= (int)$u['user_id'] ?></td>
                <td><?= h($u['name']) ?></td>
                <td><?= h($u['email']) ?></td>
                <td><?= h($u['role']) ?></td>
                <td>
                  <details class="edit">
                    <summary class="btn btn-warning" style="padding: 8px 18px;">Edit</summary>
                    <form method="post" class="stack" style="margin-top:8px">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="entity" value="user">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                      <label><span style="color: black;">Name</span><input name="name" value="<?= h($u['name']) ?>"></label>
                      <label><span style="color: black;">Role</span>
                        <select name="role">
                          <option value="user" <?= ($u['role'] === 'user' ? 'selected' : '') ?>>user</option>
                          <option value="admin" <?= ($u['role'] === 'admin' ? 'selected' : '') ?>>admin</option>
                        </select>
                      </label>
                      <label><button class="btn btn-success" type="submit">Save</button></label>
                    </form>
                    <form method="post" class="row" style="gap:6px; margin-top:8px">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="entity" value="user">
                      <input type="hidden" name="action" value="reset_password">
                      <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                      <label><input name="password" type="password" placeholder="New password" required></label>
                      <label><button class="btn btn-secondary" type="submit">Reset PW</button></label>

                    </form>
                  </details>
                  <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this user?')">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="entity" value="user">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                    <button class="btn btn-danger" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ==== Manage Lots ==== -->
    <div class="card">
      <h3 style="font-weight: 700; color: white;">Manage Lots</h3>

      <div class="table-wrap rows-5">
        <table class="table table-dark table-striped align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Active</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lots as $l): ?>
              <tr>
                <td><?= (int)$l['lot_id'] ?></td>
                <td><?= h($l['name']) ?></td>
                <td><?= (int)$l['active'] ? 'Yes' : 'No' ?></td>
                <td>
                  <!-- Quick toggle active -->
                  <form method="post">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="entity" value="lot">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="lot_id" value="<?= (int)$l['lot_id'] ?>">
                    <input type="hidden" name="name" value="<?= h($l['name']) ?>">
                  </form>

                  <details class="edit">
                    <summary class="btn btn-warning" style="padding: 8px 18px;">Edit</summary>
                    <form method="post" class="stack">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="entity" value="lot">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="lot_id" value="<?= (int)$l['lot_id'] ?>">
                      <label><span style="color: white;">Name</span><input name="name" value="<?= h($l['name']) ?>"></label>
                      <button class="btn btn-success" type="submit">Save</button>
                    </form>
                  </details>
                  <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this lot?')">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="entity" value="lot">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="lot_id" value="<?= (int)$l['lot_id'] ?>">
                    <button class="btn btn-danger" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ==== Manage Spots ==== -->
    <div class="card">
      <h3 style="font-weight: 700; color: white;">Manage Spots</h3>
      <form method="post" class="row" style="margin-bottom:10px">
        <?php csrf_field(); ?>
        <input type="hidden" name="entity" value="spot">
        <input type="hidden" name="action" value="create">
        <label style="flex:3; margin: 24px 8px; font-weight: 700;"><span style="color: white; font-weight: 700;">Lot</span>
          <select name="lot_id" required>
            <?php foreach ($lots as $l) echo '<option value="' . $l['lot_id'] . '">' . h($l['name']) . '</option>'; ?>
          </select>
        </label>
        <label style="flex:1; margin: 24px 8px; font-weight: 700;"><span style="color: white; font-weight: 700;">Label</span><input name="label" required></label>
        <label style="flex:1; margin: 24px 8px; font-weight: 700;"><span style="color: white; font-weight: 700;">Status</span>
          <select name="status">
            <option value="free">free</option>
            <option value="occupied">occupied</option>
            <option value="reserved">reserved</option>
            <option value="maintenance">maintenance</option>
          </select>
        </label>
        <label style="flex:1; margin: 46px 0px 12px 0px;"><button class="btn btn-success" type="submit">Add Spot</button></label>
      </form>
      <div class="table-wrap rows-5">
        <table class="table table-dark table-striped align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Lot</th>
              <th>Label</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($spots as $s): ?>
              <tr>
                <td><?= (int)$s['spot_id'] ?></td>
                <td>#<?= (int)$s['lot_id'] ?></td>
                <td><?= h($s['label']) ?></td>
                <td><?= h($s['status']) ?></td>
                <td>
                  <details class="edit">
                    <summary class="btn btn-warning" style="padding: 8px 18px;">Edit</summary>
                    <form method="post" class="stack" style="margin-top:8px">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="entity" value="spot">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="spot_id" value="<?= (int)$s['spot_id'] ?>">
                      <label><span style="color: black;">Label</span><input name="label" value="<?= h($s['label']) ?>"></label>
                      <label><span style="color: black;">Status</span>
                        <select name="status">
                          <?php foreach (['free', 'occupied', 'reserved', 'maintenance'] as $st) echo '<option value="' . $st . '"' . ($s['status'] === $st ? ' selected' : '') . '>' . $st . '</option>'; ?>
                        </select>
                      </label>
                      <button class="btn btn-success" type="submit">Save</button>
                    </form>
                  </details>
                  <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this spot?')">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="entity" value="spot">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="spot_id" value="<?= (int)$s['spot_id'] ?>">
                    <button class="btn btn-danger" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ==== Manage Rate Plans ==== -->
    <div class="card">
      <h3 id="rates" style="color: white; font-weight: 700;">Manage Rate Plans</h3>
      <form method="post" class="row" style="margin-bottom:10px">
        <?php csrf_field(); ?>
        <input type="hidden" name="entity" value="rate">
        <input type="hidden" name="action" value="create">
        <label style="flex:1; margin: 24px 8px; font-weight: 700;"><span style="color: white; font-weight: 700;">Lot</span>
          <select name="lot_id" required>
            <?php foreach ($lots as $l) echo '<option value="' . $l['lot_id'] . '">' . h($l['name']) . '</option>'; ?>
          </select>
        </label>
        <label style="flex:0; margin: 24px 8px; font-weight: 700;"><span style="color: white; font-weight: 700;">Vehicle</span>
          <select name="vehicle_type">
            <option value="car">car</option>
            <option value="motorcycle">motorcycle</option>
            <option value="van">van</option>
          </select>
        </label>
        <label style="flex:0; margin: 24px 8px; font-weight: 700;"><span style="color: white; font-weight: 700;">Hourly</span><input name="hourly_rate" type="number" min="0" step="1" required></label>
        <label style="flex:0; margin: 24px 8px; font-weight: 700;"><span style="color: white; font-weight: 700;">Daily Max</span><input name="daily_max" type="number" min="0" step="1" max="" required></label>
        <label style="flex:1; margin: 46px 0px 12px 0px;"><button class="btn btn-success" type="submit">Add Rate</button></label>
      </form>
      <div class="table-wrap rows-5">
        <table class="table table-dark table-striped align-middle">
          <thead>
            <tr>
              <th>Lot</th>
              <th>Vehicle</th>
              <th>Hourly</th>
              <th>Daily Max</th>
              <th>Active</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rates as $r): ?>
              <tr>
                <td><?= h($r['lot']) ?> (#<?= (int)$r['lot_id'] ?>)</td>
                <td><?= h($r['vehicle_type']) ?></td>
                <td><?= h($r['hourly_rate']) ?></td>
                <td><?= h($r['daily_max']) ?></td>
                <td><?= (int)$r['active'] ? 'Yes' : 'No' ?></td>
                <td>
                  <!-- Quick toggle active -->
                  <form method="post">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="entity" value="rate">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="lot_id" value="<?= (int)$r['lot_id'] ?>">
                    <input type="hidden" name="vehicle_type" value="<?= h($r['vehicle_type']) ?>">
                    <input type="hidden" name="hourly_rate" value="<?= h($r['hourly_rate']) ?>">
                    <input type="hidden" name="daily_max" value="<?= h($r['daily_max']) ?>">

                  </form>
                  <details class="edit" >
                    <?php if ((int)$r['active']): ?>
                      <!-- Deactivate explicitly -->
                      <input type="hidden" name="active" value="0">
                      <button class="btn btn-secondary" style="padding: 8px 18px; margin-top:8px" type="submit" title="Deactivate">Deactivate</button>
                    <?php else: ?>
                      <input type="hidden" name="active" value="1">
                      <button class="btn btn-secondary" style="padding: 8px 18px; margin-top:8px" type="submit" title="Activate">Activate</button>
                    <?php endif; ?>

                    <summary class="btn btn-warning" style="padding: 8px 18px; ">Edit</summary>
                    <form method="post" class="stack" style="margin-top:8px">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="entity" value="rate">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="lot_id" value="<?= (int)$r['lot_id'] ?>">
                      <input type="hidden" name="vehicle_type" value="<?= h($r['vehicle_type']) ?>">
                      <label><span style="color: black;">Hourly</span><input name="hourly_rate" type="number" step="1" min="0" value="<?= h($r['hourly_rate']) ?>"></label>
                      <label><span style="color: black;">Daily Max</span><input name="daily_max" type="number" step="1" min="0" value="<?= h($r['daily_max']) ?>"></label>
                      <button class="btn btn-success" type="submit">Save</button>
                    </form>
                  </details>
                  <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this rate?')">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="entity" value="rate">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="lot_id" value="<?= (int)$r['lot_id'] ?>">
                    <input type="hidden" name="vehicle_type" value="<?= h($r['vehicle_type']) ?>">
                    <button class="btn btn-danger" type="submit">Delete</button>
                  </form>
                  
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ==== Manage Reservations ==== -->
    <div class="card">
      <h3 id="reservations" style="font-weight: 700; color: white;">Manage Reservations</h3>
      <div class="table-wrap rows-5">
        <table class="table table-dark table-striped align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>User</th>
              <th>Spot</th>
              <th>Vehicle</th>
              <th>Time</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reservations as $x): ?>
              <tr>
                <td><?= (int)$x['res_id'] ?></td>
                <td>#<?= (int)$x['user_id'] ?></td>
                <td>#<?= (int)$x['spot_id'] ?></td>
                <td><?= h($x['vehicle_type']) ?></td>
                <td style="white-space:nowrap"><?= h($x['start_time']) ?> → <?= h($x['end_time']) ?></td>
                <td><?= h($x['status']) ?></td>
                <td>
                  <details class="edit">
                    <summary class="btn btn-warning" style="padding: 8px 18px;">Edit</summary>
                    <form method="post" class="row" style="gap:6px; align-items:center; margin-top:8px">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="entity" value="reservation">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="res_id" value="<?= (int)$x['res_id'] ?>">
                      <label><select name="status">
                        <?php foreach (['hold', 'confirmed', 'cancelled', 'completed'] as $st) echo '<option value="' . $st . '"' . ($x['status'] === $st ? ' selected' : '') . '>' . $st . '</option>'; ?>
                      </select></label>
                      <label><button class="btn btn-success" type="submit">Save</button></label>
                    </form>
                  </details>
                  <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this reservation?')">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="entity" value="reservation">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="res_id" value="<?= (int)$x['res_id'] ?>">
                    <button class="btn btn-danger" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ==== Manage Tickets ==== -->
    <div class="card">
      <h3 id="tickets" style="font-weight: 700; color: white;">Manage Tickets</h3>
      <div class="table-wrap rows-5">
        <table class="table table-dark table-striped align-middle">
          <thead>
            <tr>
              <th>Res ID</th>
              <th>Spot</th>
              <th>Checkin</th>
              <th>Checkout</th>
              <th>Amount</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tickets as $t): ?>
              <tr>
                <td><?= (int)$t['res_id'] ?></td>
                <td>#<?= (int)$t['spot_id'] ?></td>
                <td style="white-space:nowrap;">&nbsp;<?= h($t['checkin_time']) ?></td>
                <td style="white-space:nowrap;">&nbsp;<?= h($t['checkout_time']) ?></td>
                <td><?= h($t['amount']) ?></td>
                <td>
                  <details class="edit">
                    <summary class="btn btn-warning" style="padding: 8px 18px;">Edit</summary>
                    <form method="post" class="stack" style="margin-top:8px">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="entity" value="ticket">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="res_id" value="<?= (int)$t['res_id'] ?>">
                      <label><span style="color: black;">Amount</span><input name="amount" type="number" step="1" min="0" value="<?= h($t['amount']) ?>"></label>
                      <button class="btn btn-success" type="submit">Save</button>
                    </form>
                  </details>
                  <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this ticket?')">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="entity" value="ticket">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="res_id" value="<?= (int)$t['res_id'] ?>">
                    <button class="btn btn-danger" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

<?php // (reverted) use standalone admin page without site/admin footer ?>
