<?php
include "auth.php";
require_login();
include "connection.php";
$sql = "SELECT * FROM rate_plan";
$run = mysqli_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Carparking</title>
  <link rel="stylesheet" href="css/stye.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
    }

    .btn-block {
      width: 100%;
      margin-bottom: 10px;
    }

    .section-title {
      margin-top: 25px;
      margin-bottom: 15px;
    }
  </style>
</head>

<body>
  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark" style="position:sticky; top:0; z-index:50;">
    <div class="container-fluid">
      <!-- Logo / Brand -->
      <a class="navbar-brand fw-bold" href="#">
        🚗 Car Parking
      </a>

      <!-- Hamburger menu for mobile -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Navbar links -->
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <!-- Public links -->
          <li class="nav-item">
            <a class="nav-link active" href="index.php">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="parking_spots.php">Parking Spots</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="tickets.php">Tickets</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="payment.php">Payment</a>
          </li>

          <!-- Admin section -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
              Admin
            </a>
            <ul class="dropdown-menu dropdown-menu-dark">
              <li><a class="dropdown-item" href="drivers.php">Manage Drivers</a></li>
              <li><a class="dropdown-item" href="reports.php">Reports</a></li>
              <li><a class="dropdown-item" href="settings.php">Settings</a></li>
            </ul>
          </li>

          <!-- Login/Logout -->
          <li class="nav-item">
            <a class="nav-link" href="login.php">Login</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <section class="y">
    <div class="scroll-container">
      <div class="scroll-text" style="font-weight: 800;">🚗 Welcome to the parking lot 🚗</div>
    </div>
  </section>

  <div class="container py-2">
    <div class="row align-items-start">
      <div class="col-12 col-lg-8">
        <div id="carouselExample" class="carousel slide">
          <div class="carousel-inner">

            <div class="carousel-item active text-center">
              <h1 style="font-weight: 800;">Central Plaza</h1>
              <img src="https://cdn.pixabay.com/photo/2015/04/12/13/09/car-718781_1280.jpg"
                class="img-fluid rounded"
                style="width: 780px; height:400px; object-fit:cover;" alt="...">
              <div class="mt-3">
                <a class="b mx-2" href="">Central Plaza Lot A</a>
                <a class="b mx-2" href="">Central Plaza Lot B</a>
              </div>

            </div>

            <div class="carousel-item text-center">
              <h1 style="font-weight: 800;">Airport T1</h1>
              <img src="https://cdn.pixabay.com/photo/2015/06/29/09/22/parking-825371_1280.jpg"
                class="img-fluid rounded"
                style="width: 780px; height:400px; object-fit:cover;" alt="...">
              <div class="mt-3">
                <a class="b mx-2" href="">Airport T1 Lot A</a>
                <a class="b mx-2" href="">Airport T1 Lot B</a>
              </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#carouselExample" data-bs-slide="prev">
              <span class="carousel-control-prev-icon"></span>
              <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#carouselExample" data-bs-slide="next">
              <span class="carousel-control-next-icon"></span>
              <span class="visually-hidden">Next</span>
            </button>
          </div>
        </div>
      </div>
      <div class="col-12 col-lg-4" style="padding-top: 51px ;">
        <h5 style="font-weight: 800;">Special title treatment</h5>
        <p style="font-weight: 500;">Central Plaza Parking is designed to deliver convenience and speed from the very moment you arrive.
          Our smart system instantly shows available spots, making parking effortless and time-saving with secure, fast payments.
          It fits every lifestyle—whether you’re here for shopping, meetings, or leisure—thanks to spacious areas and complete facilities,
          turning every visit into your best parking experience.</p>
        <a href="#" class="b">See More Parking</a>
      </div>
    </div>
  </div>

  <div class="container text-center" style="width:75%;">
    <h1 class="text-center" style="font-weight: 800;"> Rate Price</h1>
    <table class="table table-hover ">
      <thead style="font-weight: 800;">
        <tr>
          <th class="text-center text-white" style="background-color:#212529;">Vehicle Type</th>
          <th class="text-center text-white" style="background-color:#212529;">Hourly Rate</th>
          <th class="text-center text-white" style="background-color:#212529;">Daily Max</th>
        </tr>
      </thead>
      <tbody class="py-3 text-center" style="font-weight: 500;">
        <tr>
          <td>Motorbike</td>
          <td>20</td>
          <td>120</td>
        </tr>
        <tr>
          <td>Car</td>
          <td>30</td>
          <td>200</td>
        </tr>
        <tr>
          <td>Van</td>
          <td>40</td>
          <td>350</td>
        </tr>
      </tbody>
    </table>
  </div>



  <!-- ===== Footer ===== -->
  <footer id="bottom" class="footer" style="color: white;">
    <p>© <span id="year"></span> Parking. All rights reserved.</p>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    document.getElementById('year').textContent = new Date().getFullYear();
    
  </script>
</body>

</html>