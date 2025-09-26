<?php
$servername = "localhost";
$username = "root";
$password = "Yeedbpassforpark";
$dbname = "parking_db";

$conn = new mysqli($servername,$username, $password,$dbname);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset("utf8mb4");
date_default_timezone_set('Asia/Bangkok');
?>