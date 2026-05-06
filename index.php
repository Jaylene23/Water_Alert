<?php
include 'config.php';
requireRole('user');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WaterGuard — Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#f0f9ff;--surface:#fff;--border:#e0f2fe;--text:#0f172a;--muted:#64748b;--accent:#3b82f6;--sidebar:#1e3a5f;}
body{background:var(--bg);font-family:'Inter',sans-serif;color:var(--text);display:flex;min-height:100vh;}
.sidebar{width:240px;background:var(--sidebar);color:#fff;display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;}
.sb-logo{padding:24px 20px 20px;border-bottom:1px solid rgba(255,255,255,0.1);}
.sb-brand{font-family:'Space Grotesk',sans-serif;font-size:1.1rem;font-weight:700;display:flex;align-items:center;gap:10px;}
.sb-brand img{width:30px;}
.sb-brand em{color:#7dd3fc;font-style:normal;}
.sb-role{font-size:.71rem;color:#7dd3fc;margin-top:4px;opacity:.85;}
.sb-nav{flex:1;padding:16px 12px;display:flex;flex-direction:column;gap:4px;}
.sb-nav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;color:rgba(255,255,255,0.7);text-decoration:none;font-size:.84rem;font-weight:500;transition:all .2s;}
.sb-nav a:hover,.sb-nav a.active{background:rgba(255,255,255,0.1);color:#fff;}
.sb-nav a.active{background:rgba(59,130,246,0.25);color:#93c5fd;border-left:3px solid #3b82f6;}
.sb-sep{height:1px;background:rgba(255,255,255,0.08);margin:8px 0;}
.sb-footer{padding:16px 20px;border-top:1px solid rgba(255,255,255,0.08);}
.sb-user{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.sb-avatar{width:36px;height:36px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:700;}
.sb-uname{font-size:.82rem;font-weight:600;color:#fff;}
.sb-urole{font-size:.7rem;color:#7dd3fc;}
.sb-logout{display:block;text-align:center;padding:8px;background:rgba(239,68,68,0.15);color:#fca5a5;border-radius:7px;font-size:.78rem;text-decoration:none;font-weight:600;}
.sb-logout:hover{background:rgba(239,68,68,0.25);}
.main{margin-left:240px;flex:1;}
.topbar{background:#fff;border-bottom:1px solid var(--border);padding:16px 28px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:50;}
.topbar-title{font-family:'Space Grotesk',sans-serif;font-size:1.1rem;font-weight:700;}
.live-badge{font-size:.74rem;color:var(--muted);display:flex;align-items:center;gap:6px;}
.dot{width:8px;height:8px;border-radius:50%;background:#22c55e;animation:blink 2s infinite;}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}
.content{padding:28px;display:flex;flex-direction:column;gap:20px;}
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.stat-card{background:#fff;border:1px solid var(--border);border-radius:13px;padding:18px 20px;position:relative;overflow:hidden;}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,#3b82f6,#1d4ed8);}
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
.st-icon{font-size:2.6rem;}
.st-text{font-family:'Space Grotesk',sans-serif;font-size:1.15rem;font-weight:700;margin-top:8px;}
.st-upd{font-size:.74rem;color:var(--muted);margin-top:5px;}
.notice{background:#eff6ff;border:1.5px solid #bfdbfe;border-radius:10px;padding:13px 16px;font-size:.83rem;color:#1d4ed8;margin-top:14px;display:flex;gap:8px;align-items:flex-start;line-height:1.5;}
.level-lbl{display:flex;justify-content:space-between;font-size:.84rem;font-weight:600;margin-bottom:7px;}
.bar-bg{background:#e2e8f0;border-radius:9px;height:15px;overflow:hidden;}
.bar-fill{height:100%;border-radius:9px;transition:width .5s,background .5s;}
table{width:100%;border-collapse:collapse;}
th{background:#f8fafc;padding:10px 13px;text-align:left;font-size:.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid var(--border);}
td{padding:11px 13px;font-size:.83rem;border-bottom:1px solid #f0f9ff;}
.badge{padding:3px 9px;border-radius:20px;font-size:.7rem;font-weight:700;}
.b-safe{background:#dcfce7;color:#15803d;} .b-leak{background:#fee2e2;color:#dc2626;}
</style>
</head>
<body>
<div class="sidebar">
  <div class="sb-logo">
    <div class="sb-brand"><img src="WaterleakLG.png" alt="">Water<em>Guard</em></div>
    <div class="sb-role">User Dashboard</div>
  </div>
  <nav class="sb-nav">
    <a href="index.php" class="active"><span>📊</span> Dashboard</a>
    <div class="sb-sep"></div>
    <a href="history.php"><span>📜</span> History</a>
  </nav>
  <div class="sb-footer">
    <div class="sb-user">
      <div class="sb-avatar"><?=strtoupper(substr($_SESSION['user'],0,1))?></div>
      <div><div class="sb-uname"><?=htmlspecialchars($_SESSION['user'])?></div><div class="sb-urole">User · Read Only</div></div>
    </div>
    <a href="logout.php" class="sb-logout">Sign Out</a>
  </div>
</div>

<div class="main">
  <div class="topbar">
    <div class="topbar-title">My Dashboard</div>
    <div class="live-badge"><div class="dot"></div> Live · Refresh 5s</div>
  </div>
  <div class="content">
    <div class="stats-row">
      <div class="stat-card"><div class="stat-icon">💧</div><div class="stat-val" id="sLevel">–</div><div class="stat-label">Water Level</div></div>
      <div class="stat-card"><div class="stat-icon">🟢</div><div class="stat-val" id="sStatus">–</div><div class="stat-label">System Status</div></div>
      <div class="stat-card"><div class="stat-icon">📡</div><div class="stat-val" id="sSignal">–</div><div class="stat-label">Signal</div></div>
    </div>
    <div class="grid-2">
      <div class="card">
        <div class="ch"><span class="ct">🚨 Live Status</span></div>
        <div class="cb">
          <div id="statusBox" class="status-box status-safe">
            <div class="st-icon" id="statusIcon">✅</div>
            <div class="st-text" id="statusText">System Normal</div>
            <div class="st-upd" id="lastUpd">Loading…</div>
          </div>
          <div class="notice">ℹ️ <span>You have <strong>read-only</strong> access. Contact a Manager or Admin for system controls.</span></div>
        </div>
      </div>
      <div class="card">
        <div class="ch"><span class="ct">💧 Water Level Gauge</span></div>
        <div class="cb">
          <div class="level-lbl"><span>Current Level</span><span id="levelPct">–</span></div>
          <div class="bar-bg"><div id="barFill" class="bar-fill" style="width:0%;background:#22c55e;"></div></div>
          <p style="font-size:.72rem;color:var(--muted);margin-top:6px;">⚠ Alert triggers below 20%</p>
          <canvas id="waterChart" height="160" style="margin-top:16px;"></canvas>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="ch"><span class="ct">📋 Recent Activity</span><span style="font-size:.75rem;color:var(--muted);">Last 10 entries</span></div>
      <table>
        <thead><tr><th>#</th><th>Status</th><th>Source</th><th>Time</th></tr></thead>
        <tbody id="logBody"><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>
</div>

<script>
let chart, chartLabels=[], chartData=[];
function lc(v){return v<20?'#ef4444':v<50?'#f59e0b':'#22c55e';}
function post(data){return fetch('api.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)}).then(r=>r.json());}
(function(){const ctx=document.getElementById('waterChart').getContext('2d');chart=new Chart(ctx,{type:'line',data:{labels:chartLabels,datasets:[{data:chartData,borderColor:'#3b82f6',backgroundColor:'rgba(59,130,246,.1)',fill:true,tension:.35,pointRadius:3}]},options:{responsive:true,scales:{y:{beginAtZero:true,max:100}},plugins:{legend:{display:false}}}});})();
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
    document.getElementById('sStatus').textContent=s.status; document.getElementById('sStatus').style.color=leak?'#dc2626':'#16a34a';
    document.getElementById('sSignal').textContent=s.signal_strength;
    const now=new Date().toLocaleTimeString();
    if(chartLabels.length>20){chartLabels.shift();chartData.shift();}
    chartLabels.push(now);chartData.push(lvl);chart.update();
  });
}
function fetchLogs(){
  post({action:'get_logs'}).then(d=>{
    if(!d.success)return;
    document.getElementById('logBody').innerHTML=d.logs.length
      ?d.logs.map(l=>`<tr><td>${l.id}</td><td><span class="badge b-${l.status.toLowerCase()}">${l.status}</span></td><td>${l.source}</td><td>${new Date(l.created_at).toLocaleString()}</td></tr>`).join('')
      :'<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">No logs yet.</td></tr>';
  });
}
fetchStatus();fetchLogs();
setInterval(()=>{fetchStatus();fetchLogs();},5000);
</script>
</body>
</html>