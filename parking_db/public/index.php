<?php require_once __DIR__ . '/../inc/util.php';
include '_header.php'; ?>

<section style="margin-top:45px;">
  <h1 style="font-weight: 700;">Welcome to the parking lot</h1>
  <div class="container" style="margin: auto;">
    <div class="row align-items-center">
      <div class="col-12 col-lg-7">
        <!-- เพิ่มเฉพาะ data-* สามตัวนี้ -->
        <div id="carouselExample" class="carousel slide"
          data-bs-ride="carousel" data-bs-interval="2200" data-bs-pause="false">
          <div class="carousel-inner">

            <div class="carousel-item active text-center">
              <h1 style="font-weight: 800;">Central Plaza</h1>
              <img src="https://cdn.pixabay.com/photo/2019/08/01/07/26/architecture-4376923_1280.jpg"
                class="img-fluid rounded"
                style="width: 900px; height:600px; object-fit:cover;" alt="...">
            </div>

            <div class="carousel-item text-center">
              <h1 style="font-weight: 800;">Airport T1</h1>
              <img src="https://cdn.pixabay.com/photo/2015/06/29/09/22/parking-825371_1280.jpg"
                class="img-fluid rounded"
                style="width: 900px; height:600px; object-fit:cover;" alt="...">
            </div>

            <div class="carousel-item text-center">
              <h1 style="font-weight: 800;">Airport T1</h1>
              <img src="https://cdn.pixabay.com/photo/2023/04/13/07/48/multi-storey-car-park-7921955_1280.jpg"
                class="img-fluid rounded"
                style="width: 900px; height:600px; object-fit:cover;" alt="...">
            </div>

            <div class="carousel-item text-center">
              <h1 style="font-weight: 800;">Airport T1</h1>
              <img src="https://cdn.pixabay.com/photo/2023/05/15/19/50/multi-storey-car-park-7995856_1280.jpg"
                class="img-fluid rounded"
                style="width: 900px; height:600px; object-fit:cover;" alt="...">
            </div>

            <div class="carousel-item text-center">
              <h1 style="font-weight: 800;">Airport T1</h1>
              <img src="https://cdn.pixabay.com/photo/2013/11/28/09/57/parking-219767_1280.jpg"
                class="img-fluid rounded"
                style="width: 900px; height:600px; object-fit:cover;" alt="...">
            </div>

            <!-- ปุ่มคงไว้ที่เดิมตามโครงสร้างเดิมของคุณ -->
            <button class="carousel-control-prev" type="button" data-bs-target="#carouselExample" data-bs-slide="prev">
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#carouselExample" data-bs-slide="next">
            </button>

          </div>
        </div>
      </div>
      <div class="col-12 col-lg-4">
        <h5 style="font-weight: 800;">Special title treatment</h5>
        <p style="font-weight: 500; text-indent: 2em;">Central Plaza Parking and Airport terminal1 are designed to deliver convenience and speed from the very moment you arrive.
          Our smart system instantly shows available spots, making parking effortless and time-saving with secure, fast payments.
          It fits every lifestyle—whether you’re here for shopping, meetings, or leisure—thanks to spacious areas and complete facilities,
          turning every visit into your best parking experience.</p>
      </div>
    </div>
  </div>
  <div>
    <h1 style="margin:12px 0px">Easy parking reservation in 3 minutes</h1>
    <p class="muted" style="margin: 4px;">Select your lot, time, vehicle type and see the prices instantly — book when you're ready.</p>
    <div class="grid cols-2" style="margin-top:12px">
      <label><span>Location/Lot</span>
        <select id="lot" class="focus-ring">
          <option value="">Select...</option>
          <?php
          require __DIR__ . '/../inc/db.php';
          $lots = $pdo->query("SELECT lot_id, name FROM lot WHERE active=1 ORDER BY lot_id")->fetchAll();
          foreach ($lots as $l) echo '<option value="' . $l['lot_id'] . '">' . h($l['name']) . '</option>';
          ?>
        </select>
      </label>
      <label><span>Vehicle type</span>
        <select id="vehicle" class="focus-ring">
          <option value="car">Car</option>
          <option value="motorcycle">Motobike</option>
          <option value="van">Van</option>
        </select>
      </label>
      <label><span>Entry Time</span><input id="start" type="datetime-local" class="focus-ring"></label>
      <label><span>Exit Time
        </span><input id="end" type="datetime-local" class="focus-ring"></label>
    </div>
    <div style="margin:14px 0px 24px 0px; font-weight: 700">Approximate Price: <strong id="quote">—</strong></div>
    <a style="font-weight: 700; padding: 8px 12px; color:white; text-decoration: none; background-color: #121623; border-radius: 10px;" href="reserve.php">Booking</a>
  </div>
  <div class="card" style="background:#121623; margin-top: 24px;">
    <h3 style="margin:8px 0px 0px 0px; color:white">Parked Status</h3>
    <div class="legend" aria-label="Legend">
      <span style="margin: 8px 0px;" class="badge ok">Free</span>
      <span style="margin: 8px 0px;" class="badge busy">Occupied</span>
      <span style="margin: 8px 0px;" class="badge res">Book</span>
      <span style="margin: 8px 0px;" class="badge maint">Maintenance</span>
    </div>
    <div style="margin:8px 0px">
      <?php
      $rows = $pdo->query("SELECT l.name lot, SUM(s.status='free') free_cnt, COUNT(*) total
          FROM spot s JOIN lot l ON s.lot_id=l.lot_id GROUP BY l.lot_id")->fetchAll();
      echo '<table class="table"><tr><th>Address/Lot</th><th>Free</th><th>Total</th></tr>';
      foreach ($rows as $r) {
        echo '<tr><td>' . h($r['lot']) . '</td><td>' . (int)$r['free_cnt'] . '</td><td>' . (int)$r['total'] . '</td></tr>';
      }
      echo '</table>';
      ?>
    </div>
  </div>
</section>

<?php include '_footer.php'; ?>