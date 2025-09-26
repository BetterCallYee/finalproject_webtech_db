<?php
include "connection.php";
if(isset($_POST['edit'])){

    $id = $_POST['driver_id'];
    $name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    
    $sql = "UPDATE driver SET full_name = '$name', phone = '$phone', password = '$password' WHERE driver_id = '$id'";
    $run = mysqli_query($conn, $sql);

    if($run){
        echo "Data updated successfully";
        header("Location: list.php");
}else{
        echo "Data not updated";
    }
}
?>