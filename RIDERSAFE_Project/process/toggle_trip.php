<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['account_type'] !== 'rider') {
    http_response_code(403);
    echo 'Unauthorized';
    exit();
}

$rider_id = (int)$_SESSION['user_id'];
$active   = isset($_POST['active']) ? (int)$_POST['active'] : 0;

$stmt = $conn->prepare('UPDATE rider_settings SET system_active = ? WHERE rider_id = ?');
$stmt->bind_param('ii', $active, $rider_id);
$stmt->execute();

echo 'ok';
