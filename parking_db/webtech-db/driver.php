<?php
// driver.php — single page: user = read-only, admin = CRUD
include "auth.php";        // มี require_login(), is_admin()
require_login();
include "connection.php";  // สร้าง $conn (mysqli)

// ---------- HANDLE POST (admin only) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
  $act = $_POST['act'] ?? '';

  if ($act === 'create') {
    $stmt = mysqli_prepare($conn, "INSERT INTO driver (driver_id, full_name, phone, role, password) VALUES (?,?,?,?,?)");
    $hash = password_hash(($_POST['password'] ?? ''), PASSWORD_BCRYPT);
    mysqli_stmt_bind_param(
      $stmt,
      "sssss",
      $_POST['driver_id'],
      $_POST['full_name'],
      $_POST['phone'],
      $_POST['role'],
      $hash
    );
    mysqli_stmt_execute($stmt);
  }

  if ($act === 'update') {
    if (!empty($_POST['password'])) {
      $stmt = mysqli_prepare($conn, "UPDATE driver SET full_name=?, phone=?, role=?, password=? WHERE driver_id=?");
      $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
      mysqli_stmt_bind_param(
        $stmt,
        "sssss",
        $_POST['full_name'],
        $_POST['phone'],
        $_POST['role'],
        $hash,
        $_POST['driver_id']
      );
    } else {
      $stmt = mysqli_prepare($conn, "UPDATE driver SET full_name=?, phone=?, role=? WHERE driver_id=?");
      mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $_POST['full_name'],
        $_POST['phone'],
        $_POST['role'],
        $_POST['driver_id']
      );
    }
    mysqli_stmt_execute($stmt);
  }

  if ($act === 'delete') {
    $stmt = mysqli_prepare($conn, "DELETE FROM driver WHERE driver_id=?");
    mysqli_stmt_bind_param($stmt, "s", $_POST['driver_id']);
    mysqli_stmt_execute($stmt);
  }

  header("Location: driver.php");
  exit;
}

// ---------- FETCH DATA FOR VIEW ----------
if (is_admin()) {
  $res = mysqli_query($conn, "SELECT driver_id, full_name, phone, role FROM driver ORDER BY driver_id");
} else {
  $me  = $_SESSION['driver_id'];
  $stmt = mysqli_prepare($conn, "SELECT driver_id, full_name, phone, role FROM driver WHERE driver_id=?");
  mysqli_stmt_bind_param($stmt, "s", $me);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>Drivers</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f7f7f7
    }

    .wrap {
      max-width: 900px;
      margin: 32px auto
    }

    .table td,
    .table th {
      vertical-align: middle
    }
  </style>
</head>

<body>
  <div class="wrap">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="m-0">Drivers</h4>
      <div>
        <span class="me-3">You: <b><?php echo htmlspecialchars($_SESSION['driver_id']); ?></b> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
        <a class="btn btn-outline-secondary btn-sm" href="index.php">Home</a>
        <a class="btn btn-danger btn-sm" href="logout.php">Logout</a>
      </div>
    </div>

    <?php if (is_admin()): ?>
      <!-- ADMIN ONLY: CREATE (บนสุด) -->
      <div class="card mb-3">
        <div class="card-body">
          <form method="post" class="row gy-2 gx-2">
            <input type="hidden" name="act" value="create">
            <div class="col-6 col-md-2"><input class="form-control" name="driver_id" placeholder="ID" required></div>
            <div class="col-6 col-md-3"><input class="form-control" name="full_name" placeholder="Full name" required></div>
            <div class="col-6 col-md-2"><input class="form-control" name="phone" placeholder="Phone"></div>
            <div class="col-6 col-md-2">
              <select class="form-select" name="role">
                <option value="user">user</option>
                <option value="admin">admin</option>
              </select>
            </div>
            <div class="col-6 col-md-2"><input type="password" class="form-control" name="password" placeholder="Password" required></div>
            <div class="col-6 col-md-1"><button class="btn btn-success w-100">Add</button></div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <!-- TABLE: admin เห็นทั้งหมด / user เห็นเฉพาะตัวเอง -->
    <div class="card">
      <div class="card-body p-0">
        <table class="table table-striped table-hover m-0">
          <thead class="table-light">
            <tr>
              <th style="width:12%">ID</th>
              <th style="width:30%">Full name</th>
              <th style="width:20%">Phone</th>
              <th style="width:12%">Role</th>
              <?php if (is_admin()): ?><th class="text-end" style="width:26%">Actions</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php while ($r = mysqli_fetch_assoc($res)): ?>
              <tr>
                <td><?php echo htmlspecialchars($r['driver_id']); ?></td>
                <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                <td><?php echo htmlspecialchars($r['phone']); ?></td>
                <td><?php echo htmlspecialchars($r['role']); ?></td>

                <?php if (is_admin()): ?>
                  <td class="text-end">
                    <!-- inline edit (modal-less แบบง่าย) -->
                    <!-- ปุ่ม -->
                    <form class="d-inline" onsubmit="showModal(); return false;">
                      <button type="submit" class="btn btn-primary btn-sm">Edit</button>
                    </form>

                    <!-- Popup Modal -->
                    <div id="myModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); ">
                      <div style="background:#fff; margin:10% auto; padding:20px; width:400px; border-radius:12px;">
                        <h1 class="text-center text-primary">Edit</h1>
                        <form class="container p-3" method="post">
                          <input class="form-control" type="hidden" name="act" value="update">
                          <div>
                            <input class="form-control" type="text" name="full_name" placeholder="Name"><br><br>
                          </div>

                          <input class="form-control" type="text" name="phone" placeholder="Phone"><br><br>
                          <select class="form-control" name="role">
                            <option class="form-control" value="user">user</option>
                            <option class="form-control" value="admin">admin</option>
                          </select><br><br>
                          <input class="form-control" type="password" name="password" placeholder="New pass"><br><br>

                        </form>
                        <div class="d-flex justify-content-center gap-2">
                          <button class="btn btn-primary" type="submit">Save</button>
                          <button class="btn btn-danger" onclick="closeModal()">Close</button>
                        </div>

                      </div>
                    </div>

                    <script>
                      function showModal() {
                        document.getElementById("myModal").style.display = "block";
                      }

                      function closeModal() {
                        document.getElementById("myModal").style.display = "none";
                      }
                    </script>


                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this driver?');">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="driver_id" value="<?php echo htmlspecialchars($r['driver_id']); ?>">
                      <button class="btn btn-danger btn-sm">Delete</button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if (!is_admin()): ?>
      <!-- USER NOTE -->
      <div class="alert alert-info mt-3 mb-0">
        คุณกำลังอยู่ในโหมด <b>ผู้ใช้ (อ่านอย่างเดียว)</b> — หากต้องการแก้ไขข้อมูล โปรดติดต่อผู้ดูแลระบบ
      </div>
    <?php endif; ?>
  </div>
</body>

</html>