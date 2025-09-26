<?php
session_start();
include "connection.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: login.php");
  exit;
}

$driver_id = mysqli_real_escape_string($conn, $_POST['driver_id'] ?? '');
$password  = mysqli_real_escape_string($conn, $_POST['password']  ?? '');

$sql = "SELECT driver_id, password, role, full_name FROM driver WHERE driver_id='$driver_id' LIMIT 1";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) === 1) {
    $row = mysqli_fetch_assoc($result);

    // NOTE: switch to password_verify() after you migrate to hashed passwords
    if ($password === $row['password']) {
        $_SESSION['driver_id'] = $row['driver_id'];
        $_SESSION['role']      = $row['role'] ?? 'user';
        $_SESSION['name']      = $row['full_name'] ?? '';

        header("Location: driver.php");   // <- go to the combined page
        exit;
    } else {
        $_SESSION['error'] = "Invalid password.";
        header("Location: login.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Driver ID not found.";
    header("Location: login.php");
    exit;
}
