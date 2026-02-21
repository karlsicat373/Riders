<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['account_type'] !== 'rider') {
    http_response_code(403);
    echo 'Unauthorized';
    exit();
}

$rider_id = (int)$_SESSION['user_id'];
$lat      = isset($_POST['latitude'])  ? floatval($_POST['latitude'])  : null;
$lng      = isset($_POST['longitude']) ? floatval($_POST['longitude']) : null;
$status   = isset($_POST['sos']) && $_POST['sos'] ? 'manual_request' : 'confirmed';

$stmt = $conn->prepare('INSERT INTO pings (rider_id, latitude, longitude, status) VALUES (?, ?, ?, ?)');
$stmt->bind_param('idds', $rider_id, $lat, $lng, $status);
$stmt->execute();

$upd = $conn->prepare('UPDATE rider_settings SET last_ping_time = NOW() WHERE rider_id = ?');
$upd->bind_param('i', $rider_id);
$upd->execute();

header('Location: /RIDERSAFE_Project/button_page.php');
exit();
