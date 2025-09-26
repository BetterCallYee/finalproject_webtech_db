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
$sql = "SELECT ticket_id, spot_id, vehicle_id, entry_time, exit_time, active_spot_token, active_vehicle_token FROM ticket";
$result = $conn->query($sql);   
?>