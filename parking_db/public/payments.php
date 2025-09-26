<?php require_once __DIR__ . '/../inc/util.php';
include '_header.php';
require __DIR__ . '/../inc/db.php';
$ticket_id = (int)($_GET['ticket_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $ticket_id = (int)($_POST['ticket_id'] ?? 0);
  $amount = (float)($_POST['amount'] ?? 0);
  if (isset($_FILES['slip']) && $_FILES['slip']['error'] === UPLOAD_ERR_OK) {
    $fn = 'slip_' . time() . '_' . basename($_FILES['slip']['name']);
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
      if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Unable to create uploads directory.');
      }
    }
    $dest = $uploadDir . '/' . $fn;
    if (move_uploaded_file($_FILES['slip']['tmp_name'], $dest)) {
      $st = $pdo->prepare("INSERT INTO payment (ticket_id, method, amount, status, reference) VALUES (?, 'transfer', ?, 'pending', ?)");
      $st->execute([$ticket_id, $amount, $fn]);
      echo '<script>toast("The slip has been uploaded. Waiting for verification.");</script>';
    } else {
      echo '<script>toast("Unable to save the uploaded slip.");</script>';
    }
  }
}
?>
<div class="card" style="max-width:560px; text-align: left; margin: auto;">
  <h2>Payment/Upload slip</h2>
  <form method="post" enctype="multipart/form-data">
    <?php csrf_field(); ?>
    <input type="hidden" name="ticket_id" value="<?= h($ticket_id) ?>">
    <label><span>Amount (THB)</span><input name="amount" type="number" step="1" required></label>
    <label><span>Upload slip</span><input name="slip" type="file" accept="image/*,application/pdf" required></label>
    <button style="margin-top:8px; font-weight: 700; padding: 8px 12px; color:white; text-decoration: none; background-color: #121623; border-radius: 10px;" type="submit">Send a slip</button>
  </form>
</div>

<?php include '_footer.php'; ?>