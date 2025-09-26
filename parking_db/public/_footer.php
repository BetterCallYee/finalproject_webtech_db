<?php if (!isset($__root)) { $__base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/'); $__root = (substr($__base, -6) === '/admin') ? rtrim(dirname($__base), '/') : $__base; } ?>
</main>

<footer id="bottom"
  style="margin-top:auto !important; text-align:center; padding:12px 0; background:#0f1219; border-top:1px solid #1f2432; color:#fff;"> © <span id="year"></span> Parking. All rights reserved.
</footer>

<!-- JS (Bootstrap first if app.js depends on it) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Inline code must be in its own script tag -->
<script>
  document.getElementById('year').textContent = new Date().getFullYear();
</script>

<script src="<?= $__root ?>/assets/js/app.js"></script>
<script src="<?= $__root ?>/assets/js/pricing.js"></script>
</body>

</html>
