<?php require_once __DIR__ . '/../config/session.php'; ?>
<nav class="navbar">
    <div class="nav-flex">
        <a href="/RIDERSAFE_Project/landing.php" class="logo">🛡️ RiderSafe</a>
        <div class="nav-links" id="navLinks">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['account_type'] === 'rider'): ?>
                    <a href="/RIDERSAFE_Project/rider_home.php">Dashboard</a>
                    <a href="/RIDERSAFE_Project/rider_page.php">Console</a>
                    <a href="/RIDERSAFE_Project/button_page.php">Safety Button</a>
                <?php else: ?>
                    <a href="/RIDERSAFE_Project/contact_home.php">Dashboard</a>
                    <a href="/RIDERSAFE_Project/contact_page.php">Monitoring</a>
                <?php endif; ?>
                <a href="/RIDERSAFE_Project/profile.php">Profile</a>
                <a href="/RIDERSAFE_Project/process/logout.php" class="btn btn-primary">Logout</a>
            <?php else: ?>
                <a href="/RIDERSAFE_Project/landing.php">Home</a>
                <a href="/RIDERSAFE_Project/login.php">Login</a>
                <a href="/RIDERSAFE_Project/register.php" class="btn btn-primary">Get Started</a>
            <?php endif; ?>
        </div>
        <span class="menu-btn" id="menuBtn">☰</span>
    </div>
</nav>
