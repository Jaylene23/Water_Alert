<?php
require_once 'config.php';

if (isLoggedIn()) {
    $dest = ['admin'=>'admin.php','manager'=>'manager.php','user'=>'index.php'];
    header("Location: ".($dest[getRole()]?:'index.php')); exit;
}

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');

    if (empty($username) || empty($password) || empty($confirm)) {
        $error = 'All fields are required.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $chk = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $chk->bind_param("s", $username); $chk->execute(); $chk->store_result();
        if ($chk->num_rows > 0) { $error = 'Username already exists.'; $chk->close(); }
        else {
            $chk->close();
            $chk2 = $conn->prepare("SELECT request_id FROM account_requests WHERE username = ? AND status = 'pending'");
            $chk2->bind_param("s", $username); $chk2->execute(); $chk2->store_result();
            if ($chk2->num_rows > 0) { $error = 'A request for this username is already pending.'; $chk2->close(); }
            else {
                $chk2->close();
                $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost'=>10]);
                $stmt = $conn->prepare("INSERT INTO account_requests (username, password) VALUES (?, ?)");
                $stmt->bind_param("ss", $username, $hashed);
                if ($stmt->execute()) {
                    $success = 'Request submitted! An administrator will review your account shortly.';
                } else {
                    $error = 'Failed to submit request. Please try again.';
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WaterGuard — Create Account</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}

html, body {
  height: 100%;
  overflow: hidden;
}

body {
  font-family: 'Inter', sans-serif;
  display: flex;
  height: 100vh;
  background: #0f172a;
}

/* LEFT — fixed height, no scroll */
.split-left {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  background: linear-gradient(135deg,#0c4a6e 0%,#0369a1 50%,#0284c7 100%);
  padding: 40px 50px;
  position: relative;
  overflow: hidden;
}
.split-left::before{content:'';position:absolute;top:-80px;right:-80px;width:300px;height:300px;border-radius:50%;background:rgba(255,255,255,0.05);}
.split-left::after{content:'';position:absolute;bottom:-100px;left:-60px;width:380px;height:380px;border-radius:50%;background:rgba(255,255,255,0.04);}
.left-content{position:relative;z-index:1;color:#fff;text-align:center;}
.left-logo{width:76px;height:76px;background:rgba(255,255,255,0.15);border-radius:20px;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,0.2);}
.left-logo img{width:46px;height:auto;}
.left-brand{font-family:'Space Grotesk',sans-serif;font-size:2rem;font-weight:700;margin-bottom:8px;}
.left-brand span{color:#7dd3fc;}
.left-tagline{font-size:.88rem;opacity:.8;line-height:1.6;max-width:290px;margin:0 auto 28px;}
.steps{display:flex;flex-direction:column;gap:12px;text-align:left;}
.step{display:flex;align-items:flex-start;gap:12px;}
.step-num{width:28px;height:28px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;border:1px solid rgba(255,255,255,0.3);}
.step-text{font-size:.82rem;opacity:.85;padding-top:4px;line-height:1.5;}

/* RIGHT — fixed height, vertically centered, NO scroll */
.split-right {
  width: 480px;
  height: 100vh;
  display: flex;
  flex-direction: column;
  justify-content: center;    /* vertically center all content */
  padding: 24px 44px;
  background: #fff;
  overflow: hidden;           /* never scroll */
}

.form-header { margin-bottom: 16px; }
.form-header h2{font-family:'Space Grotesk',sans-serif;font-size:1.55rem;font-weight:700;color:#0f172a;margin-bottom:5px;}
.form-header p{color:#64748b;font-size:.83rem;line-height:1.5;}

.notice-box{background:#eff6ff;border:1.5px solid #bfdbfe;border-radius:9px;padding:10px 14px;margin-bottom:14px;font-size:.78rem;color:#1e40af;display:flex;gap:8px;align-items:flex-start;line-height:1.5;}

.form-group{margin-bottom:11px;}  /* tight gap between fields */
label{display:block;font-size:.72rem;font-weight:700;color:#374151;margin-bottom:5px;letter-spacing:.04em;text-transform:uppercase;}
input{width:100%;padding:9px 13px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;color:#0f172a;background:#f8fafc;outline:none;transition:all .2s;}
input:focus{border-color:#0284c7;background:#fff;box-shadow:0 0 0 3px rgba(2,132,199,0.1);}
input::placeholder{color:#94a3b8;}

/* Compact strength bar */
.password-strength{margin-top:5px;}
.strength-bar{height:3px;background:#e2e8f0;border-radius:3px;overflow:hidden;}
.strength-fill{height:100%;width:0%;transition:width .3s,background .3s;border-radius:3px;}
.strength-label{font-size:.66rem;color:#64748b;margin-top:3px;}
.req-list{display:flex;gap:10px;margin-top:4px;flex-wrap:wrap;}
.req{font-size:.65rem;color:#94a3b8;transition:color .2s;}
.req.met{color:#16a34a;}

.btn-submit{width:100%;padding:11px;background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;border:none;border-radius:9px;font-size:.93rem;font-weight:700;font-family:'Inter',sans-serif;cursor:pointer;transition:all .2s;box-shadow:0 4px 12px rgba(2,132,199,0.3);margin-top:4px;}
.btn-submit:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(2,132,199,0.4);}

.back-link{display:flex;align-items:center;justify-content:center;gap:5px;margin-top:12px;color:#64748b;font-size:.82rem;text-decoration:none;font-weight:500;}
.back-link:hover{color:#0284c7;}

.error-box{background:#fef2f2;border:1px solid #fecaca;border-radius:9px;padding:9px 14px;font-size:.8rem;color:#dc2626;margin-bottom:12px;display:flex;align-items:flex-start;gap:7px;}

.success-card{text-align:center;padding:28px 20px;background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:14px;}
.success-icon{font-size:2.6rem;margin-bottom:12px;}
.success-card h3{font-family:'Space Grotesk',sans-serif;font-size:1.2rem;color:#15803d;margin-bottom:8px;}
.success-card p{color:#166534;font-size:.82rem;line-height:1.6;}
.success-card .back-btn{display:inline-block;margin-top:16px;padding:9px 22px;background:#16a34a;color:#fff;border-radius:8px;text-decoration:none;font-weight:600;font-size:.82rem;}

@media(max-width:768px){
  html,body{overflow:auto;}
  .split-left{display:none;}
  .split-right{width:100%;height:auto;overflow-y:auto;padding:32px 22px;}
}
</style>
</head>
<body>

<div class="split-left">
  <div class="left-content">
    <div class="left-logo"><img src="WaterleakLG.png" alt="WaterGuard"></div>
    <div class="left-brand">Water<span>Guard</span></div>
    <p class="left-tagline">Join the WaterGuard monitoring network. Submit your request and get access after admin approval.</p>
    <div class="steps">
      <div class="step"><div class="step-num">1</div><div class="step-text">Fill in your desired username and a secure password below.</div></div>
      <div class="step"><div class="step-num">2</div><div class="step-text">Your request is sent to the system administrator for review.</div></div>
      <div class="step"><div class="step-num">3</div><div class="step-text">Once approved, you can log in with your credentials.</div></div>
    </div>
  </div>
</div>

<div class="split-right">
  <?php if ($success): ?>
  <div class="success-card">
    <div class="success-icon">🎉</div>
    <h3>Request Submitted!</h3>
    <p><?= htmlspecialchars($success) ?></p>
    <a href="login.php" class="back-btn">← Back to Login</a>
  </div>

  <?php else: ?>
  <div class="form-header">
    <h2>Create Account ✨</h2>
    <p>Request a <strong>User</strong> account. An admin will approve your access before you can log in.</p>
  </div>

  <div class="notice-box">
    ℹ️ <span>Only <strong>User</strong> accounts can be requested here. Manager and Admin accounts are created directly by the system administrator.</span>
  </div>

  <?php if ($error): ?>
  <div class="error-box">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" id="regForm">
    <div class="form-group">
      <label>Username</label>
      <input type="text" name="username" id="usernameInput" required autofocus
             placeholder="Choose a username (min 3 chars)" minlength="3"
             value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
    </div>

    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" id="passwordInput" required
             placeholder="Min 6 chars, 1 uppercase, 1 number">
      <div class="password-strength">
        <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
        <div class="strength-label" id="strengthLabel">Enter a password</div>
        <div class="req-list">
          <div class="req" id="req-len">○ 6+ chars</div>
          <div class="req" id="req-upper">○ Uppercase</div>
          <div class="req" id="req-num">○ Number</div>
        </div>
      </div>
    </div>

    <div class="form-group">
      <label>Confirm Password</label>
      <input type="password" name="confirm" id="confirmInput" required placeholder="Re-enter your password">
    </div>

    <button type="submit" class="btn-submit">Submit Account Request →</button>
  </form>

  <a href="login.php" class="back-link">← Back to Sign In</a>
  <?php endif; ?>
</div>

<script>
const pw=document.getElementById('passwordInput');
const sf=document.getElementById('strengthFill');
const sl=document.getElementById('strengthLabel');
const r1=document.getElementById('req-len');
const r2=document.getElementById('req-upper');
const r3=document.getElementById('req-num');
pw?.addEventListener('input',function(){
  const v=this.value;
  const l=v.length>=6,u=/[A-Z]/.test(v),n=/[0-9]/.test(v);
  r1.className='req'+(l?' met':''); r1.textContent=(l?'✓':'○')+' 6+ chars';
  r2.className='req'+(u?' met':''); r2.textContent=(u?'✓':'○')+' Uppercase';
  r3.className='req'+(n?' met':''); r3.textContent=(n?'✓':'○')+' Number';
  const s=[l,u,n].filter(Boolean).length;
  sf.style.width=(s/3*100)+'%';
  sf.style.background=['','#ef4444','#f59e0b','#22c55e'][s]||'';
  sl.textContent=['','Weak','Good','Strong'][s]||'';
});
</script>
</body>
</html>