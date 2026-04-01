<?php
session_start();

// Keep consistent with other pages (admin allowlist used for showing Admin link)
$admin_emails = ["atomicbieber@gmail.com"];
$admin_emails[] = "fernan21@gmail.com";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FArNorth Rentals | Contact</title>
    <link rel="stylesheet" href="stylesheet.css">
    <style>
        .contact-wrap { max-width: 900px; margin: 0 auto; }
        .neon-card {
            position: relative;
            padding: 18px;
            border-radius: 16px;
            background: rgba(17, 17, 17, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow:
                0 0 0 1px rgba(255, 255, 255, 0.06) inset,
                0 12px 30px rgba(0, 0, 0, 0.55);
            overflow: hidden;
        }
        .neon-card::before {
            content: "";
            position: absolute;
            inset: -2px;
            border-radius: 18px;
            background: linear-gradient(90deg, #ff9800, #ffd166, #e68a00, #ff9800);
            filter: blur(10px);
            opacity: 0.35;
            z-index: 0;
        }
        .neon-card::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 16px;
            background: radial-gradient(800px 200px at 20% 0%, rgba(255, 152, 0, 0.22), transparent 60%),
                        radial-gradient(800px 200px at 80% 100%, rgba(230, 138, 0, 0.18), transparent 60%);
            z-index: 0;
        }
        .neon-card > * { position: relative; z-index: 1; }
        .neon-title { margin-bottom: 10px; }
        .neon-sub { color: #b8b8b8; font-size: 13px; margin-bottom: 14px; }
        .neon-grid { display: grid; grid-template-columns: 140px 1fr; gap: 10px 14px; }
        .neon-label { color: #e5e7eb; font-weight: 700; }
        .neon-value { color: #ffffff; font-weight: 700; letter-spacing: 0.2px; }
        .neon-chip {
            display: inline-flex;
            align-items: center;
            padding: 8px 10px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.10);
            background: rgba(0, 0, 0, 0.25);
        }
        .neon-chip.phone { box-shadow: 0 0 18px rgba(255, 152, 0, 0.30); }
        .neon-chip.email { box-shadow: 0 0 18px rgba(255, 209, 102, 0.24); }
        .contact-divider { height: 1px; background: rgba(255, 255, 255, 0.10); margin: 16px 0; }
        .contact-copy { color: #c9c9c9; font-size: 13px; line-height: 1.7; }
        .contact-copy strong { color: #fff; }
        .contact-list { margin: 10px 0 0; padding-left: 18px; color: #bdbdbd; font-size: 13px; line-height: 1.7; }
        .contact-list li { margin: 4px 0; }
    </style>
</head>
<body>

<header>
    <nav>
        <a href="homepage.php">Home</a>
        <a href="services.php">Services</a>
        <a href="fleet.php">Fleet</a>
        <a href="contact.php">Contact</a>
    </nav>

    <h1 class="brand-text">FArNorth Rentals</h1>

    <div class="auth-links">
        <?php if (isset($_SESSION['user_id'])): ?>
            <span class="user-greeting">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <span class="auth-sep">|</span>
            <a href="user_panel.php" data-profile-toggle>Profile</a>
            <span class="auth-sep">|</span>
            <a href="logout.php">Logout</a>
            <?php if (isset($_SESSION['user_email']) && in_array($_SESSION['user_email'], $admin_emails, true)): ?>
                <span class="auth-sep">|</span>
                <a href="admin.php">Admin</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="login.php">Login</a>
            <span class="auth-sep">|</span>
            <a href="signup.php">Sign Up</a>
        <?php endif; ?>
    </div>
</header>

<main class="admin-page">
    <div class="admin-container contact-wrap">
        <h2 class="neon-title">Contact</h2>
        <div class="neon-card">
            <div class="neon-sub">Simple contact data outline.</div>
            <div class="neon-grid">
                <div class="neon-label">Contact No.</div>
                <div class="neon-value"><span class="neon-chip phone"><?php echo htmlspecialchars("911"); ?></span></div>

                <div class="neon-label">Email</div>
                <div class="neon-value"><span class="neon-chip email"><?php echo htmlspecialchars("atomicbiaber@.com"); ?></span></div>

                <div class="neon-label">Hours</div>
                <div class="neon-value">Mon–Sun, 8:00 AM – 8:00 PM</div>

                <div class="neon-label">Response Time</div>
                <div class="neon-value">Usually within 24 hours</div>
            </div>

            <div class="contact-divider"></div>

            <div class="contact-copy">
                At FarNorth Rentals, we focus on <strong>fast replies</strong>, <strong>clean units</strong>, and <strong>smooth booking</strong>.
                Whether you need a quick city ride or a longer trip vehicle, we’ll help you pick the best option and get you on the road with no hassle.
            </div>
            <ul class="contact-list">
                <li>Clear pricing and simple rental steps</li>
                <li>Friendly support from inquiry to pickup</li>
                <li>Well-maintained vehicles ready for your trip</li>
            </ul>
        </div>
    </div>
</main>

<footer class="site-footer">
    <div class="footer-wrap">
        <span>&copy; 2026 FarNorth Rentals. All rights reserved.</span>
    </div>
</footer>

<?php if (isset($_SESSION['user_id'])) { include "profile_drawer.php"; } ?>

<script defer src="faq/widget.js"></script>
</body>
</html>
