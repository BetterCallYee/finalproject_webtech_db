<?php require_once __DIR__.'/../inc/util.php'; require_once __DIR__.'/../inc/auth.php'; if(!current_user()){ header("Location: login.php"); exit; }
include '_header.php'; require __DIR__.'/../inc/db.php';
$lots = $pdo->query("SELECT lot_id, name FROM lot WHERE active=1 ORDER BY lot_id")->fetchAll();
// Load user's saved vehicles (for optional selection)
$__uv = $pdo->prepare("SELECT vehicle_id, plate, type FROM vehicle WHERE user_id=? ORDER BY vehicle_id DESC");
$__uv->execute([current_user()['user_id']]);
$__vehicles = $__uv->fetchAll();
?>
<div class="card">
  <h2>Book a parking spot</h2>
  <form method="post" action="confirm.php">
    <?php csrf_field(); ?>
    <div class="grid cols-2">
      <label><span>Lot</span>
        <select name="lot_id" id="lot" required>
          <?php foreach($lots as $l) echo '<option value="'.$l['lot_id'].'">'.h($l['name']).'</option>'; ?>
        </select>
      </label>
      <label><span>Vehicle Type</span>
        <select name="vehicle_type" id="vehicle">
          <option value="car">รถยนต์</option>
          <option value="motorcycle">มอเตอร์ไซค์</option>
          <option value="van">รถตู้</option>
        </select>
      </label>
      <label><span>My Vehicle (optional)</span>
        <select name="vehicle_id" id="vehicle_id">
          <option value="">-- Select a saved vehicle --</option>
          <?php foreach($__vehicles as $v){ $label = h($v['plate']).' ('.h($v['type']).')'; echo '<option value="'.(int)$v['vehicle_id'].'" data-type="'.h($v['type']).'">'.$label.'</option>'; } ?>
        </select>
      </label>
      <label><span>Entry Time</span><input type="datetime-local" name="start_time" id="start" required></label>
      <label><span>Exit Time</span><input type="datetime-local" name="end_time" id="end" required></label>
      <label><span>Select a parking space.</span>
        <select name="spot_id" id="spot" required></select>
      </label>
    </div>
    <p style="margin:16px 0; font-weight: 700">Approximate Price: <strong id="quote">—</strong></p>
    <button style="margin-top:8px; font-weight: 700; padding: 8px 12px; color:white; text-decoration: none; background-color: #121623; border-radius: 10px;" type="submit">Confirm and create a ticket</button>
  </form>
</div>
<script>
async function loadSpots(){
  const lot=document.getElementById('lot').value;
  const res=await fetch('api/spots.php?lot_id='+lot); const data=await res.json();
  const sel=document.getElementById('spot'); sel.innerHTML='';
  data.spots.forEach(s=>{ const o=document.createElement('option'); o.value=s.spot_id; o.textContent=`#${s.label} (${s.status})`; if(s.status!=='free') o.disabled=true; sel.appendChild(o); });
}
['lot'].forEach(id=>document.getElementById(id).addEventListener('change', loadSpots));
loadSpots();
// Sync saved vehicle -> vehicle type selector
const _vehSel = document.getElementById('vehicle_id');
const _vehTypeSel = document.getElementById('vehicle');
if (_vehSel) {
  _vehSel.addEventListener('change', () => {
    const opt = _vehSel.options[_vehSel.selectedIndex];
    const t = opt ? opt.getAttribute('data-type') : '';
    if (t) _vehTypeSel.value = t;
  });
}
</script>
<?php include '_footer.php'; ?>
