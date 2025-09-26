<?php
include "connection.php";
$id = $_GET['driver_id'] ?? null;
$sql = "DELETE FROM driver WHERE driver_id = '$id'";
$run = mysqli_query($conn, $sql);
if($run){
    echo "Data deleted successfully";
    header("Location: list.php");
}else{
    echo "Data not deleted";
    echo(header("Location: list.php"));
}
?>