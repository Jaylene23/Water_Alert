<?php
include 'config.php';

if (isLoggedIn()) {
    $dest = ['admin' => 'admin.php', 'manager' => 'manager.php', 'user' => 'index.php'];
    header("Location: " . ($dest[getRole()] ?? 'index.php'));
    exit;
}

$userCount = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $userCount = $result->fetch_assoc()['count'];
}

if ($userCount == 0) {
    header("Location: admin_register.php");
    exit;
}

$error         = '';
$selected_role = $_POST['role'] ?? 'user';

function getDeviceInfo() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (preg_match('/Mobile|Android|iPhone|iPad|iPod/i', $user_agent)) $device_type = 'Mobile';
    elseif (preg_match('/Tablet|iPad/i', $user_agent)) $device_type = 'Tablet';
    else $device_type = 'Desktop';
    if (strpos($user_agent, 'Chrome') !== false && strpos($user_agent, 'Edg') === false) $browser = 'Chrome';
    elseif (strpos($user_agent, 'Firefox') !== false) $browser = 'Firefox';
    elseif (strpos($user_agent, 'Safari') !== false && strpos($user_agent, 'Chrome') === false) $browser = 'Safari';
    elseif (strpos($user_agent, 'Edg') !== false) $browser = 'Edge';
    else $browser = 'Unknown';
    if (strpos($user_agent, 'Windows') !== false) $os = 'Windows';
    elseif (strpos($user_agent, 'Mac') !== false) $os = 'Mac';
    elseif (strpos($user_agent, 'Linux') !== false) $os = 'Linux';
    elseif (strpos($user_agent, 'Android') !== false) $os = 'Android';
    elseif (strpos($user_agent, 'iPhone') !== false || strpos($user_agent, 'iPad') !== false) $os = 'iOS';
    else $os = 'Unknown';
    return ['user_agent'=>$user_agent,'device_type'=>$device_type,'browser'=>$browser,'os'=>$os,'ip_address'=>$_SERVER['REMOTE_ADDR']??'0.0.0.0'];
}

function logUserAction($conn, $user_id, $action, $details = null) {
    $device_info = getDeviceInfo();
    $ip = $conn->real_escape_string($device_info['ip_address']);
    $ua = $conn->real_escape_string($device_info['user_agent']);
    $device = $conn->real_escape_string($device_info['device_type']);
    $browser = $conn->real_escape_string($device_info['browser']);
    $os = $conn->real_escape_string($device_info['os']);
    $details = $conn->real_escape_string($details ?? '');
    $user_id_value = ($user_id === null) ? 'NULL' : (int)$user_id;
    $conn->query("INSERT INTO user_logs (user_id, action, ip_address, user_agent, device_type, browser, os, details) VALUES ($user_id_value, '$action', '$ip', '$ua', '$device', '$browser', '$os', '$details')");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uname = trim($_POST['username'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    $role  = trim($_POST['role'] ?? '');
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND role = ?");
    $stmt->bind_param("ss", $uname, $role);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user) {
        $user_id_field = isset($user['user_id']) ? 'user_id' : 'id';
        $user_id = $user[$user_id_field];
        if (password_verify($pass, $user['password'])) {
            $_SESSION['user'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['uid']  = $user_id;
            $device_info = getDeviceInfo();
            logUserAction($conn, $user_id, 'login', "Successful login from {$device_info['device_type']} using {$device_info['browser']} on {$device_info['os']}");
            $dest = ['admin' => 'admin.php', 'manager' => 'manager.php', 'user' => 'index.php'];
            header("Location: " . ($dest[$user['role']] ?? 'index.php'));
            exit;
        } else {
            $error = "Incorrect password.";
            logUserAction($conn, $user_id, 'failed_login', "Incorrect password for username: {$uname}");
        }
    } else {
        $error = "No account found for that username and role.";
        $device_info = getDeviceInfo();
        $ip = $conn->real_escape_string($device_info['ip_address']);
        $ua = $conn->real_escape_string($device_info['user_agent']);
        $device = $conn->real_escape_string($device_info['device_type']);
        $browser = $conn->real_escape_string($device_info['browser']);
        $os = $conn->real_escape_string($device_info['os']);
        $details = $conn->real_escape_string("No account found for username: {$uname} with role: {$role}");
        $conn->query("INSERT INTO user_logs (user_id, action, ip_address, user_agent, device_type, browser, os, details) VALUES (NULL, 'failed_login', '$ip', '$ua', '$device', '$browser', '$os', '$details')");
    }
}

$roles = ['user' => 'User', 'manager' => 'Manager', 'admin' => 'Admin'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WaterGuard — Sign In</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}

html, body {
  height: 100%;
  overflow: hidden; /* prevent scroll */
}

body {
  background: url('Waterbg.jpg') center/cover no-repeat;
  color: #f1f5f9;
  font-family: 'DM Sans', sans-serif;
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
}

body::before {
  content: '';
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.52);
  pointer-events: none;
}

.form-card {
  background: rgba(0,0,0,0.78);
  backdrop-filter: blur(14px);
  border: 1px solid rgba(255,255,255,0.18);
  border-radius: 18px;
  padding: 28px 30px 22px;   /* tighter padding */
  width: 100%;
  max-width: 390px;
  position: relative;
  z-index: 1;
  box-shadow: 0 8px 32px rgba(0,0,0,0.35);
  text-align: center;
}

.logo { margin-bottom: 10px; }
.logo img { max-width: 60px; height: auto; filter: drop-shadow(0 3px 6px rgba(0,0,0,0.3)); }

.brand {
  font-family: 'Space Grotesk', sans-serif;
  font-size: 1.6rem;
  font-weight: 700;
  margin-bottom: 4px;
  color: white;
}
.brand span { color: #38bdf8; }

.subtitle {
  color: rgba(255,255,255,0.65);
  font-size: .82rem;
  margin-bottom: 18px;
}

label {
  display: block;
  font-size: .78rem;
  color: rgba(255,255,255,0.85);
  margin-bottom: 5px;
  font-weight: 500;
  text-align: left;
}

input, select {
  width: 100%;
  background: rgba(0,0,0,0.55);
  border: 1px solid rgba(255,255,255,0.18);
  color: white;
  padding: 9px 13px;        /* smaller padding */
  border-radius: 8px;
  font-size: .9rem;
  margin-bottom: 12px;      /* tighter gap */
  outline: none;
  font-family: inherit;
  cursor: pointer;
  transition: border-color .2s, box-shadow .2s;
}
select option { background: #1e293b; color: white; }
input:focus, select:focus {
  border-color: #38bdf8;
  background: rgba(0,0,0,0.75);
  box-shadow: 0 0 0 2px rgba(56,189,248,0.2);
}
input::placeholder { color: rgba(255,255,255,0.45); }

.btn-login {
  width: 100%;
  padding: 10px;
  border: none;
  border-radius: 8px;
  font-weight: 700;
  font-size: .93rem;
  cursor: pointer;
  transition: all .2s;
  font-family: inherit;
  background: #3b82f6;
  color: #fff;
  margin-bottom: 0;
}
.btn-login:hover {
  opacity: .88;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(59,130,246,0.35);
}

.error {
  background: rgba(239,68,68,.2);
  color: #fca5a5;
  border: 1px solid rgba(239,68,68,.3);
  border-radius: 8px;
  padding: 8px 12px;
  font-size: .82rem;
  margin-bottom: 12px;
  text-align: center;
}

.divider {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 14px 0 12px;
  color: rgba(255,255,255,0.3);
  font-size: .72rem;
  letter-spacing: .05em;
}
.divider::before, .divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: rgba(255,255,255,0.13);
}

.btn-create {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  width: 100%;
  padding: 10px;
  border: 1.5px solid rgba(255,255,255,0.18);
  border-radius: 8px;
  font-weight: 600;
  font-size: .85rem;
  cursor: pointer;
  transition: all .2s;
  font-family: inherit;
  background: rgba(255,255,255,0.05);
  color: rgba(255,255,255,0.82);
  text-decoration: none;
}
.btn-create:hover {
  background: rgba(255,255,255,0.11);
  border-color: rgba(255,255,255,0.35);
  color: #fff;
  transform: translateY(-1px);
}

.login-note {
  margin-top: 10px;
  font-size: .68rem;
  color: rgba(255,255,255,0.32);
  line-height: 1.5;
}
</style>
</head>
<body>
<div class="form-card">
  <div class="logo">
    <img src="WaterleakLG.png" alt="WaterGuard Logo">
  </div>
  <div class="brand">Water<span>Guard</span></div>
  <p class="subtitle">Select your role to sign in</p>

  <?php if ($error): ?>
    <div class="error">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <label>Role</label>
    <select name="role" required>
      <?php foreach ($roles as $key => $label): ?>
        <option value="<?= $key ?>" <?= $selected_role === $key ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>

    <label>Username</label>
    <input type="text" name="username" required autofocus placeholder="Enter username"
           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">

    <label>Password</label>
    <input type="password" name="password" required placeholder="••••••••">

    <button type="submit" class="btn-login">Sign In</button>
  </form>

  <div class="divider">don't have an account?</div>
  <a href="create_account.php" class="btn-create">✨ Create a New Account</a>
  <p class="login-note">ℹ️ New accounts are reviewed by an administrator before access is granted.</p>
</div>
</body>
</html>