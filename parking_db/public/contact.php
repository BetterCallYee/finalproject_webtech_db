<?php
require_once __DIR__ . '/../inc/util.php';
include '_header.php';

/* คำนวณ base ของโฟลเดอร์ /public อัตโนมัติ
   เช่น /parking-mvp/public -> $base = /parking-mvp/public */
$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
$action = $base . '/api/contact.php';
?>
<div class="container" style="padding: 32px 0;">
  <div class="card" style="max-width:680px; margin:auto; background-color:#151a24; border:1px solid #202635;">
    <h2 style="color: #fff; font-weight: 800; margin: 4px 0px 8px;">Report a Problem</h2>
    <p class="muted" style="margin:0 0 8px;">Please explain the steps that caused the problem.</p>

    <form class="form" action="<?= htmlspecialchars($action, ENT_QUOTES) ?>" method="post" novalidate>
      <?php csrf_field(); ?>
      <!-- ธงสั่งให้ API redirect หลังบันทึกสำเร็จ -->
      <input type="hidden" name="redirect" value="1">
      <!-- เก็บ URL หน้าที่ผู้ใช้พบปัญหา -->
      <input type="hidden" name="page_url" id="page_url">

      <div class="grid">
        <input name="name" type="text" required maxlength="120" placeholder="Your name">
        <input name="email" type="email" required maxlength="160" placeholder="your@example.com">
        <input name="subject" type="text" required maxlength="160" placeholder="What's wrong?">
        <textarea name="message" required rows="6" placeholder="Steps to reproduce, expected vs actual, screenshots link"></textarea>
        <div class="text-center" style="margin-top:4px;">
          <button class="btn btn-success" style="margin: 0px 0px 24px 0px;" type="submit">Submit a report</button>
        </div>
      </div>
    </form>
  </div>
</div>


<script>
  // ใส่ URL หน้าปัจจุบันให้ backend
  document.getElementById('page_url').value = location.href;
</script>
<?php include '_footer.php'; ?>
