<?php 
include "connection.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = $_POST['driver_id'];
    $password = $_POST['password'];

    // hash the password BEFORE saving
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO driver (driver_id, password) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $id, $hash);
    
    if ($stmt->execute()) {
        echo "User registered successfully!";
    } else {
        echo "Error: " . $stmt->error;
    }
}

?>
