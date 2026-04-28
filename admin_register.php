<?php
// No session_start() here - config.php already does it
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $dest = ['admin' => 'admin.php', 'manager' => 'manager.php', 'user' => 'index.php'];
    header("Location: " . ($dest[getRole()] ?? 'index.php'));
    exit;
}

// Check if there are any users in the database
$userCount = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $userCount = $result->fetch_assoc()['count'];
}

// If users already exist, redirect to login page
if ($userCount > 0) {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';
$redirect = false;

// Function to get device info
function getDeviceInfo() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Detect device type
    if (preg_match('/Mobile|Android|iPhone|iPad|iPod/i', $user_agent)) {
        $device_type = 'Mobile';
    } elseif (preg_match('/Tablet|iPad/i', $user_agent)) {
        $device_type = 'Tablet';
    } else {
        $device_type = 'Desktop';
    }
    
    // Detect browser
    if (strpos($user_agent, 'Chrome') !== false && strpos($user_agent, 'Edg') === false) {
        $browser = 'Chrome';
    } elseif (strpos($user_agent, 'Firefox') !== false) {
        $browser = 'Firefox';
    } elseif (strpos($user_agent, 'Safari') !== false && strpos($user_agent, 'Chrome') === false) {
        $browser = 'Safari';
    } elseif (strpos($user_agent, 'Edg') !== false) {
        $browser = 'Edge';
    } else {
        $browser = 'Unknown';
    }
    
    // Detect OS
    if (strpos($user_agent, 'Windows') !== false) {
        $os = 'Windows';
    } elseif (strpos($user_agent, 'Mac') !== false) {
        $os = 'Mac';
    } elseif (strpos($user_agent, 'Linux') !== false) {
        $os = 'Linux';
    } elseif (strpos($user_agent, 'Android') !== false) {
        $os = 'Android';
    } elseif (strpos($user_agent, 'iPhone') !== false || strpos($user_agent, 'iPad') !== false) {
        $os = 'iOS';
    } else {
        $os = 'Unknown';
    }
    
    return [
        'user_agent' => $user_agent,
        'device_type' => $device_type,
        'browser' => $browser,
        'os' => $os,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
    ];
}

// Function to hash password using PHP bcrypt
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = 'admin';
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number';
    } else {
        // Check if any user already exists (double-check)
        $checkCount = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
        if ($checkCount > 0) {
            $error = 'Admin already registered. Please login.';
        } else {
            // Check if username already exists
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'Username already exists';
            } else {
                // Hash the password using PHP bcrypt
                $hashedPassword = hashPassword($password);
                
                // Insert the admin user
                $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $username, $hashedPassword, $role);
                
                if ($stmt->execute()) {
                    $user_id = $conn->insert_id;
                    
                    // Log the registration - FIXED VERSION
                    $device_info = getDeviceInfo();
                    
                    // Use a simple INSERT query instead of prepared statement to avoid reference issues
                    $logQuery = "INSERT INTO user_logs (user_id, action, ip_address, user_agent, device_type, browser, os, details) 
                                 VALUES ($user_id, 'register', '{$device_info['ip_address']}', '{$device_info['user_agent']}', '{$device_info['device_type']}', '{$device_info['browser']}', '{$device_info['os']}', 'First admin user created: $username')";
                    $conn->query($logQuery);
                    
                    $success = 'Admin account created successfully! Redirecting to login...';
                    $redirect = true;
                } else {
                    $error = 'Failed to create admin: ' . $stmt->error;
                }
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WaterGuard — Admin Registration</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--surface:#1e293b;--border:#334155;--text:#f1f5f9;--muted:#94a3b8;--user:#3b82f6;--manager:#10b981;--admin:#8b5cf6;}

body {
  margin: 0;
  padding: 0;
  background: url('Waterbg.jpg') center/cover fixed no-repeat;
  color: var(--text);
  font-family: 'DM Sans', sans-serif;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  position: relative;
}

body::before {
  content: '';
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.6);
  pointer-events: none;
  z-index: 0;
}

.form-card {
  background: rgba(0, 0, 0, 0.8);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 24px;
  padding: 40px;
  width: 100%;
  max-width: 450px;
  position: relative;
  z-index: 1;
  box-shadow: 0 8px 32px rgba(0,0,0,0.4);
  text-align: center;
  animation: fadeIn 0.5s ease-out;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.logo {
  margin-bottom: 20px;
}

.logo img {
  max-width: 80px;
  height: auto;
  filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

.brand {
  font-family: 'Space Grotesk', sans-serif;
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 8px;
  color: white;
}

.brand span {
  color: #38bdf8;
}

.subtitle {
  color: rgba(255,255,255,0.7);
  font-size: .9rem;
  text-align: center;
  margin-bottom: 28px;
}

.warning-box {
  background: rgba(59, 130, 246, 0.15);
  border-left: 3px solid #3b82f6;
  border-radius: 8px;
  padding: 12px 16px;
  margin-bottom: 24px;
  text-align: left;
  font-size: 0.85rem;
  color: rgba(255,255,255,0.9);
}

.warning-box strong {
  color: #60a5fa;
  display: block;
  margin-bottom: 5px;
}

.warning-box p {
  margin: 0;
  line-height: 1.4;
}

label {
  display: block;
  font-size: .85rem;
  color: rgba(255,255,255,0.9);
  margin-bottom: 6px;
  font-weight: 600;
  text-align: left;
}

input {
  width: 100%;
  background: rgba(0, 0, 0, 0.6);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: white;
  padding: 12px 16px;
  border-radius: 10px;
  font-size: .95rem;
  margin-bottom: 20px;
  outline: none;
  font-family: inherit;
  transition: all 0.3s ease;
}

input:focus {
  border-color: #38bdf8;
  background: rgba(0, 0, 0, 0.8);
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
  transform: translateY(-1px);
}

input::placeholder {
  color: rgba(255,255,255,0.4);
}

.password-strength {
  margin-top: -15px;
  margin-bottom: 15px;
  font-size: 0.75rem;
  text-align: left;
}

.strength-bar {
  height: 3px;
  background: rgba(255,255,255,0.1);
  border-radius: 3px;
  margin-top: 5px;
  overflow: hidden;
}

.strength-fill {
  height: 100%;
  width: 0%;
  transition: width 0.3s ease, background 0.3s ease;
}

.btn-register {
  width: 100%;
  padding: 12px;
  border: none;
  border-radius: 10px;
  font-weight: 700;
  font-size: 1rem;
  cursor: pointer;
  transition: all 0.3s ease;
  font-family: inherit;
  background: linear-gradient(135deg, #3b82f6, #2563eb);
  color: #fff;
}

.btn-register:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
}

.error {
  background: rgba(239,68,68,.2);
  color: #fca5a5;
  border: 1px solid rgba(239,68,68,.3);
  border-radius: 10px;
  padding: 10px 14px;
  font-size: .85rem;
  margin-bottom: 20px;
  text-align: center;
  animation: shake 0.5s ease-out;
}

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

.success {
  background: rgba(34,197,94,.2);
  color: #86efac;
  border: 1px solid rgba(34,197,94,.3);
  border-radius: 10px;
  padding: 10px 14px;
  font-size: .85rem;
  margin-bottom: 20px;
  text-align: center;
}

.info-text {
  margin-top: 20px;
  font-size: 0.8rem;
  color: rgba(255,255,255,0.6);
}

.requirements {
  font-size: 0.7rem;
  color: rgba(255,255,255,0.5);
  text-align: left;
  margin-top: -10px;
  margin-bottom: 15px;
}

.requirements ul {
  margin: 5px 0 0 20px;
}

.requirements li {
  margin: 2px 0;
}

.requirement-met {
  color: #86efac;
}

.requirement-unmet {
  color: rgba(255,255,255,0.5);
}
</style>
</head>
<body>
<div class="form-card" id="formCard">
  <div class="logo">
    <img src="WaterleakLG.png" alt="WaterGuard Logo">
  </div>
  <div class="brand">Water<span>Guard</span></div>
  <p class="subtitle">Create First Admin Account</p>
  
  <div class="warning-box">
    <strong>🔐 First-Time Setup</strong>
    <p>No users found in the system. Please create the initial administrator account. This account will have full system access.</p>
  </div>
  
  <?php if ($error): ?>
    <div class="error">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  
  <?php if ($success): ?>
    <div class="success">✅ <?= htmlspecialchars($success) ?></div>
    <script>
        // Auto redirect to login page after 2 seconds
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 2000);
    </script>
  <?php endif; ?>
  
  <?php if (!$success): ?>
  <form method="POST" id="registerForm">
    <label>👤 Username</label>
    <input type="text" name="username" id="username" required autofocus placeholder="Enter admin username" minlength="3">
    
    <label>🔒 Password</label>
    <input type="password" name="password" id="password" required placeholder="Choose a strong password">
    <div class="password-strength">
      <div class="strength-bar">
        <div class="strength-fill" id="strengthFill"></div>
      </div>
      <div id="strengthText" style="margin-top: 4px;"></div>
    </div>
    
    <div class="requirements">
      <ul>
        <li id="req-length" class="requirement-unmet">✓ At least 6 characters</li>
        <li id="req-upper" class="requirement-unmet">✓ At least one uppercase letter</li>
        <li id="req-number" class="requirement-unmet">✓ At least one number</li>
      </ul>
    </div>
    
    <button type="submit" class="btn-register" id="registerBtn">
      Create Admin Account
    </button>
  </form>
  <?php endif; ?>
  
  <div class="info-text">
    ⚠️ This registration is only available when no users exist in the system.
  </div>
</div>

<script>
// Password strength checker (client-side only for UX, no hashing)
const passwordInput = document.getElementById('password');
if (passwordInput) {
    const strengthFill = document.getElementById('strengthFill');
    const strengthText = document.getElementById('strengthText');
    const reqLength = document.getElementById('req-length');
    const reqUpper = document.getElementById('req-upper');
    const reqNumber = document.getElementById('req-number');

    function checkPasswordStrength(password) {
        let strength = 0;
        const checks = {
            length: password.length >= 6,
            upper: /[A-Z]/.test(password),
            number: /[0-9]/.test(password)
        };
        
        // Update requirement indicators
        if (checks.length) {
            reqLength.className = 'requirement-met';
            strength++;
        } else {
            reqLength.className = 'requirement-unmet';
        }
        
        if (checks.upper) {
            reqUpper.className = 'requirement-met';
            strength++;
        } else {
            reqUpper.className = 'requirement-unmet';
        }
        
        if (checks.number) {
            reqNumber.className = 'requirement-met';
            strength++;
        } else {
            reqNumber.className = 'requirement-unmet';
        }
        
        // Update strength bar
        let width = (strength / 3) * 100;
        if (strengthFill) strengthFill.style.width = width + '%';
        
        if (strength === 0) {
            if (strengthFill) strengthFill.style.background = '#ef4444';
            if (strengthText) {
                strengthText.innerHTML = '❌ Very Weak';
                strengthText.style.color = '#fca5a5';
            }
        } else if (strength === 1) {
            if (strengthFill) strengthFill.style.background = '#f59e0b';
            if (strengthText) {
                strengthText.innerHTML = '⚠️ Weak';
                strengthText.style.color = '#fcd34d';
            }
        } else if (strength === 2) {
            if (strengthFill) strengthFill.style.background = '#3b82f6';
            if (strengthText) {
                strengthText.innerHTML = '👍 Good';
                strengthText.style.color = '#93c5fd';
            }
        } else {
            if (strengthFill) strengthFill.style.background = '#22c55e';
            if (strengthText) {
                strengthText.innerHTML = '✅ Strong';
                strengthText.style.color = '#86efac';
            }
        }
        
        return strength === 3;
    }

    passwordInput.addEventListener('input', function() {
        checkPasswordStrength(this.value);
    });
}
</script>
</body>
</html>