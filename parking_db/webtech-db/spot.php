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
$sql = "SELECT spot_id, lot_id, spot_number, spot_type FROM spot";
$result = $conn->query($sql);   
?>