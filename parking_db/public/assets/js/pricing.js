async function quotePrice(){
  const lot=document.getElementById('lot').value;
  const vehicle=document.getElementById('vehicle').value;
  const start=document.getElementById('start').value;
  const end=document.getElementById('end').value;
  if(!lot||!vehicle||!start||!end){ return; }
  const res=await fetch('api/quote.php',{
    method:'POST',headers:{'Content-Type':'application/json'},
    body:JSON.stringify({lot_id:lot, vehicle_type:vehicle, start_time:start, end_time:end})
  });
  const data=await res.json();
  document.getElementById('quote').textContent = data.ok ? `≈ ${data.amount} THB` : (data.error||'Error');
}
['lot','vehicle','start','end'].forEach(id=>{
  const el=document.getElementById(id);
  if(el) el.addEventListener('change', quotePrice);
});
