<?php include '_header.php'; ?>
<div style="margin:10% 0px">
<div class="card" style="max-width:45%;margin:auto; background-color: #0f1219;">
    <h2 style="color: white; font-weight: 700; margin-top: 8px;">✅ Report has been submitted.</h2>
    <p style="color: white; margin-left:6px;">Case number: <strong>#<?= htmlspecialchars($_GET['id'] ?? '-', ENT_QUOTES) ?></strong></p>
    <p class="muted" style=" margin-left:6px;">Thank you for reporting the issue. Our team will review it as soon as possible.</p>
    <div class="text-center">
        <a class="btn btn-primary" style="margin: 8px 0px; text-decoration: none;" href="index.php">Home page</a>
    </div>
</div>
<?php include '_footer.php'; ?>