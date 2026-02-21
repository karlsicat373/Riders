<?php
require_once __DIR__ . '/config/session.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /RIDERSAFE_Project/landing.php');
} elseif ($_SESSION['account_type'] === 'rider') {
    header('Location: /RIDERSAFE_Project/rider_home.php');
} else {
    header('Location: /RIDERSAFE_Project/contact_home.php');
}
exit();
