<?php
$servername = "localhost";
$username = "root";
$password = "Yeedbpassforpark";
$dbname = "parking_db";

$conn = new mysqli($servername,$username, $password,$dbname);

if ($conn->connect_error) {
    echo "Connection failed: " . $conn->connect_error;
    exit();
}else {  
echo "Connected successfully";
}
$sql = "SELECT rate_id, lot_id, vehicle_type, hourly_rate, daily_max, grace_minutes FROM rate_plan";
$result = $conn->query($sql);   
?>