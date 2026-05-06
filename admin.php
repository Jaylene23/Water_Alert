<?php
include 'config.php';
requireRole('admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WaterGuard — Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#f0fdf4;
  --surface:#ffffff;
  --surface2:#f8fafc;
  --border:#d1fae5;
  --text:#0f172a;
  --muted:#64748b;
  --accent:#10b981;
  --purple:#7c3aed;
  --green:#16a34a;
  --red:#dc2626;
  --yellow:#ca8a04;
  --sidebar:#064e3b;
  --sidebar-w:260px;
  --font:'Inter',sans-serif;
  --heading:'Space Grotesk',sans-serif;
  --mono:monospace;
}
body{background:var(--bg);font-family:var(--font);color:var(--text);display:flex;min-height:100vh;overflow:hidden;}

/* ── SIDEBAR ─────────────────────────────────────────────── */
.sidebar{
  width:var(--sidebar-w);background:var(--sidebar);
  display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;
  border-right:none;z-index:200;
}
.sb-logo{padding:24px 20px 20px;border-bottom:1px solid rgba(255,255,255,.1);}
.sb-brand{display:flex;align-items:center;gap:10px;font-family:var(--heading);font-size:1.1rem;font-weight:700;color:#fff;}
.sb-brand img{width:30px;filter:drop-shadow(0 0 6px rgba(110,231,183,.5));}
.sb-brand em{color:#6ee7b7;font-style:normal;}
.sb-role{font-size:.71rem;color:#6ee7b7;margin-top:4px;opacity:.8;letter-spacing:.06em;text-transform:uppercase;}
.sb-nav{flex:1;padding:16px 12px;display:flex;flex-direction:column;gap:4px;overflow-y:auto;}
.sb-nav a{
  display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;
  color:rgba(255,255,255,.7);text-decoration:none;font-size:.84rem;font-weight:500;
  transition:all .2s;cursor:pointer;
}
.sb-nav a:hover{background:rgba(255,255,255,.1);color:#fff;}
.sb-nav a.active{background:rgba(16,185,129,.25);color:#6ee7b7;border-left:3px solid #10b981;}
.sb-sep{height:1px;background:rgba(255,255,255,.08);margin:8px 0;}
.sb-footer{padding:16px 18px;border-top:1px solid rgba(255,255,255,.08);}
.sb-user{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.sb-avatar{width:36px;height:36px;background:linear-gradient(135deg,#10b981,#059669);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:700;color:#fff;}
.sb-uname{font-size:.82rem;font-weight:600;color:#fff;}
.sb-urole{font-size:.7rem;color:#6ee7b7;}
.sb-logout{display:block;text-align:center;padding:8px;background:rgba(239,68,68,.15);color:#fca5a5;border-radius:7px;font-size:.78rem;text-decoration:none;font-weight:600;transition:all .2s;}
.sb-logout:hover{background:rgba(239,68,68,.25);}
.nav-badge{background:#ef4444;color:#fff;border-radius:20px;padding:1px 6px;font-size:.62rem;font-weight:700;margin-left:auto;}

/* ── MAIN ────────────────────────────────────────────────── */
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;height:100vh;overflow:hidden;}
.topbar{
  background:#fff;border-bottom:1px solid var(--border);
  padding:16px 28px;display:flex;justify-content:space-between;align-items:center;
  position:sticky;top:0;z-index:100;flex-shrink:0;
}
.topbar-title{font-family:var(--heading);font-size:1.1rem;font-weight:700;color:var(--text);}
.topbar-right{display:flex;align-items:center;gap:14px;}
.live-pill{
  display:flex;align-items:center;gap:6px;font-size:.74rem;font-weight:600;color:var(--muted);
}
.dot{width:8px;height:8px;border-radius:50%;background:#22c55e;animation:blink 2s infinite;}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}
.notif-btn{
  position:relative;background:#f0fdf4;border:1px solid var(--border);
  border-radius:9px;padding:7px 11px;cursor:pointer;transition:all .2s;color:var(--text);font-size:1.05rem;
}
.notif-btn:hover{border-color:var(--accent);background:#dcfce7;}
.notif-count{
  position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;
  border-radius:20px;padding:1px 6px;font-size:.6rem;font-weight:700;min-width:18px;text-align:center;
  border:2px solid #fff;
}
.content{flex:1;overflow-y:auto;padding:24px 28px;display:flex;flex-direction:column;gap:20px;}

/* ── TABS ────────────────────────────────────────────────── */
.tab-section{display:none;}
.tab-section.active{display:block;}
.tab-section > * + *{margin-top:20px;}

/* ── STAT CARDS ──────────────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;}
.stat-card{
  background:#fff;border:1px solid var(--border);border-radius:13px;
  padding:18px 20px;position:relative;overflow:hidden;
}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,#10b981,#059669);}
.stat-card.c-blue::before{background:linear-gradient(90deg,#3b82f6,#1d4ed8);}
.stat-card.c-purple::before{background:linear-gradient(90deg,#8b5cf6,#6d28d9);}
.stat-card.c-green::before{background:linear-gradient(90deg,#10b981,#059669);}
.stat-card.c-red::before{background:linear-gradient(90deg,#ef4444,#dc2626);}
.stat-card.c-yellow::before{background:linear-gradient(90deg,#f59e0b,#d97706);}
.stat-icon{font-size:1.5rem;margin-bottom:8px;}
.stat-val{font-family:var(--heading);font-size:1.9rem;font-weight:700;color:var(--text);}
.stat-label{font-size:.76rem;color:var(--muted);margin-top:4px;font-weight:500;}

/* ── GRID ────────────────────────────────────────────────── */
.g2{display:grid;grid-template-columns:1fr 1fr;gap:18px;}
.g3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:18px;}
.g13{display:grid;grid-template-columns:1fr 2fr;gap:18px;}

/* ── CARDS ────────────────────────────────────────────────── */
.card{background:#fff;border:1px solid var(--border);border-radius:13px;overflow:hidden;}
.card-hd{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;}
.card-title{font-family:var(--heading);font-size:.92rem;font-weight:700;color:var(--text);}
.card-bd{padding:20px;}

/* ── STATUS BOX ──────────────────────────────────────────── */
.status-box{border-radius:11px;padding:22px;text-align:center;border:2px solid;}
.sb-safe{background:#f0fdf4;border-color:#86efac;}
.sb-leak{background:#fef2f2;border-color:#fca5a5;animation:pulse .9s infinite;}
@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.01)}}
.st-icon{font-size:2.4rem;}
.st-text{font-family:var(--heading);font-size:1.15rem;font-weight:700;margin-top:8px;}
.st-upd{font-size:.74rem;color:var(--muted);margin-top:5px;}

/* ── HEALTH GRID ─────────────────────────────────────────── */
.hg{display:grid;grid-template-columns:1fr 1fr;gap:9px;}
.hi{background:#f8fafc;border-radius:9px;padding:11px 14px;display:flex;justify-content:space-between;align-items:center;border:1px solid #f1f5f9;}
.hl{font-size:.78rem;color:var(--muted);font-weight:500;}
.hv{font-size:.86rem;font-weight:700;}
.ok{color:#16a34a;} .warn{color:#ca8a04;} .bad{color:#dc2626;}

/* ── LEVEL BAR ───────────────────────────────────────────── */
.level-row{display:flex;justify-content:space-between;font-size:.84rem;font-weight:600;margin-bottom:7px;}
.bar-bg{background:#e2e8f0;border-radius:9px;height:15px;overflow:hidden;}
.bar-fill{height:100%;border-radius:9px;transition:width .5s,background .5s;}

/* ── TABLES ──────────────────────────────────────────────── */
.tbl-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
th{background:#f8fafc;padding:10px 13px;text-align:left;font-size:.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid var(--border);}
td{padding:11px 13px;font-size:.83rem;border-bottom:1px solid #f0fdf4;vertical-align:middle;color:var(--text);}
tr:last-child td{border:0;}
tr:hover td{background:#f0fdf4;}

/* ── BADGES ──────────────────────────────────────────────── */
.badge{padding:3px 9px;border-radius:20px;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.03em;}
.b-safe{background:#dcfce7;color:#15803d;}
.b-leak{background:#fee2e2;color:#dc2626;}
.b-admin{background:#ede9fe;color:#5b21b6;}
.b-manager{background:#dcfce7;color:#15803d;}
.b-user{background:#dbeafe;color:#1d4ed8;}
.b-pending{background:#fef9c3;color:#854d0e;}
.b-approved{background:#dcfce7;color:#15803d;}
.b-rejected{background:#fee2e2;color:#dc2626;}
.b-critical{background:#fee2e2;color:#dc2626;}
.b-warning{background:#fef9c3;color:#854d0e;}
.b-info{background:#dbeafe;color:#1d4ed8;}
.b-esp32{background:#dbeafe;color:#1d4ed8;}
.b-web{background:#ede9fe;color:#5b21b6;}
.b-resolved{background:#f1f5f9;color:#64748b;}

/* ── BUTTONS ─────────────────────────────────────────────── */
.btn{padding:9px 16px;border:none;border-radius:9px;cursor:pointer;font-weight:700;font-size:.83rem;font-family:var(--font);transition:all .2s;display:inline-flex;align-items:center;justify-content:center;gap:6px;}
.btn:hover{transform:translateY(-1px);}
.btn-accent{background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0;}
.btn-accent:hover{background:#16a34a;color:#fff;}
.btn-danger{background:#fef2f2;color:#dc2626;border:1.5px solid #fecaca;}
.btn-danger:hover{background:#dc2626;color:#fff;}
.btn-success{background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0;}
.btn-success:hover{background:#16a34a;color:#fff;}
.btn-purple{background:#ede9fe;color:#5b21b6;border:1.5px solid #ddd6fe;}
.btn-purple:hover{background:#5b21b6;color:#fff;}
.btn-sm{padding:5px 10px;font-size:.72rem;}
.btn-full{width:100%;margin-top:6px;}
.btn-primary{background:linear-gradient(135deg,#10b981,#059669);color:#fff;border:none;font-weight:700;}
.btn-primary:hover{opacity:.88;}

/* ── CONTROLS ────────────────────────────────────────────── */
.ctrl-g{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;}

/* ── MAP ─────────────────────────────────────────────────── */
#tankMap{height:340px;border-radius:12px;overflow:hidden;border:1px solid var(--border);}
.leaflet-tile{filter:brightness(1) saturate(1);}

/* ── TANK CARDS ──────────────────────────────────────────── */
.tank-cards{display:flex;flex-direction:column;gap:10px;}
.tank-card{
  background:#f8fafc;border:1px solid var(--border);border-radius:12px;
  padding:14px 16px;cursor:pointer;transition:all .2s;position:relative;overflow:hidden;
}
.tank-card::before{content:'';position:absolute;left:0;top:0;bottom:0;width:3px;}
.tank-card.t-safe::before{background:#10b981;}
.tank-card.t-leak::before{background:#ef4444;}
.tank-card.t-warn::before{background:#f59e0b;}
.tank-card:hover,.tank-card.selected{background:#f0fdf4;border-color:#86efac;}
.tc-name{font-size:.88rem;font-weight:700;margin-bottom:3px;color:var(--text);}
.tc-loc{font-size:.72rem;color:var(--muted);margin-bottom:8px;}
.tc-row{display:flex;gap:10px;flex-wrap:wrap;}
.tc-chip{font-size:.68rem;font-weight:600;font-family:var(--mono);background:#fff;border:1px solid var(--border);border-radius:6px;padding:2px 8px;}

/* ── NOTIFICATIONS PANEL ─────────────────────────────────── */
.notif-panel{
  position:fixed;top:0;right:0;bottom:0;width:420px;
  background:#fff;border-left:1px solid var(--border);
  z-index:500;transform:translateX(100%);transition:transform .3s cubic-bezier(.4,0,.2,1);
  display:flex;flex-direction:column;
  box-shadow:-4px 0 20px rgba(0,0,0,.08);
}
.notif-panel.open{transform:translateX(0);}
.np-header{padding:18px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-shrink:0;}
.np-title{font-family:var(--heading);font-size:1rem;font-weight:700;}
.np-actions{display:flex;gap:8px;}
.np-body{flex:1;overflow-y:auto;padding:12px;}
.np-close{background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.2rem;padding:4px;}
.np-close:hover{color:var(--text);}

.notif-item{
  background:#f8fafc;border:1px solid var(--border);border-radius:12px;
  padding:14px 16px;margin-bottom:8px;position:relative;transition:all .2s;
}
.notif-item.unread{border-left:3px solid #10b981;}
.notif-item.severity-critical{border-left-color:#ef4444;}
.notif-item.severity-warning{border-left-color:#f59e0b;}
.notif-item.severity-info{border-left-color:#10b981;}
.notif-item.resolved{opacity:.5;}
.ni-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:6px;}
.ni-title{font-size:.84rem;font-weight:700;line-height:1.3;flex:1;color:var(--text);}
.ni-time{font-size:.65rem;color:var(--muted);white-space:nowrap;}
.ni-loc{font-size:.72rem;color:var(--muted);margin-bottom:6px;display:flex;align-items:center;gap:5px;}
.ni-msg{font-size:.78rem;color:#475569;line-height:1.5;margin-bottom:8px;}
.ni-foot{display:flex;gap:6px;align-items:center;}
.np-empty{text-align:center;padding:50px 20px;color:var(--muted);}
.np-empty .empty-icon{font-size:2.5rem;margin-bottom:12px;}

/* ── MODALS ──────────────────────────────────────────────── */
.modal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.4);z-index:400;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px);}
.modal-overlay.open{display:flex;}
.modal{background:#fff;border:1px solid var(--border);border-radius:16px;width:500px;max-width:96vw;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.12);}
.modal-hd{padding:24px 26px 18px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;}
.modal-title{font-family:var(--heading);font-size:1.05rem;font-weight:700;color:var(--text);}
.modal-close{background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.3rem;}
.modal-body{padding:22px 26px;}
.mf{margin-bottom:14px;}
.mf label{display:block;font-size:.72rem;font-weight:700;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;}
.mf input,.mf select{width:100%;padding:10px 13px;background:#f8fafc;border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:var(--font);font-size:.88rem;outline:none;transition:border-color .2s;}
.mf input:focus,.mf select:focus{border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,.1);}
.mf-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.modal-actions{padding:16px 26px 22px;display:flex;gap:10px;}
.modal-cancel{flex:1;padding:11px;background:none;border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:var(--font);font-weight:600;cursor:pointer;}
.modal-save{flex:2;padding:11px;background:linear-gradient(135deg,#10b981,#059669);color:#fff;border:none;border-radius:9px;font-family:var(--font);font-weight:700;cursor:pointer;}

/* ── TOAST ───────────────────────────────────────────────── */
.toast{position:fixed;bottom:24px;right:24px;background:#1e293b;color:#fff;padding:12px 18px;border-radius:10px;font-size:.83rem;font-weight:600;opacity:0;transform:translateY(8px);transition:all .3s;pointer-events:none;z-index:999;display:flex;align-items:center;gap:8px;min-width:200px;box-shadow:0 8px 24px rgba(0,0,0,.15);}
.toast.show{opacity:1;transform:translateY(0);}
.toast.t-ok{border-left:3px solid #10b981;}
.toast.t-err{border-left:3px solid #ef4444;}
.toast.t-warn{border-left:3px solid #f59e0b;}

/* ── ALERT PULSE RING ────────────────────────────────────── */
@keyframes ring{0%{box-shadow:0 0 0 0 rgba(239,68,68,.4)}70%{box-shadow:0 0 0 10px rgba(239,68,68,0)}100%{box-shadow:0 0 0 0 rgba(239,68,68,0)}}
.alert-ring{animation:ring 1.5s infinite;}

/* ── SCROLLBAR ───────────────────────────────────────────── */
::-webkit-scrollbar{width:5px;height:5px;}
::-webkit-scrollbar-track{background:transparent;}
::-webkit-scrollbar-thumb{background:#d1fae5;border-radius:10px;}
</style>
</head>
<body>

<!-- ═══════════ SIDEBAR ═══════════ -->
<div class="sidebar">
  <div class="sb-logo">
    <div class="sb-brand">
      <img src="WaterleakLG.png" alt="">Water<em>Guard</em>
    </div>
    <div class="sb-role">Administrator Panel</div>
  </div>
  <nav class="sb-nav">
    <a onclick="showTab('dashboard')" class="active">📊 Dashboard</a>
    <a onclick="showTab('tanks')">🗺️ Tank Locations</a>
    <a onclick="showTab('monitoring')">💧 Monitoring</a>
    <div class="sb-sep"></div>
    <a onclick="showTab('alerts')">🚨 Alert Center <span id="alertBadge" class="nav-badge" style="display:none">0</span></a>
    <a onclick="showTab('users')">👥 Users <span id="pendingBadge" class="nav-badge" style="display:none">0</span></a>
    <a onclick="showTab('requests')">📋 Requests <span id="reqBadge" class="nav-badge" style="display:none">0</span></a>
    <a onclick="showTab('logs')">🗂️ System Logs</a>
    <div class="sb-sep"></div>
    <a href="history.php">📜 Leak History</a>
  </nav>
  <div class="sb-footer">
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($_SESSION['user'],0,1)) ?></div>
      <div>
        <div class="sb-uname"><?= htmlspecialchars($_SESSION['user']) ?></div>
        <div class="sb-urole">Administrator</div>
      </div>
    </div>
    <a href="logout.php" class="sb-logout">Sign Out</a>
  </div>
</div>

<!-- ═══════════ MAIN ═══════════ -->
<div class="main">
  <div class="topbar">
    <div class="topbar-title" id="pageTitle">Dashboard Overview</div>
    <div class="topbar-right">
      <div class="live-pill"><div class="dot"></div> Live · 5s</div>
      <button class="notif-btn" onclick="toggleNotifPanel()" title="Notifications">
        🔔 <span id="notifCount" class="notif-count" style="display:none">0</span>
      </button>
    </div>
  </div>

  <div class="content">

    <!-- ── DASHBOARD TAB ──────────────────────────────────── -->
    <div id="tab-dashboard" class="tab-section active">
      <div class="stats-row">
        <div class="stat-card c-blue"><div class="stat-icon">🗺️</div><div class="stat-val" id="stat-tanks">–</div><div class="stat-label">Tanks</div></div>
        <div class="stat-card c-purple"><div class="stat-icon">👥</div><div class="stat-val" id="stat-users">–</div><div class="stat-label">Users</div></div>
        <div class="stat-card c-green"><div class="stat-icon">📋</div><div class="stat-val" id="stat-logs">–</div><div class="stat-label">Log Entries</div></div>
        <div class="stat-card c-red"><div class="stat-icon">🚨</div><div class="stat-val" id="stat-leaks">–</div><div class="stat-label">Leak Events</div></div>
        <div class="stat-card c-yellow"><div class="stat-icon">🔔</div><div class="stat-val" id="stat-alerts">–</div><div class="stat-label">Alerts</div></div>
      </div>
      <div class="g2">
        <div class="card">
          <div class="card-hd"><span class="card-title">🚨 Live System Status</span></div>
          <div class="card-bd">
            <div id="statusBox" class="status-box sb-safe">
              <div class="st-icon" id="statusIcon">✅</div>
              <div class="st-text" id="statusText">System Normal</div>
              <div class="st-upd" id="lastUpd">Loading…</div>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-hd"><span class="card-title">📡 System Health</span></div>
          <div class="card-bd">
            <div class="hg">
              <div class="hi"><span class="hl">Water Level</span><span class="hv" id="hLevel">–</span></div>
              <div class="hi"><span class="hl">Status</span><span class="hv" id="hStatus">–</span></div>
              <div class="hi"><span class="hl">Battery</span><span class="hv" id="hBattery">–</span></div>
              <div class="hi"><span class="hl">Signal</span><span class="hv" id="hSignal">–</span></div>
              <div class="hi"><span class="hl">Valve</span><span class="hv" id="hValve">–</span></div>
              <div class="hi"><span class="hl">ESP32</span><span class="hv ok">Active</span></div>
            </div>
          </div>
        </div>
      </div>
      <div class="g2">
        <div class="card">
          <div class="card-hd"><span class="card-title">💧 Water Level</span></div>
          <div class="card-bd">
            <div class="level-row"><span>Current Level</span><span id="levelPct">–</span></div>
            <div class="bar-bg"><div id="barFill" class="bar-fill" style="width:0%;background:#22c55e;"></div></div>
            <p style="font-size:.72rem;color:var(--muted);margin-top:6px;">⚠ Alert triggers below 20%</p>
            <canvas id="waterChart" height="150" style="margin-top:14px;"></canvas>
          </div>
        </div>
        <div class="card">
          <div class="card-hd"><span class="card-title">📋 Recent Leak Logs</span><span style="font-size:.75rem;color:var(--muted);">Last 50 entries</span></div>
          <div class="tbl-wrap">
            <table>
              <thead><tr><th>#</th><th>Status</th><th>Source</th><th>Time</th></tr></thead>
              <tbody id="dashLogBody"><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ── TANKS / LOCATION TAB ───────────────────────────── -->
    <div id="tab-tanks" class="tab-section">
      <div class="g13">
        <!-- Left: Tank list -->
        <div style="display:flex;flex-direction:column;gap:14px;">
          <div class="card">
            <div class="card-hd">
              <span class="card-title">🗺️ Tank Fleet</span>
              <button class="btn btn-accent btn-sm" onclick="openAddTank()">+ Add Tank</button>
            </div>
            <div class="card-bd" style="padding:12px;">
              <div class="tank-cards" id="tankCardList">
                <div style="color:var(--muted);font-size:.82rem;text-align:center;padding:20px;">Loading tanks…</div>
              </div>
            </div>
          </div>
          <!-- Selected tank detail card -->
          <div class="card" id="tankDetailCard" style="display:none;">
            <div class="card-hd">
              <span class="card-title" id="detailTankName">Tank Details</span>
              <div style="display:flex;gap:6px;">
                <button class="btn btn-purple btn-sm" id="detailEditBtn">✏️ Edit</button>
                <button class="btn btn-danger btn-sm" id="detailDeleteBtn">🗑</button>
              </div>
            </div>
            <div class="card-bd">
              <div class="hg" id="detailGrid"></div>
            </div>
          </div>
        </div>
        <!-- Right: Map -->
        <div class="card" style="overflow:hidden;">
          <div class="card-hd"><span class="card-title">📍 Live Map</span><span id="mapSubtitle" style="font-size:.74rem;color:var(--muted);">All Tanks</span></div>
          <div class="card-bd" style="padding:0;">
            <div id="tankMap"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ── MONITORING TAB ─────────────────────────────────── -->
    <div id="tab-monitoring" class="tab-section">
      <div class="g2">
        <div class="card">
          <div class="card-hd"><span class="card-title">💧 Water Level</span></div>
          <div class="card-bd">
            <div class="level-row"><span>Current Level</span><span id="monLevelPct">–</span></div>
            <div class="bar-bg"><div id="monBarFill" class="bar-fill" style="width:0%;background:var(--green);"></div></div>
            <p style="font-size:.72rem;color:var(--muted);margin-top:7px;">⚠ Alert triggers below 20%</p>
            <canvas id="waterChart2" height="140" style="margin-top:16px;"></canvas>
          </div>
        </div>
        <div class="card">
          <div class="card-hd"><span class="card-title">🎛️ Controls</span></div>
          <div class="card-bd">
            <div class="ctrl-g">
              <button class="btn btn-danger" onclick="simulate('LEAK')">🚨 Simulate Leak</button>
              <button class="btn btn-success" onclick="simulate('SAFE')">✅ Restore Safe</button>
            </div>
            <button id="valveBtn" class="btn btn-primary btn-full" onclick="toggleValve()">🔒 Toggle Valve</button>
            <p style="font-size:.72rem;color:var(--muted);margin-top:10px;">⚠️ Changes are written to the database and trigger alert notifications.</p>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-hd"><span class="card-title">📋 Recent Leak Logs</span></div>
        <div class="tbl-wrap">
          <table>
            <thead><tr><th>#</th><th>Status</th><th>Source</th><th>Time</th></tr></thead>
            <tbody id="monLogBody"><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ── ALERT CENTER TAB ───────────────────────────────── -->
    <div id="tab-alerts" class="tab-section">
      <div class="card">
        <div class="card-hd">
          <span class="card-title">🚨 Alert Notifications</span>
          <div style="display:flex;gap:8px;">
            <button class="btn btn-accent btn-sm" onclick="markAllRead()">✓ Mark All Read</button>
            <button class="btn btn-danger btn-sm" onclick="dismissAll()">✕ Dismiss All</button>
          </div>
        </div>
        <div class="card-bd" style="padding:12px;" id="alertCenterBody">
          <div style="text-align:center;color:var(--muted);padding:40px;">Loading alerts…</div>
        </div>
      </div>
    </div>

    <!-- ── USERS TAB ──────────────────────────────────────── -->
    <div id="tab-users" class="tab-section">
      <div class="card">
        <div class="card-hd">
          <span class="card-title">👥 User Accounts</span>
          <button class="btn btn-primary btn-sm" onclick="openCreateUser()">+ Create User</button>
        </div>
        <div class="tbl-wrap">
          <table>
            <thead><tr><th>#</th><th>Username</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody id="userBody"><tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ── REQUESTS TAB ───────────────────────────────────── -->
    <div id="tab-requests" class="tab-section">
      <div class="card">
        <div class="card-hd"><span class="card-title">📋 Account Requests</span></div>
        <div class="tbl-wrap">
          <table>
            <thead><tr><th>#</th><th>Username</th><th>Requested</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="reqBody"><tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ── LOGS TAB ───────────────────────────────────────── -->
    <div id="tab-logs" class="tab-section">
      <div class="card">
        <div class="card-hd"><span class="card-title">🗂️ Activity Logs</span></div>
        <div class="tbl-wrap">
          <table>
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Device</th><th>IP</th><th>Details</th></tr></thead>
            <tbody id="logBody"><tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>

  </div><!-- /content -->
</div><!-- /main -->

<!-- ═══════════ NOTIFICATION PANEL ═══════════ -->
<div class="notif-panel" id="notifPanel">
  <div class="np-header">
    <div class="np-title">🔔 Notifications</div>
    <div class="np-actions">
      <button class="btn btn-sm btn-accent" onclick="markAllRead()">Mark All Read</button>
      <button class="np-close" onclick="toggleNotifPanel()">✕</button>
    </div>
  </div>
  <div class="np-body" id="notifBody">
    <div class="np-empty"><div class="empty-icon">🔕</div><div>No notifications</div></div>
  </div>
</div>

<!-- ═══════════ MODALS ═══════════ -->
<!-- Tank Edit/Add Modal -->
<div class="modal-overlay" id="tankModal">
  <div class="modal">
    <div class="modal-hd">
      <span class="modal-title" id="tankModalTitle">Add Tank</span>
      <button class="modal-close" onclick="closeModal('tankModal')">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="editTankId">
      <div class="mf"><label>Tank Name</label><input type="text" id="editTankName" placeholder="e.g. Main Reservoir"></div>
      <div class="mf"><label>Location Label</label><input type="text" id="editTankLabel" placeholder="e.g. Building A — Ground Floor"></div>
      <div class="mf"><label>Street Address</label><input type="text" id="editTankAddr" placeholder="e.g. Ermita, Manila"></div>
      <div class="mf-row">
        <div class="mf"><label>Latitude</label><input type="number" step="0.000001" id="editTankLat" placeholder="14.5995"></div>
        <div class="mf"><label>Longitude</label><input type="number" step="0.000001" id="editTankLng" placeholder="120.9842"></div>
      </div>
    </div>
    <div class="modal-actions">
      <button class="modal-cancel" onclick="closeModal('tankModal')">Cancel</button>
      <button class="modal-save" onclick="saveTank()">Save Tank</button>
    </div>
  </div>
</div>

<!-- Create User Modal -->
<div class="modal-overlay" id="createModal">
  <div class="modal">
    <div class="modal-hd"><span class="modal-title">➕ Create User</span><button class="modal-close" onclick="closeModal('createModal')">✕</button></div>
    <div class="modal-body">
      <div class="mf"><label>Username</label><input type="text" id="newUsername" placeholder="Username"></div>
      <div class="mf"><label>Password</label><input type="password" id="newPassword" placeholder="Min 6 characters"></div>
      <div class="mf"><label>Role</label>
        <select id="newRole">
          <option value="user">👤 User</option>
          <option value="manager">🛠️ Manager</option>
          <option value="admin">🔐 Admin</option>
        </select>
      </div>
    </div>
    <div class="modal-actions">
      <button class="modal-cancel" onclick="closeModal('createModal')">Cancel</button>
      <button class="modal-save" onclick="createUser()">Create</button>
    </div>
  </div>
</div>

<!-- Change Password Modal -->
<div class="modal-overlay" id="pwModal">
  <div class="modal">
    <div class="modal-hd"><span class="modal-title">🔑 Change Password</span><button class="modal-close" onclick="closeModal('pwModal')">✕</button></div>
    <div class="modal-body">
      <input type="hidden" id="pwUserId">
      <div class="mf"><label>New Password</label><input type="password" id="newPw" placeholder="Min 6 characters"></div>
    </div>
    <div class="modal-actions">
      <button class="modal-cancel" onclick="closeModal('pwModal')">Cancel</button>
      <button class="modal-save" onclick="updatePassword()">Update</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
// ═══════════════════════════════════════════════════════════════
// STATE
// ═══════════════════════════════════════════════════════════════
let chart, chart2, chartLabels=[], chartData=[];
let valveCurrent = 'OPEN';
let allTanks = [];
let selectedTankId = 1;
let leafMap = null;
let leafMarkers = {};
let notifPanelOpen = false;
let lastUnreadCount = 0;

// ═══════════════════════════════════════════════════════════════
// UTILITIES
// ═══════════════════════════════════════════════════════════════
function lc(v){return v<20?'#f87171':v<50?'#fbbf24':'#34d399';}
function post(data){return fetch('api.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)}).then(r=>r.json());}
function toast(msg,type='ok'){
  const t=document.getElementById('toast');
  t.textContent=msg; t.className='toast t-'+type+' show';
  setTimeout(()=>t.classList.remove('show'),2800);
}
function closeModal(id){document.getElementById(id).classList.remove('open');}
function timeAgo(ts){
  const d=Math.floor((Date.now()-new Date(ts))/1000);
  if(d<60) return d+'s ago';
  if(d<3600) return Math.floor(d/60)+'m ago';
  if(d<86400) return Math.floor(d/3600)+'h ago';
  return new Date(ts).toLocaleDateString();
}

// ═══════════════════════════════════════════════════════════════
// TABS
// ═══════════════════════════════════════════════════════════════
const TAB_TITLES = {
  dashboard:'Dashboard Overview', tanks:'Tank Locations & Fleet',
  monitoring:'System Monitoring', alerts:'Alert Center',
  users:'User Management', requests:'Account Requests', logs:'Activity Logs'
};
function showTab(t){
  document.querySelectorAll('.tab-section').forEach(s=>s.classList.remove('active'));
  const el = document.getElementById('tab-'+t);
  if(el) el.classList.add('active');
  document.getElementById('pageTitle').textContent = TAB_TITLES[t]||t;
  document.querySelectorAll('.sb-nav a').forEach(a=>a.classList.remove('active'));
  if(t==='tanks'){initMap();loadTanks();}
  if(t==='users') loadUsers();
  if(t==='requests') loadRequests();
  if(t==='logs') loadLogs();
  if(t==='alerts') loadAlertCenter();
}

// ═══════════════════════════════════════════════════════════════
// CHARTS
// ═══════════════════════════════════════════════════════════════
(function(){
  const opts={type:'line',data:{labels:chartLabels,datasets:[{data:chartData,borderColor:'#10b981',backgroundColor:'rgba(16,185,129,.1)',fill:true,tension:.35,pointRadius:3,borderWidth:2}]},options:{responsive:true,scales:{y:{beginAtZero:true,max:100,grid:{color:'rgba(0,0,0,.05)'},ticks:{color:'#64748b',font:{size:11}}},x:{grid:{color:'rgba(0,0,0,.05)'},ticks:{color:'#64748b',font:{size:10}}}},plugins:{legend:{display:false}}}};
  const ctx1=document.getElementById('waterChart')?.getContext('2d');
  if(ctx1) chart=new Chart(ctx1,JSON.parse(JSON.stringify(opts)));
  const ctx2=document.getElementById('waterChart2')?.getContext('2d');
  if(ctx2) chart2=new Chart(ctx2,JSON.parse(JSON.stringify(opts)));
})();

// ═══════════════════════════════════════════════════════════════
// STATUS FETCH (main tank)
// ═══════════════════════════════════════════════════════════════
function fetchStatus(){
  post({action:'get_status'}).then(d=>{
    if(!d.success) return;
    const s=d.data, lvl=parseInt(s.water_level), leak=lvl<20||s.status==='LEAK';
    document.getElementById('statusBox').className='status-box '+(leak?'sb-leak':'sb-safe');
    document.getElementById('statusIcon').textContent=leak?'🚨':'✅';
    document.getElementById('statusText').textContent=leak?'LEAK DETECTED':'System Normal';
    if(leak) document.getElementById('statusBox').classList.add('alert-ring');
    else document.getElementById('statusBox').classList.remove('alert-ring');
    document.getElementById('lastUpd').textContent='Updated: '+new Date(s.last_updated).toLocaleString();
    const lvlEl=document.getElementById('levelPct');
    if(lvlEl) lvlEl.textContent=lvl+'%';
    const bf=document.getElementById('barFill');
    if(bf){bf.style.width=lvl+'%';bf.style.background=lc(lvl);}
    // Also update monitoring tab duplicates
    const monLvlEl=document.getElementById('monLevelPct');
    if(monLvlEl) monLvlEl.textContent=lvl+'%';
    const monBf=document.getElementById('monBarFill');
    if(monBf){monBf.style.width=lvl+'%';monBf.style.background=lc(lvl);}
    const bat=parseInt(s.battery);
    document.getElementById('hLevel').textContent=lvl+'%'; document.getElementById('hLevel').className='hv '+(lvl<20?'bad':lvl<50?'warn':'ok');
    document.getElementById('hStatus').textContent=s.status; document.getElementById('hStatus').className='hv '+(leak?'bad':'ok');
    document.getElementById('hBattery').textContent=bat+'%'; document.getElementById('hBattery').className='hv '+(bat>50?'ok':bat>20?'warn':'bad');
    document.getElementById('hSignal').textContent=s.signal_strength; document.getElementById('hSignal').className='hv '+(s.signal_strength==='GOOD'?'ok':s.signal_strength==='WEAK'?'warn':'bad');
    document.getElementById('hValve').textContent=s.valve_state;
    valveCurrent=s.valve_state;
    const vb=document.getElementById('valveBtn');
    if(vb) vb.textContent=s.valve_state==='OPEN'?'🔒 Close Valve (Currently: OPEN)':'🔓 Open Valve (Currently: CLOSED)';
    const now=new Date().toLocaleTimeString();
    if(chartLabels.length>20){chartLabels.shift();chartData.shift();}
    chartLabels.push(now);chartData.push(lvl);
    if(chart) chart.update('none');
    if(chart2) chart2.update('none');
  });
}

function fetchStats(){
  post({action:'get_stats'}).then(d=>{
    if(!d.success) return;
    const s=d.stats;
    document.getElementById('stat-tanks').textContent=s.total_tanks||0;
    document.getElementById('stat-users').textContent=s.total_users||0;
    document.getElementById('stat-logs').textContent=s.total_logs||0;
    document.getElementById('stat-leaks').textContent=s.total_leaks||0;
    document.getElementById('stat-alerts').textContent=s.total_alerts||0;
  });
  post({action:'get_account_requests'}).then(d=>{
    if(!d.success) return;
    const p=d.requests.filter(r=>r.status==='pending').length;
    const b=document.getElementById('reqBadge');
    b.textContent=p; b.style.display=p?'':'none';
  });
}

// ═══════════════════════════════════════════════════════════════
// MONITORING LOGS
// ═══════════════════════════════════════════════════════════════
function fetchMonLogs(){
  post({action:'get_logs'}).then(d=>{
    if(!d.success) return;
    const tb=document.getElementById('monLogBody');
    if(!tb) return;
    tb.innerHTML=d.logs&&d.logs.length
      ?d.logs.map(l=>{
        const id=l.log_id||l.id||'–';
        const src=(l.source||'').toUpperCase();
        const srcClass=src==='ESP32'?'esp32':'web';
        return `<tr>
          <td>${id}</td>
          <td><span class="badge b-${(l.status||'').toLowerCase()}">${l.status||'–'}</span></td>
          <td><span class="badge b-${srcClass}">${l.source||'–'}</span></td>
          <td style="font-family:var(--mono);font-size:.75rem;">${new Date(l.created_at).toLocaleString()}</td>
        </tr>`;}).join('')
      :'<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">No logs yet.</td></tr>';
  });
}

function fetchDashLogs(){
  post({action:'get_logs'}).then(d=>{
    const tb=document.getElementById('dashLogBody');
    if(!tb) return;
    if(!d.success){
      tb.innerHTML='<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">No logs yet.</td></tr>';
      return;
    }
    tb.innerHTML=d.logs&&d.logs.length
      ?d.logs.map(l=>{
        const id=l.log_id||l.id||'–';
        const src=(l.source||'').toUpperCase();
        const srcClass=src==='ESP32'?'esp32':'web';
        return `<tr>
          <td>${id}</td>
          <td><span class="badge b-${(l.status||'').toLowerCase()}">${l.status||'–'}</span></td>
          <td><span class="badge b-${srcClass}">${l.source||'–'}</span></td>
          <td style="font-family:var(--mono);font-size:.75rem;">${new Date(l.created_at).toLocaleString()}</td>
        </tr>`;}).join('')
      :'<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">No logs yet.</td></tr>';
  }).catch(()=>{
    const tb=document.getElementById('dashLogBody');
    if(tb) tb.innerHTML='<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">No logs yet.</td></tr>';
  });
}

// ═══════════════════════════════════════════════════════════════
// CONTROLS
// ═══════════════════════════════════════════════════════════════
function simulate(type){
  post({action:'simulate_leak',status:type,tank_id:1}).then(d=>{
    if(d.success){
      toast(type==='LEAK'?'🚨 Leak simulated & alert created!':'✅ Safe state restored!', type==='LEAK'?'err':'ok');
      fetchStatus(); fetchNotifications();
    } else toast('❌ '+(d.error||'Error'),'err');
  });
}
function toggleValve(){
  post({action:'toggle_valve',current:valveCurrent,tank_id:1}).then(d=>{
    if(d.success){toast('🔧 Valve is now '+d.new,'warn');fetchStatus();fetchNotifications();}
    else toast('❌ '+(d.error||'Error'),'err');
  });
}

// ═══════════════════════════════════════════════════════════════
// TANKS MAP & FLEET
// ═══════════════════════════════════════════════════════════════
function initMap(){
  if(leafMap) return;
  leafMap = L.map('tankMap').setView([14.5995, 120.9842], 13);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{
    attribution:'© OpenStreetMap',maxZoom:19
  }).addTo(leafMap);
}

function getTankIcon(tank){
  const isLeak = parseInt(tank.water_level)<20 || tank.status==='LEAK';
  const isWarn = parseInt(tank.battery)<30 || tank.signal_strength==='WEAK';
  const color  = isLeak?'#dc2626':isWarn?'#f59e0b':'#10b981';
  return L.divIcon({
    className:'',
    html:`<div style="
      width:36px;height:36px;border-radius:50%;
      background:${color};border:3px solid #fff;
      display:flex;align-items:center;justify-content:center;
      font-size:16px;box-shadow:0 4px 12px rgba(0,0,0,.4),0 0 0 3px ${color}44;
      ${isLeak?'animation:ring 1.5s infinite;':''}
    ">💧</div>`,
    iconSize:[36,36],iconAnchor:[18,18]
  });
}

function loadTanks(){
  post({action:'get_all_tanks'}).then(d=>{
    if(!d.success) return;
    allTanks = d.tanks;

    // Clear old markers
    Object.values(leafMarkers).forEach(m=>m.remove());
    leafMarkers = {};

    // Render tank card list
    const list = document.getElementById('tankCardList');
    if(!allTanks.length){
      list.innerHTML='<div style="color:var(--muted);text-align:center;padding:20px;font-size:.82rem;">No tanks found. Add one!</div>';
      return;
    }
    list.innerHTML = allTanks.map(t=>{
      const lvl=parseInt(t.water_level), isLeak=lvl<20||t.status==='LEAK';
      const isWarn=parseInt(t.battery)<30;
      const cls = isLeak?'t-leak':isWarn?'t-warn':'t-safe';
      return `<div class="tank-card ${cls}" onclick="selectTank(${t.tank_id})" id="tc-${t.tank_id}">
        <div class="tc-name">💧 ${t.tank_name}</div>
        <div class="tc-loc">📍 ${t.location_label||t.address||'No location set'}</div>
        <div class="tc-row">
          <span class="tc-chip">💧 ${lvl}%</span>
          <span class="tc-chip">🔋 ${t.battery}%</span>
          <span class="tc-chip">📡 ${t.signal_strength}</span>
          <span class="tc-chip badge b-${isLeak?'leak':'safe'}">${t.status}</span>
        </div>
      </div>`;
    }).join('');

    // Add map markers
    const bounds = [];
    allTanks.forEach(t=>{
      if(!t.latitude || !t.longitude) return;
      const lat=parseFloat(t.latitude), lng=parseFloat(t.longitude);
      bounds.push([lat,lng]);
      const isLeak=parseInt(t.water_level)<20||t.status==='LEAK';
      const marker = L.marker([lat,lng],{icon:getTankIcon(t)})
        .addTo(leafMap)
        .bindPopup(`<div style="font-family:sans-serif;min-width:180px;">
          <div style="font-weight:800;font-size:.9rem;margin-bottom:4px;">${t.tank_name}</div>
          <div style="font-size:.78rem;color:#64748b;margin-bottom:8px;">📍 ${t.location_label||''}<br>${t.address||''}</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;font-size:.78rem;">
            <div>💧 Level: <b>${t.water_level}%</b></div>
            <div>🔋 Battery: <b>${t.battery}%</b></div>
            <div>📡 Signal: <b>${t.signal_strength}</b></div>
            <div>🔧 Valve: <b>${t.valve_state}</b></div>
          </div>
          <div style="margin-top:8px;font-size:.75rem;font-weight:800;color:${isLeak?'#dc2626':'#16a34a'};">${isLeak?'🚨 LEAK DETECTED':'✅ Normal'}</div>
        </div>`);
      marker.on('click', ()=>selectTank(t.tank_id));
      leafMarkers[t.tank_id] = marker;
    });
    if(bounds.length>1 && leafMap) leafMap.fitBounds(bounds,{padding:[30,30]});
    else if(bounds.length===1 && leafMap) leafMap.setView(bounds[0],15);
  });
}

function selectTank(id){
  selectedTankId = id;
  document.querySelectorAll('.tank-card').forEach(c=>c.classList.remove('selected'));
  const tc = document.getElementById('tc-'+id);
  if(tc) tc.classList.add('selected');

  const tank = allTanks.find(t=>t.tank_id==id);
  if(!tank) return;

  // Pan map
  if(leafMap && tank.latitude && tank.longitude){
    leafMap.flyTo([parseFloat(tank.latitude),parseFloat(tank.longitude)],16,{duration:.8});
    if(leafMarkers[id]) leafMarkers[id].openPopup();
  }

  // Show detail card
  const dc = document.getElementById('tankDetailCard');
  dc.style.display='';
  document.getElementById('detailTankName').textContent='💧 '+tank.tank_name;

  const lvl=parseInt(tank.water_level), bat=parseInt(tank.battery), isLeak=lvl<20||tank.status==='LEAK';
  document.getElementById('detailGrid').innerHTML=`
    <div class="hi"><span class="hl">Water Level</span><span class="hv ${lvl<20?'bad':lvl<50?'warn':'ok'}">${lvl}%</span></div>
    <div class="hi"><span class="hl">Status</span><span class="hv ${isLeak?'bad':'ok'}">${tank.status}</span></div>
    <div class="hi"><span class="hl">Battery</span><span class="hv ${bat<20?'bad':bat<40?'warn':'ok'}">${bat}%</span></div>
    <div class="hi"><span class="hl">Signal</span><span class="hv ${tank.signal_strength==='GOOD'?'ok':tank.signal_strength==='WEAK'?'warn':'bad'}">${tank.signal_strength}</span></div>
    <div class="hi"><span class="hl">Valve</span><span class="hv">${tank.valve_state}</span></div>
    <div class="hi"><span class="hl">Updated</span><span class="hv" style="font-size:.72rem;">${timeAgo(tank.last_updated)}</span></div>
    <div class="hi" style="grid-column:span 2;flex-direction:column;align-items:flex-start;gap:3px;">
      <span class="hl">Address</span>
      <span style="font-size:.78rem;color:var(--text);">${tank.location_label||'—'}</span>
      <span style="font-size:.72rem;color:var(--muted);">${tank.address||'—'}</span>
    </div>
  `;

  document.getElementById('detailEditBtn').onclick = ()=>openEditTank(id);
  document.getElementById('detailDeleteBtn').onclick = ()=>deleteTank(id, tank.tank_name);
}

function openAddTank(){
  document.getElementById('editTankId').value='';
  document.getElementById('editTankName').value='';
  document.getElementById('editTankLabel').value='';
  document.getElementById('editTankAddr').value='';
  document.getElementById('editTankLat').value='';
  document.getElementById('editTankLng').value='';
  document.getElementById('tankModalTitle').textContent='➕ Add Tank';
  document.getElementById('tankModal').classList.add('open');
}
function openEditTank(id){
  const tank=allTanks.find(t=>t.tank_id==id);
  if(!tank) return;
  document.getElementById('editTankId').value=tank.tank_id;
  document.getElementById('editTankName').value=tank.tank_name||'';
  document.getElementById('editTankLabel').value=tank.location_label||'';
  document.getElementById('editTankAddr').value=tank.address||'';
  document.getElementById('editTankLat').value=tank.latitude||'';
  document.getElementById('editTankLng').value=tank.longitude||'';
  document.getElementById('tankModalTitle').textContent='✏️ Edit Tank';
  document.getElementById('tankModal').classList.add('open');
}
function saveTank(){
  const id    = document.getElementById('editTankId').value;
  const name  = document.getElementById('editTankName').value.trim();
  const label = document.getElementById('editTankLabel').value.trim();
  const addr  = document.getElementById('editTankAddr').value.trim();
  const lat   = document.getElementById('editTankLat').value;
  const lng   = document.getElementById('editTankLng').value;
  if(!name){ toast('Tank name is required','err'); return; }
  const action = id ? 'update_tank_info' : 'add_tank';
  const payload={action,tank_name:name,location_label:label,address:addr,latitude:lat,longitude:lng};
  if(id) payload.tank_id=id;
  post(payload).then(d=>{
    if(d.success){toast(id?'✅ Tank updated!':'✅ Tank added!','ok');closeModal('tankModal');loadTanks();}
    else toast('❌ '+(d.error||'Error'),'err');
  });
}
function deleteTank(id, name){
  if(!confirm(`Delete "${name}"? This cannot be undone.`)) return;
  post({action:'delete_tank',tank_id:id}).then(d=>{
    if(d.success){toast('🗑 Tank deleted','warn');loadTanks();document.getElementById('tankDetailCard').style.display='none';}
    else toast('❌ '+(d.error||'Error'),'err');
  });
}

// ═══════════════════════════════════════════════════════════════
// NOTIFICATIONS
// ═══════════════════════════════════════════════════════════════
function fetchNotifications(){
  post({action:'get_notifications',unread_only:'0'}).then(d=>{
    if(!d.success) return;
    const count = d.unread_count;
    const badge = document.getElementById('notifCount');
    const ab    = document.getElementById('alertBadge');
    badge.textContent=count; badge.style.display=count?'':'none';
    ab.textContent=count; ab.style.display=count?'':'none';

    // Play subtle alert if new critical notifications appeared
    if(count > lastUnreadCount && lastUnreadCount >= 0){
      const criticals = d.notifications.filter(n=>n.is_read=='0'&&n.severity==='critical');
      if(criticals.length) {
        toast('🚨 New leak alert! Check Alert Center.','err');
      }
    }
    lastUnreadCount = count;

    // Render notification panel
    renderNotifPanel(d.notifications);
  });
}

function renderNotifPanel(notifs){
  const body = document.getElementById('notifBody');
  if(!notifs.length){
    body.innerHTML='<div class="np-empty"><div class="empty-icon">🔕</div><div>No notifications</div></div>';
    return;
  }
  body.innerHTML = notifs.map(n=>{
    const unread = n.is_read=='0' && n.is_resolved=='0';
    const resolved = n.is_resolved=='1';
    return `<div class="notif-item severity-${n.severity} ${unread?'unread':''} ${resolved?'resolved':''}" id="ni-${n.notif_id}">
      <div class="ni-head">
        <div class="ni-title">${n.title}</div>
        <div class="ni-time">${timeAgo(n.created_at)}</div>
      </div>
      <div class="ni-loc">📍 ${n.location_label||n.tank_name||'Unknown Location'}</div>
      <div class="ni-msg">${n.message}</div>
      <div class="ni-foot">
        <span class="badge b-${n.severity}">${n.severity}</span>
        <span class="badge b-${n.alert_type.toLowerCase()}">${n.alert_type}</span>
        ${resolved?'<span class="badge b-resolved">Resolved</span>':''}
        ${!resolved?`<button class="btn btn-success btn-sm" onclick="resolveNotif(${n.notif_id})">✓ Resolve</button>`:''}
        ${unread?`<button class="btn btn-sm" style="background:none;color:var(--muted);border:1px solid var(--border);" onclick="readNotif(${n.notif_id})">Mark Read</button>`:''}
      </div>
    </div>`;
  }).join('');
}

function loadAlertCenter(){
  post({action:'get_notifications',unread_only:'0'}).then(d=>{
    if(!d.success) return;
    const body = document.getElementById('alertCenterBody');
    if(!d.notifications.length){
      body.innerHTML='<div style="text-align:center;padding:50px;color:var(--muted);">🔕 No alerts found.</div>';
      return;
    }
    body.innerHTML = d.notifications.map(n=>{
      const unread = n.is_read=='0' && n.is_resolved=='0';
      const resolved = n.is_resolved=='1';
      return `<div class="notif-item severity-${n.severity} ${unread?'unread':''} ${resolved?'resolved':''}" style="margin-bottom:10px;">
        <div class="ni-head">
          <div class="ni-title">${n.title}</div>
          <div class="ni-time">${new Date(n.created_at).toLocaleString()}</div>
        </div>
        <div class="ni-loc">📍 ${n.tank_name||'—'} — ${n.location_label||'—'}</div>
        <div class="ni-msg">${n.message}</div>
        <div class="ni-foot">
          <span class="badge b-${n.severity}">${n.severity}</span>
          <span class="badge b-${n.alert_type.toLowerCase()}">${n.alert_type}</span>
          ${n.water_level!==null?`<span class="badge" style="background:rgba(56,189,248,.1);color:var(--accent);">💧 ${n.water_level}%</span>`:''}
          ${resolved?'<span class="badge b-resolved">Resolved</span>':
            `<button class="btn btn-success btn-sm" onclick="resolveNotif(${n.notif_id},true)">✓ Resolve</button>`}
        </div>
      </div>`;
    }).join('');
  });
}

function resolveNotif(id, refresh=false){
  post({action:'resolve_notification',notif_id:id}).then(d=>{
    if(d.success){
      toast('✅ Alert resolved','ok');
      fetchNotifications();
      if(refresh) loadAlertCenter();
    } else toast('❌ '+(d.error||'Error'),'err');
  });
}
function readNotif(id){
  post({action:'mark_notification_read',notif_id:id}).then(()=>fetchNotifications());
}
function markAllRead(){
  post({action:'mark_notification_read',notif_id:0}).then(()=>{toast('All marked as read','ok');fetchNotifications();});
}
function dismissAll(){
  if(!confirm('Dismiss all notifications?')) return;
  post({action:'dismiss_all_notifications'}).then(()=>{toast('All dismissed','warn');fetchNotifications();loadAlertCenter();});
}
function toggleNotifPanel(){
  notifPanelOpen=!notifPanelOpen;
  document.getElementById('notifPanel').classList.toggle('open',notifPanelOpen);
  if(notifPanelOpen) fetchNotifications();
}

// ═══════════════════════════════════════════════════════════════
// USER MANAGEMENT
// ═══════════════════════════════════════════════════════════════
function loadUsers(){
  post({action:'get_users'}).then(d=>{
    if(!d.success) return;
    document.getElementById('userBody').innerHTML=d.users.length
      ?d.users.map(u=>`<tr>
        <td style="font-family:var(--mono);font-size:.75rem;">${u.user_id}</td>
        <td><strong>${u.username}</strong></td>
        <td><span class="badge b-${u.role}">${u.role}</span></td>
        <td style="font-size:.78rem;color:var(--muted);">${new Date(u.created_at).toLocaleDateString()}</td>
        <td>
          <div style="display:flex;gap:6px;">
            <button class="btn btn-purple btn-sm" onclick="openPw(${u.user_id})">🔑</button>
            <button class="btn btn-danger btn-sm" onclick="delUser(${u.user_id},'${u.username}')">🗑</button>
          </div>
        </td>
      </tr>`).join('')
      :'<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">No users.</td></tr>';
  });
}
function loadRequests(){
  post({action:'get_account_requests'}).then(d=>{
    if(!d.success) return;
    const pending=d.requests.filter(r=>r.status==='pending').length;
    const b=document.getElementById('reqBadge');
    b.textContent=pending; b.style.display=pending?'':'none';
    document.getElementById('reqBody').innerHTML=d.requests.length
      ?d.requests.map(r=>`<tr>
        <td style="font-family:var(--mono);font-size:.75rem;">${r.request_id}</td>
        <td><strong>${r.username}</strong></td>
        <td style="font-size:.78rem;color:var(--muted);">${new Date(r.requested_at).toLocaleString()}</td>
        <td><span class="badge b-${r.status}">${r.status}</span></td>
        <td>${r.status==='pending'?
          `<div style="display:flex;gap:6px;">
            <button class="btn btn-success btn-sm" onclick="approveReq(${r.request_id})">✅ Approve</button>
            <button class="btn btn-danger btn-sm" onclick="rejectReq(${r.request_id})">✕ Reject</button>
          </div>`
          :'<span style="color:var(--muted);font-size:.78rem;">Reviewed</span>'}</td>
      </tr>`).join('')
      :'<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">No requests.</td></tr>';
  });
}
function loadLogs(){
  post({action:'get_user_logs',limit:100}).then(d=>{
    if(!d.success) return;
    document.getElementById('logBody').innerHTML=d.logs.length
      ?d.logs.map(l=>`<tr>
        <td style="font-size:.72rem;color:var(--muted);font-family:var(--mono);">${new Date(l.created_at).toLocaleString()}</td>
        <td>${l.username||'—'}</td>
        <td><span class="badge b-${l.action==='login'?'safe':l.action.includes('fail')?'leak':'user'}">${l.action}</span></td>
        <td style="font-size:.75rem;">${l.device_type||'—'} / ${l.browser||'—'}</td>
        <td style="font-size:.72rem;color:var(--muted);font-family:var(--mono);">${l.ip_address}</td>
        <td style="font-size:.72rem;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${l.details||''}">${l.details||'—'}</td>
      </tr>`).join('')
      :'<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">No logs.</td></tr>';
  });
}
function openCreateUser(){
  document.getElementById('newUsername').value='';
  document.getElementById('newPassword').value='';
  document.getElementById('createModal').classList.add('open');
}
function createUser(){
  const u=document.getElementById('newUsername').value.trim();
  const p=document.getElementById('newPassword').value.trim();
  const r=document.getElementById('newRole').value;
  if(!u||!p){toast('Fill all fields','err');return;}
  post({action:'create_user',username:u,password:p,new_role:r}).then(d=>{
    if(d.success){toast('✅ User created!');closeModal('createModal');loadUsers();fetchStats();}
    else toast('❌ '+(d.error||'Error'),'err');
  });
}
function openPw(uid){
  document.getElementById('pwUserId').value=uid;
  document.getElementById('newPw').value='';
  document.getElementById('pwModal').classList.add('open');
}
function updatePassword(){
  const uid=document.getElementById('pwUserId').value;
  const pw=document.getElementById('newPw').value.trim();
  if(!pw||pw.length<6){toast('Password too short','err');return;}
  post({action:'update_password',user_id:uid,new_password:pw}).then(d=>{
    if(d.success){toast('✅ Password updated!');closeModal('pwModal');}
    else toast('❌ '+(d.error||'Error'),'err');
  });
}
function delUser(uid,uname){
  if(!confirm(`Delete "${uname}"?`)) return;
  post({action:'delete_user',uid}).then(d=>{
    if(d.success){toast('🗑 User deleted','warn');loadUsers();fetchStats();}
    else toast('❌ '+(d.error||'Error'),'err');
  });
}
function approveReq(id){
  post({action:'approve_request',request_id:id}).then(d=>{
    if(d.success){toast('✅ Approved!');loadRequests();loadUsers();fetchStats();}
    else toast('❌ '+(d.error||'Error'),'err');
  });
}
function rejectReq(id){
  if(!confirm('Reject this request?')) return;
  post({action:'reject_request',request_id:id}).then(d=>{
    if(d.success){toast('Request rejected','warn');loadRequests();}
    else toast('❌ '+(d.error||'Error'),'err');
  });
}

// Close modals on overlay click
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('open');}));

// ═══════════════════════════════════════════════════════════════
// INIT
// ═══════════════════════════════════════════════════════════════
fetchStatus();
fetchStats();
fetchNotifications();
fetchMonLogs();
fetchDashLogs();

setInterval(()=>{
  fetchStatus();
  fetchStats();
  fetchNotifications();
  fetchMonLogs();
  fetchDashLogs();
}, 5000);
</script>
</body>
</html>