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
$msg = '';

// Add contact by email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_email'])) {
    $cemail = trim($_POST['contact_email']);
    $cq = $conn->prepare('SELECT id, fullname, account_type FROM users WHERE email = ? AND id != ?');
    $cq->bind_param('si', $cemail, $user_id); $cq->execute();
    $cuser = $cq->get_result()->fetch_assoc();
    if (!$cuser) {
        $msg = ['type' => 'error', 'text' => 'No user found with that email address.'];
    } elseif ($cuser['account_type'] !== 'contact') {
        $msg = ['type' => 'error', 'text' => 'That user is not registered as a Contact account.'];
    } else {
        $ck = $conn->prepare('SELECT id FROM contact_links WHERE rider_id = ? AND contact_id = ?');
        $ck->bind_param('ii', $user_id, $cuser['id']); $ck->execute(); $ck->store_result();
        if ($ck->num_rows > 0) {
            $msg = ['type' => 'warn', 'text' => htmlspecialchars($cuser['fullname']) . ' is already linked.'];
        } else {
            $ins = $conn->prepare('INSERT INTO contact_links (rider_id, contact_id, status) VALUES (?, ?, \'accepted\')');
            $ins->bind_param('ii', $user_id, $cuser['id']); $ins->execute();
            $msg = ['type' => 'success', 'text' => '✅ ' . htmlspecialchars($cuser['fullname']) . ' added as trusted contact!'];
        }
    }
}

// Remove contact
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_contact_id'])) {
    $rid = (int)$_POST['remove_contact_id'];
    $del = $conn->prepare('DELETE FROM contact_links WHERE rider_id = ? AND contact_id = ?');
    $del->bind_param('ii', $user_id, $rid); $del->execute();
    $msg = ['type' => 'success', 'text' => 'Contact removed.'];
}

$stmt = $conn->prepare('SELECT fullname FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$rider_name = htmlspecialchars($user['fullname']);

$rs = $conn->prepare('SELECT system_active, ping_interval, last_ping_time FROM rider_settings WHERE rider_id = ?');
$rs->bind_param('i', $user_id); $rs->execute();
$settings = $rs->get_result()->fetch_assoc();
$trip_active = $settings ? (int)$settings['system_active'] : 0;

$tc = $conn->prepare('SELECT u.id, u.fullname, u.email FROM contact_links cl JOIN users u ON u.id = cl.contact_id WHERE cl.rider_id = ? AND cl.status = \'accepted\'');
$tc->bind_param('i', $user_id); $tc->execute();
$contacts = $tc->get_result()->fetch_all(MYSQLI_ASSOC);

$pq = $conn->prepare('SELECT status, latitude, longitude, created_at FROM pings WHERE rider_id = ? ORDER BY created_at DESC LIMIT 5');
$pq->bind_param('i', $user_id); $pq->execute();
$recent_pings = $pq->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="rider-console">
<div class="container" style="padding-top:36px;padding-bottom:60px;">

    <div class="profile-box">
        <div class="info">
            <span class="mode-label">RIDER MODE</span>
            <h2>Welcome, <?php echo $rider_name; ?></h2>
            <p>Active on RiderSafe safety network</p>
        </div>
        <div class="status-container">
            <p class="status-label">Safety Status</p>
            <span class="status-badge <?php echo $trip_active ? 'active-trip' : 'safe'; ?>" id="statusBadge">
                <?php echo $trip_active ? 'ON TRIP' : 'READY TO RIDE'; ?>
            </span>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">

        <!-- SOS -->
        <div class="dash-card emergency-card">
            <div class="card-icon">🚨</div>
            <h3>Emergency Alert</h3>
            <p>Triggering this will immediately notify all your trusted contacts with your current GPS location.</p>
            <button class="btn btn-sos full" style="margin-top:18px;" onclick="triggerSOS()">ACTIVATE SOS</button>
            <p class="button-note">Press only in real emergencies</p>
        </div>

        <!-- TRIP -->
        <div class="dash-card">
            <div class="card-icon">🏍️</div>
            <h3>Trip Controller</h3>
            <p>Start your trip to begin automated safety check-ins every <?php echo $settings ? $settings['ping_interval'] : 30; ?> minutes.</p>
            <button class="btn btn-teal full" style="margin-top:18px;" id="tripBtn" onclick="toggleTrip()">
                <?php echo $trip_active ? 'END TRIP' : 'START TRIP'; ?>
            </button>
            <div class="map-placeholder" id="tripStatus">
                <?php echo $trip_active ? '🟢 Trip active. Contacts are being updated.' : '⚪ No active trip. Contacts are not being tracked.'; ?>
            </div>
            <?php if ($settings && $settings['last_ping_time']): ?>
            <p style="font-size:12px;color:rgba(255,255,255,0.3);margin-top:10px;text-align:center;">Last ping: <?php echo date('M d, g:i A', strtotime($settings['last_ping_time'])); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:20px;margin-bottom:20px;">

        <!-- CONTACTS -->
        <div class="dash-card">
            <div class="card-icon">👥</div>
            <h3>Trusted Contacts</h3>
            <p style="margin-bottom:16px;">These people receive your safety pings and SOS alerts.</p>

            <div style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.09);border-radius:12px;padding:16px;margin-bottom:16px;">
                <p style="font-size:13px;font-weight:700;color:rgba(255,255,255,0.65);margin-bottom:10px;">➕ Add Contact by Email</p>
                <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <input type="email" name="contact_email" required placeholder="contact@email.com"
                        style="flex:1;min-width:160px;padding:10px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.07);color:white;font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;outline:none;">
                    <button type="submit" class="btn btn-teal" style="padding:10px 16px;">Add</button>
                </form>
                <?php if ($msg): ?>
                <p style="font-size:12px;font-weight:700;margin-top:10px;padding:8px 12px;border-radius:8px;
                    <?php if($msg['type']==='success') echo 'background:rgba(46,204,138,0.15);color:var(--green);border:1px solid rgba(46,204,138,0.25);';
                          elseif($msg['type']==='error') echo 'background:rgba(224,82,82,0.15);color:var(--red);border:1px solid rgba(224,82,82,0.25);';
                          else echo 'background:rgba(245,166,35,0.15);color:var(--orange);border:1px solid rgba(245,166,35,0.25);'; ?>">
                    <?php echo $msg['text']; ?>
                </p>
                <?php endif; ?>
                <p style="font-size:11px;color:rgba(255,255,255,0.25);margin-top:8px;">The person must have a Contact account.</p>
            </div>

            <?php if (count($contacts) > 0): ?>
                <?php foreach ($contacts as $c): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.07);">
                    <div class="contact-avatar"><?php echo strtoupper(substr($c['fullname'],0,1)); ?></div>
                    <div style="flex:1;min-width:0;">
                        <div class="contact-name"><?php echo htmlspecialchars($c['fullname']); ?></div>
                        <div class="contact-email"><?php echo htmlspecialchars($c['email']); ?></div>
                    </div>
                    <span class="contact-linked">✓ Linked</span>
                    <form method="POST" style="margin:0;" onsubmit="return confirm('Remove this contact?');">
                        <input type="hidden" name="remove_contact_id" value="<?php echo $c['id']; ?>">
                        <button type="submit" style="background:rgba(224,82,82,0.15);border:1px solid rgba(224,82,82,0.3);color:var(--red);border-radius:6px;padding:4px 10px;font-size:12px;cursor:pointer;font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;">✕</button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><span>👥</span>No contacts linked.<br>Add one using the form above.</div>
            <?php endif; ?>

            <a href="/RIDERSAFE_Project/rider_home.php" class="btn btn-secondary full" style="margin-top:16px;">← Back to Dashboard</a>
        </div>

        <!-- PING HISTORY -->
        <div class="dash-card">
            <div class="card-icon">📋</div>
            <h3>Recent Pings</h3>
            <p style="margin-bottom:16px;">Your last 5 safety check-ins.</p>
            <?php if (count($recent_pings) > 0): ?>
                <?php foreach ($recent_pings as $p): ?>
                <div class="notif-item">
                    <div class="notif-dot" style="background:<?php echo $p['status']==='confirmed'?'var(--green)':($p['status']==='missed'?'var(--red)':'var(--orange)'); ?>;flex-shrink:0;"></div>
                    <div>
                        <div class="notif-msg">
                            <?php if($p['status']==='confirmed') echo '✅ Confirmed Safe';
                                  elseif($p['status']==='missed') echo '⚠️ Missed Check-in';
                                  else echo '🚨 SOS Request'; ?>
                        </div>
                        <?php if ($p['latitude']): ?>
                        <div class="notif-time"><a href="https://maps.google.com/?q=<?php echo $p['latitude'].','.$p['longitude']; ?>" target="_blank" style="color:var(--teal-light);text-decoration:none;">📍 <?php echo number_format($p['latitude'],4).', '.number_format($p['longitude'],4); ?></a></div>
                        <?php endif; ?>
                        <div class="notif-time"><?php echo date('M d, g:i A', strtotime($p['created_at'])); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><span>📋</span>No pings yet.<br>Start a trip and tap SAFE!</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="dash-card" style="text-align:center;padding:32px;">
        <p style="font-size:15px;color:rgba(255,255,255,0.55);margin-bottom:18px;">Ready to confirm you're safe?</p>
        <a href="/RIDERSAFE_Project/button_page.php" class="btn btn-teal" style="font-size:16px;padding:14px 40px;">✅ Go to Safety Button</a>
    </div>

</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<style>
input[type="email"]::placeholder { color:rgba(255,255,255,0.25); }
input[type="email"]:focus { border-color:var(--teal-light) !important; box-shadow:0 0 0 3px rgba(42,107,138,0.2); }
@media(max-width:700px){
    div[style*="grid-template-columns:1fr 1fr"],
    div[style*="grid-template-columns:1.2fr"] { grid-template-columns:1fr !important; }
}
</style>

<script>
function triggerSOS() {
    if (!confirm('🚨 SEND SOS ALERT NOW?\n\nThis will immediately notify all your trusted contacts with your location.')) return;
    const send = (lat, lng) => {
        fetch('/RIDERSAFE_Project/process/update_ping.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'latitude=' + (lat||'') + '&longitude=' + (lng||'') + '&sos=1'
        }).then(() => alert('🚨 SOS Broadcasted! Stay where you are. Help is on the way.'));
    };
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(p => send(p.coords.latitude, p.coords.longitude), () => send(null, null));
    } else send(null, null);
}

let isTripActive = <?php echo $trip_active ? 'true' : 'false'; ?>;
function toggleTrip() {
    isTripActive = !isTripActive;
    document.getElementById('tripBtn').innerText   = isTripActive ? 'END TRIP' : 'START TRIP';
    document.getElementById('statusBadge').innerText  = isTripActive ? 'ON TRIP' : 'READY TO RIDE';
    document.getElementById('statusBadge').className = 'status-badge ' + (isTripActive ? 'active-trip' : 'safe');
    document.getElementById('tripStatus').innerText   = isTripActive ? '🟢 Trip active. Contacts are being updated.' : '⚪ No active trip. Contacts are not being tracked.';
    fetch('/RIDERSAFE_Project/process/toggle_trip.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'active=' + (isTripActive ? 1 : 0)
    });
}
</script>
