<?php
include "connection.php";

if (isset($_POST['register'])) {
  $id = $_POST['driver_id'];
  $name = $_POST['full_name'];
  $phone = $_POST['phone'];
  $password = $_POST['password'];
  if (!empty($id) && !empty($name) && !empty($phone) && !empty($password)) {
    $sql = "INSERT INTO driver(driver_id, full_name, phone, password, role) value ('$id', '$name', '$phone','$password', '$role')";
    $run = mysqli_query($conn, $sql);
  } else {
    echo "Please fill in all the fields";
  }
}

?>

<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Form</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>

<body>
  <form action="form.php" method="post">
    <div class="container text-center" style="width:20%; height:100px;">
      <h1 class="text-success">Form</h1>
      <input type="hidden" name="id" id="<?php echo $id; ?>">

      <input class="form-control mb-3 " type="text" name="driver_id" id="" placeholder="DriverId">
      <input class="form-control mb-3" type="text" name="full_name" id="" placeholder="Name Fullname">
      <input class="form-control mb-3" type="text" name="phone" id="" placeholder="Phone Number">
      <input class="form-control mb-3" type="text" name="password" id="" placeholder="Password">
      <button class="btn btn-success mb-3" name="register">Register</button>
    </div>
  </form>
</body>

</html>