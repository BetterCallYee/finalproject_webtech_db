<?php require_once __DIR__ . '/../inc/util.php';
include '_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  require __DIR__ . '/../inc/db.php';
  $email = trim($_POST['email'] ?? '');
  $pass = $_POST['password'] ?? '';
  $st = $pdo->prepare("SELECT * FROM user WHERE email=?");
  $st->execute([$email]);
  $u = $st->fetch();
  if ($u && password_verify($pass, $u['password_hash'])) {
    audit($pdo, 'login_success', ['email' => $email, 'user_id' => $u['user_id'] ?? null], $u['user_id'] ?? null);
    $_SESSION['user'] = $u;
    if (($u['role'] ?? '') === 'admin') {
      header('Location: admin/index.php');
    } else {
      header('Location: index.php');
    }
    exit;
  }
  audit($pdo, 'login_failed', ['email' => $email]);
  $err = 'Invalid email or password';
}
?><div style="margin: 13% 0px;">
  <div class="card text-center" style="max-width:60%;margin:auto; background-color: #0f1219;">
    <h2 style="color: white; margin: 48px; font-weight: 700;">Login</h2>
    <?php if (!empty($err)): ?>
      <div role="alert" aria-live="polite" style="display:flex; align-items:flex-start; gap:8px; margin:0 24px 16px 24px; padding:12px 14px; background:rgba(239,68,68,.14); border:1px solid rgba(239,68,68,.45); color:#fecaca; border-radius:10px;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" style="flex:0 0 auto; margin-top:2px;">
          <path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z" stroke="#ef4444" stroke-width="1.5"/>
          <path d="M12 7v6" stroke="#ef4444" stroke-width="1.5" stroke-linecap="round"/>
          <circle cx="12" cy="17" r="1.2" fill="#ef4444"/>
        </svg>
        <div style="font-weight:600; line-height:1.4;"><?php echo h($err); ?></div>
      </div>
    <?php endif; ?>
    <form method="post">
      <?php csrf_field(); ?>
      <div style="margin: 0px 24px;">
        <input style="margin: 8px 0px;" name="email" type="email" required placeholder="Email">
        <input style="margin: 8px 0px;" name="password" type="password" required placeholder="Password">
      </div>
      <button class="btn btn-primary" style="margin:24px 0px 12px 0px; text-align:center; font-weight: 700; padding: 8px 12px; color:white; text-decoration: none; border-radius: 10px;" type="submit">Login</button>
      <p style="color: white;  margin: 0px 0px 24px 0px;">Don't have an account? <a href="register.php">Register</a></p>
    </form>
  </div>
</div>

<?php include '_footer.php'; ?>
