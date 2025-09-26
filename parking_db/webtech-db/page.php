<?php
include "auth.php"; require_login(); include "connection.php";

$me = $_SESSION['driver_id'];
$stmt = mysqli_prepare($conn, "SELECT driver_id, full_name, phone FROM driver WHERE driver_id=?");
mysqli_stmt_bind_param($stmt, "s", $me); mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
?>
<!doctype html><html><head>
<meta charset="utf-8"><title>My Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="p-4">
<h3>My Profile</h3>
<ul>
  <li>ID: <?php echo htmlspecialchars($row['driver_id']); ?></li>
  <li>Name: <?php echo htmlspecialchars($row['full_name']); ?></li>
  <li>Phone: <?php echo htmlspecialchars($row['phone']); ?></li>
</ul>
<a class="btn btn-secondary" href="dashboard.php">Back</a>
</body></html>
