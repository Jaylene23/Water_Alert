<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header("Content-Type: application/json");
require_once __DIR__ . '/config.php';

function sendResponse($success, $data = [], $error = null) {
    $response = ['success' => $success];
    if ($success) {
        $response = array_merge($response, $data);
    } else {
        $response['error'] = $error ?? 'Unknown error';
    }
    echo json_encode($response);
    exit;
}

if (!isset($conn) || !$conn) sendResponse(false, [], 'Database connection not established');
if ($conn->connect_error) sendResponse(false, [], 'Database connection failed: ' . $conn->connect_error);
if (!function_exists('isLoggedIn')) sendResponse(false, [], 'Authentication functions not loaded');
if (!isLoggedIn()) sendResponse(false, [], 'Unauthenticated. Please login.');

$action = $_POST['action'] ?? '';
if (empty($action)) sendResponse(false, [], 'No action specified');

switch($action) {

    // ── TANK STATUS (single, for backward compat) ──────────────────────────────
    case 'get_status':
        if (function_exists('getTankStatus')) {
            $status = getTankStatus($conn);
            sendResponse(true, ['data' => $status]);
        } else {
            sendResponse(false, [], 'getTankStatus function not found');
        }
        break;

    // ── ALL TANKS (new) ────────────────────────────────────────────────────────
    case 'get_all_tanks':
        $result = $conn->query("SELECT * FROM tank_status ORDER BY tank_id ASC");
        if (!$result) sendResponse(false, [], 'Query failed: ' . $conn->error);
        $tanks = [];
        while ($row = $result->fetch_assoc()) $tanks[] = $row;
        sendResponse(true, ['tanks' => $tanks]);
        break;

    // ── SINGLE TANK DETAILS (new) ──────────────────────────────────────────────
    case 'get_tank':
        $tid = (int)($_POST['tank_id'] ?? 1);
        $result = $conn->query("SELECT * FROM tank_status WHERE tank_id = $tid LIMIT 1");
        if (!$result || $result->num_rows === 0) sendResponse(false, [], 'Tank not found');
        sendResponse(true, ['tank' => $result->fetch_assoc()]);
        break;

    // ── UPDATE TANK INFO (admin) ───────────────────────────────────────────────
    case 'update_tank_info':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $tid   = (int)($_POST['tank_id'] ?? 0);
        $name  = $conn->real_escape_string(trim($_POST['tank_name'] ?? ''));
        $label = $conn->real_escape_string(trim($_POST['location_label'] ?? ''));
        $addr  = $conn->real_escape_string(trim($_POST['address'] ?? ''));
        $lat   = (float)($_POST['latitude'] ?? 0);
        $lng   = (float)($_POST['longitude'] ?? 0);
        if (!$tid || !$name) sendResponse(false, [], 'Tank ID and name required');
        $conn->query("UPDATE tank_status SET tank_name='$name', location_label='$label', address='$addr', latitude=$lat, longitude=$lng WHERE tank_id=$tid");
        sendResponse(true);
        break;

    // ── ADD NEW TANK (admin) ───────────────────────────────────────────────────
    case 'add_tank':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $name  = $conn->real_escape_string(trim($_POST['tank_name'] ?? 'New Tank'));
        $label = $conn->real_escape_string(trim($_POST['location_label'] ?? ''));
        $addr  = $conn->real_escape_string(trim($_POST['address'] ?? ''));
        $lat   = (float)($_POST['latitude'] ?? 0);
        $lng   = (float)($_POST['longitude'] ?? 0);
        $conn->query("INSERT INTO tank_status (tank_name, location_label, address, latitude, longitude, water_level, status, valve_state, battery, signal_strength)
                      VALUES ('$name','$label','$addr',$lat,$lng,75,'SAFE','OPEN',100,'GOOD')");
        sendResponse(true, ['tank_id' => $conn->insert_id]);
        break;

    // ── DELETE TANK (admin) ────────────────────────────────────────────────────
    case 'delete_tank':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $tid = (int)($_POST['tank_id'] ?? 0);
        if (!$tid) sendResponse(false, [], 'Invalid tank ID');
        $conn->query("DELETE FROM tank_status WHERE tank_id = $tid");
        sendResponse(true);
        break;

    // ── LOGS ───────────────────────────────────────────────────────────────────
    case 'get_logs':
        $limit = (isUser()) ? 10 : 50;
        $tid_filter = '';
        if (!empty($_POST['tank_id'])) {
            $tid = (int)$_POST['tank_id'];
            $tid_filter = "WHERE tank_id = $tid";
        }
        $result = $conn->query("SELECT * FROM leak_logs $tid_filter ORDER BY created_at DESC LIMIT $limit");
        if (!$result) sendResponse(false, [], 'Query failed: ' . $conn->error);
        $logs = [];
        while ($row = $result->fetch_assoc()) $logs[] = $row;
        sendResponse(true, ['logs' => $logs]);
        break;

    case 'get_alerts':
        $result = $conn->query("SELECT * FROM alerts ORDER BY sent_at DESC LIMIT 20");
        if (!$result) sendResponse(false, [], 'Query failed: ' . $conn->error);
        $alerts = [];
        while ($row = $result->fetch_assoc()) $alerts[] = $row;
        sendResponse(true, ['alerts' => $alerts]);
        break;

    case 'get_user_logs':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 100;
        $result = $conn->query("SELECT ul.*, u.username
                                FROM user_logs ul
                                LEFT JOIN users u ON ul.user_id = u.user_id
                                ORDER BY ul.created_at DESC LIMIT $limit");
        if (!$result) sendResponse(false, [], 'Query failed: ' . $conn->error);
        $logs = [];
        while ($row = $result->fetch_assoc()) $logs[] = $row;
        sendResponse(true, ['logs' => $logs]);
        break;

    // ── ALERT NOTIFICATIONS (new) ──────────────────────────────────────────────
    case 'get_notifications':
        $only_unread = isset($_POST['unread_only']) && $_POST['unread_only'] === '1';
        $where = $only_unread ? "WHERE is_read = 0 AND is_resolved = 0" : "";
        $result = $conn->query("SELECT * FROM alert_notifications $where ORDER BY created_at DESC LIMIT 50");
        if (!$result) sendResponse(false, [], 'Query failed: ' . $conn->error);
        $notifs = [];
        while ($row = $result->fetch_assoc()) $notifs[] = $row;
        $unread_count = $conn->query("SELECT COUNT(*) as c FROM alert_notifications WHERE is_read=0 AND is_resolved=0")->fetch_assoc()['c'];
        sendResponse(true, ['notifications' => $notifs, 'unread_count' => (int)$unread_count]);
        break;

    case 'mark_notification_read':
        $nid = (int)($_POST['notif_id'] ?? 0);
        if ($nid) {
            $conn->query("UPDATE alert_notifications SET is_read=1 WHERE notif_id=$nid");
        } else {
            // Mark all as read
            $conn->query("UPDATE alert_notifications SET is_read=1");
        }
        sendResponse(true);
        break;

    case 'resolve_notification':
        if (!isAdmin() && !isManager()) sendResponse(false, [], 'Forbidden');
        $nid = (int)($_POST['notif_id'] ?? 0);
        if (!$nid) sendResponse(false, [], 'Invalid notification ID');
        $uid = (int)($_SESSION['uid'] ?? 0);
        $conn->query("UPDATE alert_notifications SET is_resolved=1, is_read=1, resolved_by=$uid, resolved_at=NOW() WHERE notif_id=$nid");
        sendResponse(true);
        break;

    case 'dismiss_all_notifications':
        $conn->query("UPDATE alert_notifications SET is_read=1, is_resolved=1");
        sendResponse(true);
        break;

    // ── SIMULATE LEAK (now creates notification) ───────────────────────────────
    case 'simulate_leak':
        if (!isManager()) sendResponse(false, [], 'Forbidden - Manager access required');
        $status = ($_POST['status'] ?? 'SAFE') === 'LEAK' ? 'LEAK' : 'SAFE';
        $tid    = (int)($_POST['tank_id'] ?? 1);
        $level  = ($status === 'LEAK') ? 10 : 75;

        $conn->query("INSERT INTO leak_logs (tank_id, status, source) VALUES ($tid, '$status', 'WEB_SIMULATION')");
        $conn->query("UPDATE tank_status SET water_level='$level', status='$status', last_updated=NOW() WHERE tank_id=$tid");

        if ($status === 'LEAK') {
            $msg = "Simulated Leak! Water level at {$level}%";
            $conn->query("INSERT INTO alerts (alert_type, message, tank_id) VALUES ('LEAK', '$msg', $tid)");

            // Get tank info for notification
            $tank = $conn->query("SELECT * FROM tank_status WHERE tank_id=$tid")->fetch_assoc();
            $tname = $conn->real_escape_string($tank['tank_name'] ?? 'Tank #'.$tid);
            $tlabel = $conn->real_escape_string($tank['location_label'] ?? '');
            $notif_title = $conn->real_escape_string("🚨 Water Tank Leak Detected — {$tank['tank_name']}");
            $notif_msg   = $conn->real_escape_string("Leak detected at {$tank['tank_name']} ({$tank['location_label']}). Water level critically low at {$level}%. Immediate action required.");

            $conn->query("INSERT INTO alert_notifications (tank_id, tank_name, location_label, alert_type, severity, title, message, water_level)
                          VALUES ($tid, '$tname', '$tlabel', 'LEAK', 'critical', '$notif_title', '$notif_msg', $level)");
        }
        sendResponse(true);
        break;

    // ── TOGGLE VALVE ──────────────────────────────────────────────────────────
    case 'toggle_valve':
        if (!isManager()) sendResponse(false, [], 'Forbidden - Manager access required');
        $current = $_POST['current'] ?? 'OPEN';
        $new     = ($current === 'OPEN') ? 'CLOSED' : 'OPEN';
        $tid     = (int)($_POST['tank_id'] ?? 1);
        $conn->query("UPDATE tank_status SET valve_state='$new', last_updated=NOW() WHERE tank_id=$tid");

        // Create info notification
        $tank = $conn->query("SELECT * FROM tank_status WHERE tank_id=$tid")->fetch_assoc();
        $tname  = $conn->real_escape_string($tank['tank_name'] ?? 'Tank #'.$tid);
        $tlabel = $conn->real_escape_string($tank['location_label'] ?? '');
        $vtitle = $conn->real_escape_string("Valve {$new} — {$tank['tank_name']}");
        $vmsg   = $conn->real_escape_string("Valve for {$tank['tank_name']} ({$tank['location_label']}) has been set to {$new}.");
        $conn->query("INSERT INTO alert_notifications (tank_id, tank_name, location_label, alert_type, severity, title, message)
                      VALUES ($tid, '$tname', '$tlabel', 'VALVE_CHANGE', 'info', '$vtitle', '$vmsg')");
        sendResponse(true, ['new' => $new]);
        break;

    // ── ESP32 SENSOR UPDATE (creates notifications automatically) ──────────────
    case 'esp32_update':
        $tid     = (int)($_POST['tank_id'] ?? 1);
        $water   = (int)($_POST['water']   ?? 0);
        $battery = (int)($_POST['battery'] ?? 100);
        $signal  = strtoupper(preg_replace('/[^A-Za-z_]/', '', $_POST['signal'] ?? 'GOOD'));
        $status  = ($water < 20) ? 'LEAK' : 'SAFE';
        if (!in_array($signal, ['GOOD','WEAK','NO_SIGNAL'])) $signal = 'GOOD';

        $conn->query("UPDATE tank_status SET water_level='$water', battery='$battery', signal_strength='$signal', status='$status', last_updated=NOW() WHERE tank_id=$tid");
        $conn->query("INSERT INTO leak_logs (tank_id, status, source) VALUES ($tid, '$status', 'ESP32')");

        $tank = $conn->query("SELECT * FROM tank_status WHERE tank_id=$tid")->fetch_assoc();
        $tname  = $conn->real_escape_string($tank['tank_name'] ?? 'Tank #'.$tid);
        $tlabel = $conn->real_escape_string($tank['location_label'] ?? '');

        if ($water < 20) {
            $msg = "Leak Alert! Water level at {$water}%";
            $conn->query("INSERT INTO alerts (alert_type, message, tank_id) VALUES ('LEAK', '$msg', $tid)");
            $ntitle = $conn->real_escape_string("🚨 Water Tank Leak Detected — {$tank['tank_name']}");
            $nmsg   = $conn->real_escape_string("ESP32 sensor detected critically low water level ({$water}%) at {$tank['tank_name']} located at {$tank['location_label']}. Check immediately.");
            $conn->query("INSERT INTO alert_notifications (tank_id, tank_name, location_label, alert_type, severity, title, message, water_level)
                          VALUES ($tid, '$tname', '$tlabel', 'LEAK', 'critical', '$ntitle', '$nmsg', $water)");
        }
        if ($battery < 20) {
            $ntitle = $conn->real_escape_string("🔋 Battery Critical — {$tank['tank_name']}");
            $nmsg   = $conn->real_escape_string("Battery level is critically low ({$battery}%) on {$tank['tank_name']} at {$tank['location_label']}. Replace battery soon.");
            $conn->query("INSERT INTO alert_notifications (tank_id, tank_name, location_label, alert_type, severity, title, message)
                          VALUES ($tid, '$tname', '$tlabel', 'BATTERY_LOW', 'warning', '$ntitle', '$nmsg')");
        }
        if ($signal === 'NO_SIGNAL') {
            $ntitle = $conn->real_escape_string("📡 Signal Lost — {$tank['tank_name']}");
            $nmsg   = $conn->real_escape_string("ESP32 at {$tank['tank_name']} ({$tank['location_label']}) has lost signal. Device may be offline or out of range.");
            $conn->query("INSERT INTO alert_notifications (tank_id, tank_name, location_label, alert_type, severity, title, message)
                          VALUES ($tid, '$tname', '$tlabel', 'SIGNAL_LOST', 'warning', '$ntitle', '$nmsg')");
        }
        sendResponse(true);
        break;

    // ── ACCOUNT REQUESTS ───────────────────────────────────────────────────────
    case 'get_account_requests':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden');
        $result = $conn->query("SELECT * FROM account_requests ORDER BY requested_at DESC");
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        sendResponse(true, ['requests' => $rows]);
        break;

    case 'approve_request':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden');
        $rid = (int)($_POST['request_id'] ?? 0);
        if (!$rid) sendResponse(false, [], 'Invalid request ID');
        $req = $conn->query("SELECT * FROM account_requests WHERE request_id=$rid AND status='pending'")->fetch_assoc();
        if (!$req) sendResponse(false, [], 'Request not found or already reviewed');
        $uname = $conn->real_escape_string($req['username']);
        $pass  = $conn->real_escape_string($req['password']);
        $conn->query("INSERT INTO users (username, password, role) VALUES ('$uname', '$pass', 'user')");
        $admin_id = (int)($_SESSION['uid'] ?? 0);
        $conn->query("UPDATE account_requests SET status='approved', reviewed_by=$admin_id, reviewed_at=NOW() WHERE request_id=$rid");
        sendResponse(true);
        break;

    case 'reject_request':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden');
        $rid = (int)($_POST['request_id'] ?? 0);
        if (!$rid) sendResponse(false, [], 'Invalid request ID');
        $admin_id = (int)($_SESSION['uid'] ?? 0);
        $conn->query("UPDATE account_requests SET status='rejected', reviewed_by=$admin_id, reviewed_at=NOW() WHERE request_id=$rid");
        sendResponse(true);
        break;

    // ── USER MANAGEMENT ────────────────────────────────────────────────────────
    case 'get_users':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $result = $conn->query("SELECT user_id, username, role, created_at FROM users ORDER BY user_id ASC");
        if (!$result) sendResponse(false, [], 'Query failed: ' . $conn->error);
        $users = [];
        while ($row = $result->fetch_assoc()) $users[] = $row;
        sendResponse(true, ['users' => $users]);
        break;

    case 'create_user':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $uname = trim($_POST['username'] ?? '');
        $pass  = trim($_POST['password'] ?? '');
        $role  = trim($_POST['new_role'] ?? 'user');
        if (empty($uname) || empty($pass)) sendResponse(false, [], 'Username and password required');
        if (strlen($pass) < 6) sendResponse(false, [], 'Password must be at least 6 characters');
        if (!in_array($role, ['admin','manager','user'])) sendResponse(false, [], 'Invalid role');
        $check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $check->bind_param("s", $uname); $check->execute(); $check->store_result();
        if ($check->num_rows > 0) { $check->close(); sendResponse(false, [], 'Username already exists'); }
        $check->close();
        $hashed = (strpos($pass, '$2y$') === 0 || strpos($pass, '$2a$') === 0) ? $pass : password_hash($pass, PASSWORD_BCRYPT, ['cost' => 10]);
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $uname, $hashed, $role);
        if ($stmt->execute()) sendResponse(true); else sendResponse(false, [], 'Insert failed: ' . $stmt->error);
        $stmt->close();
        break;

    case 'update_password':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $uid  = (int)($_POST['user_id'] ?? 0);
        $newP = trim($_POST['new_password'] ?? '');
        if ($uid <= 0) sendResponse(false, [], 'Invalid user ID');
        if (empty($newP) || strlen($newP) < 6) sendResponse(false, [], 'Password must be at least 6 characters');
        $hashed = (strpos($newP, '$2y$') === 0 || strpos($newP, '$2a$') === 0) ? $newP : password_hash($newP, PASSWORD_BCRYPT, ['cost' => 10]);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
        $stmt->bind_param("si", $hashed, $uid);
        if ($stmt->execute()) sendResponse(true); else sendResponse(false, [], 'Update failed: ' . $stmt->error);
        $stmt->close();
        break;

    case 'delete_user':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $uid = (int)($_POST['uid'] ?? 0);
        $currentUserId = null;
        if (isset($_SESSION['user_id'])) {
            $currentUserId = $_SESSION['user_id'];
        } else {
            $username = $_SESSION['user'] ?? '';
            if ($username) {
                $res = $conn->query("SELECT user_id FROM users WHERE username='" . $conn->real_escape_string($username) . "'");
                if ($res && $row = $res->fetch_assoc()) {
                    $currentUserId = $row['user_id'];
                    $_SESSION['user_id'] = $currentUserId;
                }
            }
        }
        if ($uid == 0 || $uid == $currentUserId) sendResponse(false, [], 'Cannot delete yourself');
        $adminCount  = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='admin'")->fetch_assoc()['c'];
        $targetRole  = $conn->query("SELECT role FROM users WHERE user_id=$uid")->fetch_assoc()['role'];
        if ($targetRole == 'admin' && $adminCount <= 1) sendResponse(false, [], 'Cannot delete the last admin user');
        if ($conn->query("DELETE FROM users WHERE user_id=$uid")) sendResponse(true);
        else sendResponse(false, [], 'Delete failed: ' . $conn->error);
        break;

    // ── STATS ─────────────────────────────────────────────────────────────────
    case 'get_stats':
        if (!isAdmin()) sendResponse(false, [], 'Forbidden - Admin access required');
        $total_logs   = $conn->query("SELECT COUNT(*) as c FROM leak_logs")->fetch_assoc()['c'] ?? 0;
        $total_leaks  = $conn->query("SELECT COUNT(*) as c FROM leak_logs WHERE status='LEAK'")->fetch_assoc()['c'] ?? 0;
        $total_alerts = $conn->query("SELECT COUNT(*) as c FROM alerts")->fetch_assoc()['c'] ?? 0;
        $total_users  = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'] ?? 0;
        $total_tanks  = $conn->query("SELECT COUNT(*) as c FROM tank_status")->fetch_assoc()['c'] ?? 0;
        sendResponse(true, ['stats' => compact('total_logs','total_leaks','total_alerts','total_users','total_tanks')]);
        break;

    default:
        sendResponse(false, [], 'Unknown action: ' . $action);
}
?>