<?php
// ESP32 Sensor Update Endpoint
// Called by: GET /esp32_update.php?tank_id=1&water=75&battery=85&signal=GOOD
include 'config.php';

$tank_id = (int)($_GET['tank_id'] ?? 1);
$water   = (int)($_GET['water']   ?? 0);
$battery = (int)($_GET['battery'] ?? 100);
$signal  = strtoupper(preg_replace('/[^A-Za-z_]/', '', $_GET['signal'] ?? 'GOOD'));
$status  = ($water < 20) ? 'LEAK' : 'SAFE';

if (!in_array($signal, ['GOOD', 'WEAK', 'NO_SIGNAL'])) $signal = 'GOOD';

// Update tank status
$conn->query("UPDATE tank_status SET
    water_level     = '$water',
    battery         = '$battery',
    signal_strength = '$signal',
    status          = '$status',
    last_updated    = NOW()
  WHERE tank_id = $tank_id");

// Log the reading
$conn->query("INSERT INTO leak_logs (tank_id, status, source) VALUES ($tank_id, '$status', 'ESP32')");

// Fetch tank info for notifications
$tank = $conn->query("SELECT * FROM tank_status WHERE tank_id=$tank_id LIMIT 1")->fetch_assoc();
$tname  = $conn->real_escape_string($tank['tank_name'] ?? 'Tank #'.$tank_id);
$tlabel = $conn->real_escape_string($tank['location_label'] ?? '');

// ── LEAK ALERT ──────────────────────────────────────────────
if ($water < 20) {
    $msg = "Leak Alert! Water level at {$water}%";
    $conn->query("INSERT INTO alerts (alert_type, message, tank_id) VALUES ('LEAK', '$msg', $tank_id)");

    $ntitle = $conn->real_escape_string("🚨 Water Tank Leak Detected — {$tank['tank_name']}");
    $nmsg   = $conn->real_escape_string(
        "ESP32 sensor at {$tank['tank_name']} ({$tank['location_label']}) " .
        "detected critically low water level ({$water}%). " .
        "Immediate inspection required."
    );
    $conn->query("INSERT INTO alert_notifications
        (tank_id, tank_name, location_label, alert_type, severity, title, message, water_level)
        VALUES ($tank_id, '$tname', '$tlabel', 'LEAK', 'critical', '$ntitle', '$nmsg', $water)");
}

// ── BATTERY WARNING ─────────────────────────────────────────
if ($battery < 20) {
    $ntitle = $conn->real_escape_string("🔋 Battery Critical — {$tank['tank_name']}");
    $nmsg   = $conn->real_escape_string(
        "Battery level is critically low ({$battery}%) on sensor at " .
        "{$tank['tank_name']} ({$tank['location_label']}). Please replace battery."
    );
    // Avoid duplicate battery alerts within 1 hour
    $recent = $conn->query(
        "SELECT notif_id FROM alert_notifications
         WHERE tank_id=$tank_id AND alert_type='BATTERY_LOW'
           AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
         LIMIT 1"
    )->num_rows;
    if (!$recent) {
        $conn->query("INSERT INTO alert_notifications
            (tank_id, tank_name, location_label, alert_type, severity, title, message)
            VALUES ($tank_id, '$tname', '$tlabel', 'BATTERY_LOW', 'warning', '$ntitle', '$nmsg')");
    }
}

// ── SIGNAL LOST ──────────────────────────────────────────────
if ($signal === 'NO_SIGNAL') {
    $ntitle = $conn->real_escape_string("📡 Signal Lost — {$tank['tank_name']}");
    $nmsg   = $conn->real_escape_string(
        "ESP32 at {$tank['tank_name']} ({$tank['location_label']}) " .
        "has lost signal. Device may be offline or out of range."
    );
    $recent = $conn->query(
        "SELECT notif_id FROM alert_notifications
         WHERE tank_id=$tank_id AND alert_type='SIGNAL_LOST'
           AND created_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
         LIMIT 1"
    )->num_rows;
    if (!$recent) {
        $conn->query("INSERT INTO alert_notifications
            (tank_id, tank_name, location_label, alert_type, severity, title, message)
            VALUES ($tank_id, '$tname', '$tlabel', 'SIGNAL_LOST', 'warning', '$ntitle', '$nmsg')");
    }
}

http_response_code(200);
echo json_encode([
    'ok'     => true,
    'tank_id'=> $tank_id,
    'status' => $status,
    'water'  => $water,
    'battery'=> $battery,
    'signal' => $signal
]);
?>