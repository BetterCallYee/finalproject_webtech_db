<?php require_once __DIR__ . '/../inc/util.php';
include '_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  require __DIR__ . '/../inc/db.php';
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $pass = $_POST['password'] ?? '';
  if (!$name || !$email || !$pass) $err = 'Fill in all information.';
  else {
    $st = $pdo->prepare("INSERT INTO user(name,email,password_hash) VALUES(?,?,?)");
    try {
      $st->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
      $newId = (int)$pdo->lastInsertId();
      audit($pdo, 'register_success', ['user_id' => $newId, 'email' => $email], $newId);
      $_SESSION['user'] = ['user_id' => $newId, 'name' => $name, 'email' => $email, 'role' => 'user'];
      header("Location: index.php");
      exit;
    } catch (Exception $e) {
      $err = 'This email is already in use.';
      audit($pdo, 'register_failed', ['email' => $email, 'error' => 'duplicate']);
    }
  }
}
?>
<div style="margin: 10% 0px;">
  <div class="card text-center" style="max-width:60%;margin:auto; background-color: #0f1219;">
    <h2 style="color: white; margin: 48px; font-weight: 700;">Register</h2>
    <?php if (!empty($err)) echo '<div class="badge" style="background:#3a1117">' . h($err) . '</div>'; ?>
    <form method="post"><?php csrf_field(); ?>
      <div style="margin: 0px 24px;">
        <input style="margin: 8px 0px;" name="name" required placeholder="Username"></li>
        <input style="margin: 8px 0px;" name="email" type="email" required placeholder="Email"></li>
        <input style="margin: 8px 0px;" name="password" type="password" required minlength="6" placeholder="Password"></li>
      </div>
      <button class="btn btn-success" style="margin:24px 0px 12px 0px; text-align:center; font-weight: 700; padding: 8px 12px; color:white; text-decoration: none; border-radius: 10px;" type="submit">Register</button>
      <p style="color: white; margin: 0px 0px 24px 0px;">Already have an account? <a href="login.php">Login</a></p>
    </form>
  </div>
</div>


<?php include '_footer.php'; ?>