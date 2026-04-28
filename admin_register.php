<?php
session_start();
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

// Handle registration via POST (for the API call)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? ''); // This is already bcrypt hashed from client
    $role = 'admin'; // First user is always admin
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'error' => 'Username and password are required']);
        exit;
    }
    
    if (strlen($username) < 3) {
        echo json_encode(['success' => false, 'error' => 'Username must be at least 3 characters']);
        exit;
    }
    
    // Check if any user already exists (double-check)
    $checkCount = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    if ($checkCount > 0) {
        echo json_encode(['success' => false, 'error' => 'Admin already registered. Please login.']);
        exit;
    }
    
    // Check if username already exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Username already exists']);
        exit;
    }
    $stmt->close();
    
    // Insert the admin user with the already-hashed password (from bcryptjs)
    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $password, $role);
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // Log the registration
        $device_info = getDeviceInfo();
        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, action, ip_address, user_agent, device_type, browser, os, details) VALUES (?, 'register', ?, ?, ?, ?, ?, ?)");
        $logStmt->bind_param("issssss", $user_id, $device_info['ip_address'], $device_info['user_agent'], $device_info['device_type'], $device_info['browser'], $device_info['os'], "First admin user created: $username");
        $logStmt->execute();
        $logStmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Admin account created successfully!']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to create admin: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WaterGuard — Admin Registration</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<!-- bcryptjs for client-side password hashing -->
<script src="https://cdn.jsdelivr.net/npm/bcryptjs@2.4.3/dist/bcrypt.min.js"></script>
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

/* Light overlay for text readability */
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
  position: relative;
  overflow: hidden;
}

.btn-register:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
}

.btn-register:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.btn-register .spinner {
  display: inline-block;
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
  margin-right: 8px;
  vertical-align: middle;
}

@keyframes spin {
  to { transform: rotate(360deg); }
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

.info-text a {
  color: #60a5fa;
  text-decoration: none;
}

.info-text a:hover {
  text-decoration: underline;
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
<div class="form-card">
  <div class="logo">
    <img src="WaterleakLG.png" alt="WaterGuard Logo">
  </div>
  <div class="brand">Water<span>Guard</span></div>
  <p class="subtitle">Create First Admin Account</p>
  
  <div class="warning-box">
    <strong>🔐 First-Time Setup</strong>
    <p>No users found in the system. Please create the initial administrator account. This account will have full system access.</p>
  </div>
  
  <div id="error-message" style="display:none;" class="error"></div>
  <div id="success-message" style="display:none;" class="success"></div>
  
  <form id="registerForm">
    <label>👤 Username</label>
    <input type="text" id="username" required autofocus placeholder="Enter admin username" minlength="3">
    
    <label>🔒 Password</label>
    <input type="password" id="password" required placeholder="Choose a strong password">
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
  
  <div class="info-text">
    ⚠️ This registration is only available when no users exist in the system.
  </div>
</div>

<script>
// Password strength checker
const passwordInput = document.getElementById('password');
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
    strengthFill.style.width = width + '%';
    
    if (strength === 0) {
        strengthFill.style.background = '#ef4444';
        strengthText.innerHTML = '❌ Very Weak';
        strengthText.style.color = '#fca5a5';
    } else if (strength === 1) {
        strengthFill.style.background = '#f59e0b';
        strengthText.innerHTML = '⚠️ Weak';
        strengthText.style.color = '#fcd34d';
    } else if (strength === 2) {
        strengthFill.style.background = '#3b82f6';
        strengthText.innerHTML = '👍 Good';
        strengthText.style.color = '#93c5fd';
    } else {
        strengthFill.style.background = '#22c55e';
        strengthText.innerHTML = '✅ Strong';
        strengthText.style.color = '#86efac';
    }
    
    return strength === 3;
}

passwordInput.addEventListener('input', function() {
    checkPasswordStrength(this.value);
});

// Handle form submission
document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    const registerBtn = document.getElementById('registerBtn');
    const errorDiv = document.getElementById('error-message');
    const successDiv = document.getElementById('success-message');
    
    // Hide previous messages
    errorDiv.style.display = 'none';
    successDiv.style.display = 'none';
    
    // Validate
    if (username.length < 3) {
        showError('Username must be at least 3 characters');
        return;
    }
    
    if (password.length < 6) {
        showError('Password must be at least 6 characters');
        return;
    }
    
    // Check password strength
    if (!checkPasswordStrength(password)) {
        showError('Please meet all password requirements');
        return;
    }
    
    // Disable button and show loading state
    registerBtn.disabled = true;
    const originalText = registerBtn.innerHTML;
    registerBtn.innerHTML = '<span class="spinner"></span> Creating Admin Account...';
    
    try {
        // Hash the password using bcryptjs (client-side)
        const salt = bcrypt.genSaltSync(10);
        const hashedPassword = bcrypt.hashSync(password, salt);
        
        // Send to server
        const formData = new URLSearchParams();
        formData.append('username', username);
        formData.append('password', hashedPassword);
        
        const response = await fetch('admin_register.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Show success message
            successDiv.textContent = '✅ ' + data.message + ' Redirecting to login...';
            successDiv.style.display = 'block';
            
            // Redirect to login page after 2 seconds
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 2000);
        } else {
            showError(data.error || 'Registration failed');
            registerBtn.disabled = false;
            registerBtn.innerHTML = originalText;
        }
    } catch (error) {
        console.error('Error:', error);
        showError('An error occurred. Please try again.');
        registerBtn.disabled = false;
        registerBtn.innerHTML = originalText;
    }
});

function showError(message) {
    const errorDiv = document.getElementById('error-message');
    errorDiv.textContent = '⚠️ ' + message;
    errorDiv.style.display = 'block';
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        errorDiv.style.display = 'none';
    }, 5000);
}
</script>
</body>
</html>