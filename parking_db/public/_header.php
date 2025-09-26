<?php require_once __DIR__ . '/../inc/auth.php';
// Compute site root for links/assets regardless of nesting (e.g., /public vs /public/admin)
$__base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
$__root = (substr($__base, -6) === '/admin') ? rtrim(dirname($__base), '/') : $__base;
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Parking lot</title>
  <link rel="stylesheet" href="<?= $__root ?>/assets/css/styles.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body style="margin:0; min-height:100vh !important; display:flex !important; flex-direction:column !important;">


  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark" style="position:sticky; top:0; z-index:50; background-color: #0f1219;">
    <div class="container-fluid">
      <!-- Logo / Brand -->
      <a class="navbar-brand fw-bold" href="<?= $__root ?>/index.php">
        🚗 Parking lot
      </a>

      <!-- Hamburger menu for mobile -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Navbar links -->
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <!-- Public links -->
          <li class="nav-item"><a class="nav-link active" href="<?= $__root ?>/index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $__root ?>/lots.php">Reservation map</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $__root ?>/history.php">History</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $__root ?>/contact.php">Contact</a></li>
          <?php if (current_user() && (current_user()['role'] ?? '') === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="<?= $__root ?>/admin/index.php">Admin</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $__root ?>/admin/audit.php">Audit Log</a></li>
          <?php endif; ?>
          <?php if (!current_user()): ?>
            <li class="nav-item"><a href="<?= $__root ?>/login.php" class="nav-link">Login</a></li>
          <?php else: ?>
            <li class="nav-item"><span class="navbar-text">Hello, <?= h(current_user()['name'] ?? '') ?></span></li>
            <li class="nav-item"><a href="<?= $__root ?>/logout.php" class="nav-link">Logout</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>








  </header>
  <main class="container" style="flex:1 0 auto !important;">
