<?php
include 'config.php';
requireRole('manager');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WaterGuard — Manager</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#f0fdf4;--surface:#fff;--border:#d1fae5;--text:#0f172a;--muted:#64748b;--accent:#10b981;--sidebar:#064e3b;}
body{background:var(--bg);font-family:'Inter',sans-serif;color:var(--text);display:flex;min-height:100vh;}
.sidebar{width:240px;background:var(--sidebar);color:#fff;display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;}
.sb-logo{padding:24px 20px 20px;border-bottom:1px solid rgba(255,255,255,0.1);}
.sb-brand{font-family:'Space Grotesk',sans-serif;font-size:1.1rem;font-weight:700;display:flex;align-items:center;gap:10px;}
.sb-brand img{width:30px;}
.sb-brand em{color:#6ee7b7;font-style:normal;}
.sb-role{font-size:.71rem;color:#6ee7b7;margin-top:4px;opacity:.8;}
.sb-nav{flex:1;padding:16px 12px;display:flex;flex-direction:column;gap:4px;}
.sb-nav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;color:rgba(255,255,255,0.7);text-decoration:none;font-size:.84rem;font-weight:500;transition:all .2s;}
.sb-nav a:hover,.sb-nav a.active{background:rgba(255,255,255,0.1);color:#fff;}
.sb-nav a.active{background:rgba(16,185,129,0.25);color:#6ee7b7;border-left:3px solid #10b981;}
.sb-sep{height:1px;background:rgba(255,255,255,0.08);margin:8px 0;}
.sb-footer{padding:16px 20px;border-top:1px solid rgba(255,255,255,0.08);}
.sb-user{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.sb-avatar{width:36px;height:36px;background:linear-gradient(135deg,#10b981,#059669);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:700;}
.sb-uname{font-size:.82rem;font-weight:600;color:#fff;}
.sb-urole{font-size:.7rem;color:#6ee7b7;}
.sb-logout{display:block;text-align:center;padding:8px;background:rgba(239,68,68,0.15);color:#fca5a5;border-radius:7px;font-size:.78rem;text-decoration:none;font-weight:600;}
.sb-logout:hover{background:rgba(239,68,68,0.25);}
.main{margin-left:240px;flex:1;}
.topbar{background:#fff;border-bottom:1px solid #d1fae5;padding:16px 28px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:50;}
.topbar-title{font-family:'Space Grotesk',sans-serif;font-size:1.1rem;font-weight:700;}
.live-badge{font-size:.74rem;color:var(--muted);display:flex;align-items:center;gap:6px;}
.dot{width:8px;height:8px;border-radius:50%;background:#22c55e;animation:blink 2s infinite;}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}
.content{padding:28px;display:flex;flex-direction:column;gap:20px;}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;}
.stat-card{background:#fff;border:1px solid var(--border);border-radius:13px;padding:18px 20px;position:relative;overflow:hidden;}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,#10b981,#059669);}
.stat-icon{font-size:1.5rem;margin-bottom:8px;}
.stat-val{font-family:'Space Grotesk',sans-serif;font-size:1.9rem;font-weight:700;}
.stat-label{font-size:.76rem;color:var(--muted);margin-top:4px;}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
.card{background:#fff;border:1px solid var(--border);border-radius:13px;overflow:hidden;}
.ch{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;}
.ct{font-family:'Space Grotesk',sans-serif;font-size:.92rem;font-weight:700;}
.cb{padding:20px;}
.status-box{border-radius:11px;padding:20px;text-align:center;}
.status-safe{background:#f0fdf4;border:2px solid #86efac;}
.status-leak{background:#fef2f2;border:2px solid #fca5a5;animation:pulse .9s infinite;}
@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.01)}}
.st-icon{font-size:2.4rem;}
.st-text{font-family:'Space Grotesk',sans-serif;font-size:1.15rem;font-weight:700;margin-top:8px;}
.st-upd{font-size:.74rem;color:var(--muted);margin-top:5px;}
.hgrid{display:grid;grid-template-columns:1fr 1fr;gap:9px;}
.hi{background:#f8fafc;border-radius:9px;padding:11px 14px;display:flex;justify-content:space-between;align-items:center;}
.hl{font-size:.78rem;color:var(--muted);}
.hv{font-size:.86rem;font-weight:700;}
.ok{color:#16a34a;}.warn{color:#ca8a04;}.bad{color:#dc2626;}
.ctrl-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.btn{padding:11px 14px;border:none;border-radius:9px;cursor:pointer;font-weight:700;font-size:.83rem;font-family:'Inter',sans-serif;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:7px;}
.btn:hover{transform:translateY(-1px);}
.btn-danger{background:#fef2f2;color:#dc2626;border:1.5px solid #fecaca;}
.btn-danger:hover{background:#dc2626;color:#fff;}
.btn-success{background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0;}
.btn-success:hover{background:#16a34a;color:#fff;}
.btn-valve{background:linear-gradient(135deg,#10b981,#059669);color:#fff;border:none;width:100%;margin-top:4px;}
.level-lbl{display:flex;justify-content:space-between;font-size:.84rem;font-weight:600;margin-bottom:7px;}
.bar-bg{background:#e2e8f0;border-radius:9px;height:15px;overflow:hidden;}
.bar-fill{height:100%;border-radius:9px;transition:width .5s,background .5s;}
table{width:100%;border-collapse:collapse;}
th{background:#f8fafc;padding:10px 13px;text-align:left;font-size:.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid var(--border);}
td{padding:11px 13px;font-size:.83rem;border-bottom:1px solid #f0fdf4;}
.badge{padding:3px 9px;border-radius:20px;font-size:.7rem;font-weight:700;}
.b-safe{background:#dcfce7;color:#15803d;} .b-leak{background:#fee2e2;color:#dc2626;}
.b-esp{background:#dbeafe;color:#1d4ed8;} .b-web{background:#ede9fe;color:#5b21b6;}
.toast{position:fixed;bottom:24px;right:24px;background:#1e293b;color:#fff;padding:12px 18px;border-radius:10px;font-size:.83rem;opacity:0;transform:translateY(8px);transition:all .3s;pointer-events:none;z-index:999;}
.toast.show{opacity:1;transform:translateY(0);}
</style>
</head>
<body>
<div class="sidebar">
  <div class="sb-logo">
    <div class="sb-brand"><img src="WaterleakLG.png" alt="">Water<em>Guard</em></div>
    <div class="sb-role">Manager Panel</div>
  </div>
  <nav class="sb-nav">
    <a href="manager.php" class="active"><span>📊</span> Dashboard</a>
    <div class="sb-sep"></div>
    <a href="history.php"><span>📜</span> Leak History</a>
  </nav>
  <div class="sb-footer">
    <div class="sb-user">
      <div class="sb-avatar"><?=strtoupper(substr($_SESSION['user'],0,1))?></div>
      <div><div class="sb-uname"><?=htmlspecialchars($_SESSION['user'])?></div><div class="sb-urole">Manager</div></div>
    </div>
    <a href="logout.php" class="sb-logout">Sign Out</a>
  </div>
</div>

<div class="main">
  <div class="topbar">
    <div class="topbar-title">Manager Dashboard</div>
    <div class="live-badge"><div class="dot"></div> Live · Auto-refresh 4s</div>
  </div>
  <div class="content">
    <div class="stats-row">
      <div class="stat-card"><div class="stat-icon">💧</div><div class="stat-val" id="sLevel">–</div><div class="stat-label">Water Level %</div></div>
      <div class="stat-card"><div class="stat-icon">🔋</div><div class="stat-val" id="sBattery">–</div><div class="stat-label">Battery %</div></div>
      <div class="stat-card"><div class="stat-icon">📡</div><div class="stat-val" id="sSignal">–</div><div class="stat-label">Signal</div></div>
      <div class="stat-card"><div class="stat-icon">🔧</div><div class="stat-val" id="sValve">–</div><div class="stat-label">Valve State</div></div>
    </div>
    <div class="grid-2">
      <div class="card">
        <div class="ch"><span class="ct">🚨 Live Status</span></div>
        <div class="cb">
          <div id="statusBox" class="status-box status-safe">
            <div class="st-icon" id="statusIcon">✅</div>
            <div class="st-text" id="statusText">System Normal</div>
            <div class="st-upd" id="lastUpd">–</div>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="ch"><span class="ct">📡 System Health</span></div>
        <div class="cb">
          <div class="hgrid">
            <div class="hi"><span class="hl">Water Level</span><span class="hv" id="hLevel">–</span></div>
            <div class="hi"><span class="hl">Status</span><span class="hv" id="hStatus">–</span></div>
            <div class="hi"><span class="hl">Battery</span><span class="hv" id="hBattery">–</span></div>
            <div class="hi"><span class="hl">Signal</span><span class="hv" id="hSignal">–</span></div>
          </div>
        </div>
      </div>
    </div>
    <div class="grid-2">
      <div class="card">
        <div class="ch"><span class="ct">💧 Water Level</span></div>
        <div class="cb">
          <div class="level-lbl"><span>Current Level</span><span id="levelPct">–</span></div>
          <div class="bar-bg"><div id="barFill" class="bar-fill" style="width:0%;background:#22c55e;"></div></div>
          <p style="font-size:.72rem;color:var(--muted);margin-top:6px;">⚠ Alert triggers below 20%</p>
          <canvas id="waterChart" height="150" style="margin-top:14px;"></canvas>
        </div>
      </div>
      <div class="card">
        <div class="ch"><span class="ct">🎛️ Controls</span></div>
        <div class="cb">
          <div class="ctrl-grid">
            <button class="btn btn-danger" onclick="simulate('LEAK')">🚨 Simulate Leak</button>
            <button class="btn btn-success" onclick="simulate('SAFE')">✅ Restore Safe</button>
          </div>
          <button id="valveBtn" class="btn btn-valve" onclick="toggleValve()">🔒 Toggle Valve</button>
          <p style="font-size:.73rem;color:var(--muted);margin-top:12px;">⚠️ Simulations are written to the database and trigger real alerts.</p>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="ch"><span class="ct">📋 Recent Logs</span><span style="font-size:.75rem;color:var(--muted);">Last 50 entries</span></div>
      <table>
        <thead><tr><th>#</th><th>Status</th><th>Source</th><th>Time</th></tr></thead>
        <tbody id="logBody"><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>
<script>
let chart, chartLabels=[], chartData=[], valveCurrent='OPEN';
function lc(v){return v<20?'#ef4444':v<50?'#f59e0b':'#10b981';}
function toast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2500);}
function post(data){return fetch('api.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)}).then(r=>r.json());}

(function(){const ctx=document.getElementById('waterChart').getContext('2d');chart=new Chart(ctx,{type:'line',data:{labels:chartLabels,datasets:[{data:chartData,borderColor:'#10b981',backgroundColor:'rgba(16,185,129,.1)',fill:true,tension:.35,pointRadius:3}]},options:{responsive:true,scales:{y:{beginAtZero:true,max:100}},plugins:{legend:{display:false}}}});})();

function fetchStatus(){
  post({action:'get_status'}).then(d=>{
    if(!d.success)return;
    const s=d.data,lvl=parseInt(s.water_level),leak=lvl<20||s.status==='LEAK';
    document.getElementById('statusBox').className='status-box '+(leak?'status-leak':'status-safe');
    document.getElementById('statusIcon').textContent=leak?'🚨':'✅';
    document.getElementById('statusText').textContent=leak?'LEAK DETECTED':'System Normal';
    document.getElementById('lastUpd').textContent='Updated: '+new Date(s.last_updated).toLocaleString();
    document.getElementById('levelPct').textContent=lvl+'%';
    document.getElementById('barFill').style.width=lvl+'%'; document.getElementById('barFill').style.background=lc(lvl);
    document.getElementById('sLevel').textContent=lvl+'%';
    const bat=parseInt(s.battery);
    document.getElementById('sBattery').textContent=bat+'%';
    document.getElementById('sSignal').textContent=s.signal_strength;
    document.getElementById('sValve').textContent=s.valve_state;
    document.getElementById('hLevel').textContent=lvl+'%'; document.getElementById('hLevel').className='hv '+(lvl<20?'bad':lvl<50?'warn':'ok');
    document.getElementById('hStatus').textContent=s.status; document.getElementById('hStatus').className='hv '+(leak?'bad':'ok');
    document.getElementById('hBattery').textContent=bat+'%'; document.getElementById('hBattery').className='hv '+(bat>50?'ok':bat>20?'warn':'bad');
    document.getElementById('hSignal').textContent=s.signal_strength; document.getElementById('hSignal').className='hv '+(s.signal_strength==='GOOD'?'ok':'bad');
    valveCurrent=s.valve_state;
    document.getElementById('valveBtn').textContent=s.valve_state==='OPEN'?'🔒 Close Valve (Currently: OPEN)':'🔓 Open Valve (Currently: CLOSED)';
    const now=new Date().toLocaleTimeString();
    if(chartLabels.length>20){chartLabels.shift();chartData.shift();}
    chartLabels.push(now);chartData.push(lvl);chart.update();
  });
}
function fetchLogs(){
  post({action:'get_logs'}).then(d=>{
    if(!d.success)return;
    document.getElementById('logBody').innerHTML=d.logs.length
      ?d.logs.map(l=>`<tr><td>${l.id}</td><td><span class="badge b-${l.status.toLowerCase()}">${l.status}</span></td><td><span class="badge b-${l.source==='ESP32'?'esp':'web'}">${l.source}</span></td><td>${new Date(l.created_at).toLocaleString()}</td></tr>`).join('')
      :'<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">No logs yet.</td></tr>';
  });
}
function simulate(type){post({action:'simulate_leak',status:type}).then(d=>{if(d.success){toast(type==='LEAK'?'🚨 Leak simulated!':'✅ Safe restored!');fetchStatus();fetchLogs();}else toast('❌ '+(d.error||'Error'));});}
function toggleValve(){post({action:'toggle_valve',current:valveCurrent}).then(d=>{if(d.success){toast('Valve is now '+d.new);fetchStatus();}else toast('❌ '+(d.error||'Error'));});}
fetchStatus();fetchLogs();
setInterval(()=>{fetchStatus();fetchLogs();},4000);
</script>
</body>
</html>