<?php
include "connection.php";
$id = $_GET['driver_id'] ?? null;
$name = $_GET['full_name'] ?? null;
$password = $_GET['password'] ?? null;
$phone = $_GET['phone'] ?? null;

$sql = "SELECT * FROM driver WHERE driver_id = '$id'";
$run = mysqli_query($conn, $sql);

while($row = mysqli_fetch_assoc($run)){
    $id = $row['driver_id'];
    $name = $row['full_name'];
    $phone = $row['phone'];
    $password = $row['password'];

}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>
<body>
  <form action="update.php" method="post">
      <div class="container text-center" style="width:20%; height:100px;">
        <h1 class="text-primary">Edit</h1>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <input class="form-control mb-3 border-secondary" type="text" value="<?php echo $id ;?>" name="driver_id" id="" placeholder="DriverId">
        <input class="form-control mb-3 border-secondary" type="text" value="<?php echo $name ;?>" name="full_name" id="" placeholder="Name Fullname">
        <input class="form-control mb-3 border-secondary" type="text" value="<?php echo $phone ;?>" name="phone" id="" placeholder="Phone Number">
        <input class="form-control mb-3 border-secondary" type="text" value="<?php echo $password ;?>" name="password" id="" placeholder="Password">

        <button class="btn btn-primary mb-3" name="edit">Edit</button>
    </div>
  </form>
</body>
</html>