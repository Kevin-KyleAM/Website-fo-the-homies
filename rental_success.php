<?php
session_start();

$admin_emails = ["atomicbieber@gmail.com"];
$admin_emails[] = "fernan21@gmail.com";

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (!isset($_SESSION['user_id'])) {
    echo "<script>
            alert('Please login first.');
            window.location.href = 'login.php';
          </script>";
    exit();
}

$receipt = $_SESSION['rental_receipt'] ?? null;
if (!is_array($receipt) || empty($receipt['car_label'])) {
    header("Location: homepage.php");
    exit();
}

$carLabel = (string)($receipt['car_label'] ?? '');
$method = (string)($receipt['payment_method'] ?? '');
$full_name = (string)($receipt['full_name'] ?? '');
$email = (string)($receipt['email'] ?? '');
$phone = (string)($receipt['phone'] ?? '');
$address = (string)($receipt['address'] ?? '');
$license_no = (string)($receipt['license_no'] ?? '');
$pickup_date = (string)($receipt['pickup_date'] ?? '');
$return_date = (string)($receipt['return_date'] ?? '');
$days = (int)($receipt['days'] ?? 1);
$price_per_day = (float)($receipt['price_per_day'] ?? 0);
$total = (float)($receipt['total'] ?? 0);
$notes = trim((string)($receipt['notes'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FArNorth Rentals | Booking Confirmed</title>
    <link rel="stylesheet" href="stylesheet.css">
    <style>
        .ok-wrap { max-width: 900px; margin: 0 auto; }
        .ok-card {
            background: #252525;
            border: 1px solid #333;
            border-radius: 16px;
            padding: 16px;
            position: relative;
            overflow: hidden;
        }
        .ok-card::before {
            content: "";
            position: absolute;
            inset: -2px;
            border-radius: 18px;
            background: linear-gradient(90deg, #22c55e, #ff9800, #22c55e);
            filter: blur(14px);
            opacity: 0.12;
            z-index: 0;
        }
        .ok-card > * { position: relative; z-index: 1; }
        .ok-title { margin: 0 0 6px; color: #fff; }
        .ok-sub { margin: 0 0 14px; color: #bdbdbd; font-size: 13px; line-height: 1.6; }
        .ok-grid { display: grid; grid-template-columns: 170px 1fr; gap: 10px 14px; margin-top: 10px; }
        .ok-label { color: #e5e7eb; font-weight: 800; }
        .ok-value { color: #fff; font-weight: 700; }
        .ok-actions { display:flex; gap: 10px; flex-wrap: wrap; margin-top: 14px; padding-top: 14px; border-top: 1px solid #333; }
        .ok-ghost { display:inline-block; text-decoration:none; padding: 12px 14px; border-radius: 10px; border: 1px solid #333; background: #1a1a1a; color: #fff; }
        .ok-note { color: #9ca3af; font-size: 12px; margin-top: 10px; line-height: 1.6; }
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
            <span class="user-greeting">Hi, <?php echo h((string)($_SESSION['user_name'] ?? '')); ?></span>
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
    <div class="admin-container ok-wrap">
        <div class="ok-card">
            <h2 class="ok-title">Booking Confirmed</h2>
            <p class="ok-sub">Congrats, <strong><?php echo h($full_name); ?></strong>! Your mock booking is saved for <strong><?php echo h($carLabel); ?></strong>.</p>

            <div class="ok-grid">
                <div class="ok-label">Payment</div>
                <div class="ok-value"><?php echo h($method); ?></div>

                <div class="ok-label">Pickup</div>
                <div class="ok-value"><?php echo h($pickup_date); ?></div>

                <div class="ok-label">Return</div>
                <div class="ok-value"><?php echo h($return_date); ?></div>

                <div class="ok-label">Days</div>
                <div class="ok-value"><?php echo (int)$days; ?></div>

                <div class="ok-label">Rate</div>
                <div class="ok-value">&#8369;<?php echo number_format($price_per_day, 0); ?>/day</div>

                <div class="ok-label">Total</div>
                <div class="ok-value">&#8369;<?php echo number_format($total, 0); ?></div>

                <div class="ok-label">Email</div>
                <div class="ok-value"><?php echo h($email); ?></div>

                <div class="ok-label">Phone</div>
                <div class="ok-value"><?php echo h($phone); ?></div>

                <div class="ok-label">Address</div>
                <div class="ok-value"><?php echo h($address); ?></div>

                <div class="ok-label">License</div>
                <div class="ok-value"><?php echo h($license_no); ?></div>

                <?php if ($notes !== ''): ?>
                    <div class="ok-label">Notes</div>
                    <div class="ok-value"><?php echo h($notes); ?></div>
                <?php endif; ?>
            </div>

            <div class="ok-actions">
                <a class="rent-btn" href="fleet.php" style="text-decoration:none;">Rent Another Car</a>
                <a class="ok-ghost" href="homepage.php">Back to Home</a>
            </div>

            <div class="ok-note">This is a mock checkout step. No real payment is processed.</div>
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
