<?php require_once __DIR__ . '/../inc/auth.php';
// Compute site root similar to _header.php but keep admin path available
$__base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
$__root = (substr($__base, -6) === '/admin') ? rtrim(dirname($__base), '/') : $__base;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Console - Parking lot</title>
  <link rel="stylesheet" href="<?= $__root ?>/assets/css/styles.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="margin:0; min-height:100vh; display:flex; flex-direction:column;">

  <nav class="navbar navbar-expand-lg navbar-dark" style="position:sticky; top:0; z-index:50; background-color: #111827; border-bottom:1px solid #1f2937;">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold" href="<?= $__root ?>/admin/index.php">Admin Console</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="adminNav">
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link" href="#dashboard">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="#users">Users</a></li>
          <li class="nav-item"><a class="nav-link" href="#lots">Lots</a></li>
          <li class="nav-item"><a class="nav-link" href="#spots">Spots</a></li>
          <li class="nav-item"><a class="nav-link" href="#rates">Rates</a></li>
          <li class="nav-item"><a class="nav-link" href="#reservations">Reservations</a></li>
          <li class="nav-item"><a class="nav-link" href="#tickets">Tickets</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $__root ?>/admin/audit.php">Audit Log</a></li>
        </ul>
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link" href="<?= $__root ?>/index.php">Back to Site</a></li>
          <li class="nav-item"><span class="navbar-text">Hello, <?= htmlspecialchars(current_user()['name'] ?? '', ENT_QUOTES) ?></span></li>
          <li class="nav-item"><a class="nav-link" href="<?= $__root ?>/logout.php">Logout</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container-fluid" style="flex:1 0 auto; padding: 18px 16px;">
