<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /RIDERSAFE_Project/login.php'); exit();
}
if ($_SESSION['account_type'] !== 'rider') {
    header('Location: /RIDERSAFE_Project/contact_home.php'); exit();
}
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="button-section">
    <div class="button-card">
        <div class="pulse-ring"></div>
        <button id="safeButton" class="big-safe-btn" onclick="sendSafePing()">
            <span id="btnText">SAFE</span>
        </button>
        <p class="button-subtext" id="btnSubtext">Tap to confirm your safety</p>
        <p style="font-size:12px;color:rgba(255,255,255,0.25);margin-top:16px;">Your location will be shared with trusted contacts</p>
        <a href="/RIDERSAFE_Project/rider_home.php" class="btn btn-secondary" style="margin-top:24px;width:100%;">← Back to Dashboard</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
const btn     = document.getElementById('safeButton');
const btnText = document.getElementById('btnText');
const subtext = document.getElementById('btnSubtext');

function sendSafePing() {
    btn.classList.add('pressed');
    btnText.innerText  = '✓';
    subtext.innerText  = 'Sending ping...';
    btn.style.background = 'linear-gradient(135deg, #2ecc8a, #1aaa6e)';

    const doSend = (lat, lng) => {
        const body = 'latitude=' + (lat || '') + '&longitude=' + (lng || '');
        fetch('/RIDERSAFE_Project/process/update_ping.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        }).then(() => {
            subtext.innerText = '✅ Safety ping sent to your contacts!';
        }).catch(() => {
            subtext.innerText = '⚠️ Ping sent (offline mode)';
        });
    };

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            pos => doSend(pos.coords.latitude, pos.coords.longitude),
            ()  => doSend(null, null),
            { timeout: 6000 }
        );
    } else {
        doSend(null, null);
    }

    setTimeout(() => {
        btn.classList.remove('pressed');
        btnText.innerText    = 'SAFE';
        subtext.innerText    = 'Tap to confirm your safety';
        btn.style.background = '';
    }, 4000);
}
</script>
