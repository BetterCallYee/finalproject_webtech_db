<?php
include "connection.php";
$sql = "SELECT * FROM parking_lot";
$run = mysqli_query($conn, $sql);
?>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>

<body>
  <div class="container text-center" style="width:50%; height:100px;">
    <table class="table table-hover">
      <thead>
        <tr>
          <th class="text-center text-white" style="background-color:#d3d3d3;">LotID</th>
          <th class="text-center text-white" style="background-color:#d3d3d3;">Lotname</th>
          <th class="text-center text-white" style="background-color:#d3d3d3;">Address</th>
        </tr>
      </thead>
      <tbody>
        <?php
        while ($row = mysqli_fetch_assoc($run)) {
        ?>
          <tr class="py-3 text-center ">
            <td><?php echo $row['lot_id']; ?></td>
            <td><?php echo $row['lot_name']; ?></td>
            <td><?php echo $row['address_']; ?></td>

            <td class="text-center">
              <a href="edit.php?parking_lot=<?php echo $row['lot_id']; ?>" class="btn btn-primary">Edit</a>
              <a href="delete.php?parking_lot=<?php echo $row['lot_id']; ?>" class="btn btn-danger">Delete</a>
            </td>
          </tr>
        <?php
        }

        ?>
      </tbody>

    </table>
  </div>
</body>

</html>