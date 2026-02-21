<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /RIDERSAFE_Project/login.php'); exit();
}
if ($_SESSION['account_type'] !== 'rider') {
    header('Location: /RIDERSAFE_Project/contact_home.php'); exit();
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare('SELECT fullname FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$firstname = explode(' ', $user['fullname'])[0];

$rs = $conn->prepare('SELECT system_active, last_ping_time, ping_interval FROM rider_settings WHERE rider_id = ?');
$rs->bind_param('i', $user_id); $rs->execute();
$settings = $rs->get_result()->fetch_assoc();
$trip_active = $settings ? (int)$settings['system_active'] : 0;
$last_ping   = ($settings && $settings['last_ping_time']) ? date('M d, Y – g:i A', strtotime($settings['last_ping_time'])) : 'No ping yet';

$ps = $conn->prepare('SELECT status FROM pings WHERE rider_id = ? ORDER BY created_at DESC LIMIT 1');
$ps->bind_param('i', $user_id); $ps->execute();
$lpr = $ps->get_result()->fetch_assoc();
$ping_status = $lpr ? ucfirst($lpr['status']) : 'None';

$tc = $conn->prepare('SELECT u.fullname, u.email FROM contact_links cl JOIN users u ON u.id = cl.contact_id WHERE cl.rider_id = ? AND cl.status = \'accepted\' LIMIT 5');
$tc->bind_param('i', $user_id); $tc->execute();
$contacts = $tc->get_result()->fetch_all(MYSQLI_ASSOC);

$nq = $conn->prepare('SELECT type, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$nq->bind_param('i', $user_id); $nq->execute();
$notifications = $nq->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="page-body">
<div class="dashboard">

    <div class="welcome-banner rider-banner" data-emoji="🏍️">
        <div>
            <p class="welcome-label">🏍️ Rider Dashboard</p>
            <h1>Hey, <?php echo htmlspecialchars($firstname); ?>! 👋</h1>
            <p>Stay safe out there. Your contacts are watching over you.</p>
        </div>
        <div class="trip-badge <?php echo $trip_active ? 'active' : ''; ?>">
            <?php echo $trip_active ? '🟢 Trip Active' : '⚪ No Active Trip'; ?>
        </div>
    </div>

    <p style="font-family:'Syne',sans-serif;font-size:17px;font-weight:800;margin-bottom:14px;">Quick Actions</p>
    <div class="actions-grid">
        <a href="/RIDERSAFE_Project/rider_page.php"  class="action-card a-orange"><span class="a-icon">🏍️</span>Rider Console</a>
        <a href="/RIDERSAFE_Project/button_page.php" class="action-card a-green"><span class="a-icon">✅</span>Safety Button</a>
        <a href="/RIDERSAFE_Project/rider_page.php"  class="action-card a-red"><span class="a-icon">🚨</span>SOS Alert</a>
        <a href="/RIDERSAFE_Project/profile.php"     class="action-card a-blue"><span class="a-icon">⚙️</span>My Profile</a>
    </div>

    <div class="bottom-grid">
        <div class="card">
            <div class="card-header"><span class="card-title">Safety Status</span><span style="font-size:20px;">🛡️</span></div>
            <div class="status-row">
                <span class="status-key">Status</span>
                <span class="badge <?php echo $ping_status==='Confirmed'?'badge-safe':($ping_status==='Missed'?'badge-missed':'badge-none'); ?>">
                    <?php echo $ping_status === 'None' ? 'No Data' : htmlspecialchars($ping_status); ?>
                </span>
            </div>
            <div class="status-row"><span class="status-key">Last Ping</span><span class="status-val"><?php echo htmlspecialchars($last_ping); ?></span></div>
            <div class="status-row">
                <span class="status-key">Trip</span>
                <span class="badge <?php echo $trip_active ? 'badge-active' : 'badge-none'; ?>"><?php echo $trip_active ? 'Active' : 'Inactive'; ?></span>
            </div>
            <div class="status-row"><span class="status-key">Check-in Every</span><span class="status-val"><?php echo $settings ? $settings['ping_interval'] : 30; ?> mins</span></div>
        </div>

        <div class="card">
            <div class="card-header">
                <span class="card-title">Trusted Contacts</span>
                <?php if (count($contacts) > 0): ?><a href="/RIDERSAFE_Project/rider_page.php" class="card-link">Manage →</a><?php endif; ?>
            </div>
            <?php if (count($contacts) > 0): ?>
                <?php foreach ($contacts as $c): ?>
                <div class="contact-item">
                    <div class="contact-avatar"><?php echo strtoupper(substr($c['fullname'], 0, 1)); ?></div>
                    <div><div class="contact-name"><?php echo htmlspecialchars($c['fullname']); ?></div><div class="contact-email"><?php echo htmlspecialchars($c['email']); ?></div></div>
                    <span class="contact-linked">✓ Linked</span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><span>👥</span>No trusted contacts yet.<br><a href="/RIDERSAFE_Project/rider_page.php" style="color:var(--orange);font-weight:700;">Add one now →</a></div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><span class="card-title">Recent Activity</span><span style="font-size:18px;">🔔</span></div>
            <?php if (count($notifications) > 0): ?>
                <?php foreach ($notifications as $n): ?>
                <div class="notif-item">
                    <div class="notif-dot <?php echo $n['is_read'] ? 'read' : ''; ?>"></div>
                    <div><div class="notif-msg"><?php echo htmlspecialchars($n['message']); ?></div><div class="notif-time"><?php echo date('M d, g:i A', strtotime($n['created_at'])); ?></div></div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><span>🔔</span>No recent activity yet.</div>
            <?php endif; ?>
        </div>
    </div>

</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
