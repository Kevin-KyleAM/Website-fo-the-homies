<?php
session_start();
include "db.php";

$admin_emails = ["atomicbieber@gmail.com"];
$admin_emails[] = "fernan21@gmail.com";

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function web_file_exists(string $webPath): bool
{
    $diskPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $webPath);
    return file_exists($diskPath);
}

function background_image_style(string $preferredWebPath): string
{
    $info = pathinfo($preferredWebPath);
    $dir = ($info['dirname'] ?? '') !== '.' ? (string)$info['dirname'] : '';
    $name = (string)($info['filename'] ?? '');

    if ($name === '') {
        return "background-image: url('images/car1.avif');";
    }

    $base = ($dir !== '' ? $dir . '/' : '') . $name;
    $avif = $base . '.avif';
    $webp = $base . '.webp';
    $jpg = $base . '.jpg';
    $jpeg = $base . '.jpeg';

    $candidates = [];
    if (web_file_exists($avif)) {
        $candidates[] = ['path' => $avif, 'type' => 'image/avif'];
    }
    if (web_file_exists($webp)) {
        $candidates[] = ['path' => $webp, 'type' => 'image/webp'];
    }
    if (web_file_exists($jpg)) {
        $candidates[] = ['path' => $jpg, 'type' => 'image/jpeg'];
    } elseif (web_file_exists($jpeg)) {
        $candidates[] = ['path' => $jpeg, 'type' => 'image/jpeg'];
    }

    if (count($candidates) === 1) {
        $only = $candidates[0]['path'];
        return "background-image: url('" . h($only) . "');";
    }

    if (count($candidates) > 1) {
        $parts = array_map(static function (array $c): string {
            return "url('" . h($c['path']) . "') type('" . $c['type'] . "')";
        }, $candidates);
        return "background-image: image-set(" . implode(', ', $parts) . ");";
    }

    return "background-image: url('" . h($preferredWebPath) . "');";
}

function car_highlights(string $brand): array
{
    $b = strtolower(trim($brand));
    if ($b === 'toyota') {
        return ['type' => 'City Saver', 'best_for' => 'Daily commute', 'focus' => 'Fuel efficiency'];
    }
    if ($b === 'honda') {
        return ['type' => 'Comfort Ride', 'best_for' => 'City + highway', 'focus' => 'Smooth handling'];
    }
    if ($b === 'mitsubishi') {
        return ['type' => 'Practical Pick', 'best_for' => 'Errands & trips', 'focus' => 'Reliability'];
    }
    if ($b === 'ford') {
        return ['type' => 'Heavy Duty', 'best_for' => 'Work & hauling', 'focus' => 'Power'];
    }
    if ($b === 'nissan') {
        return ['type' => 'Workhorse', 'best_for' => 'Utility trips', 'focus' => 'Tough build'];
    }
    if ($b === 'tesla') {
        return ['type' => 'EV Premium', 'best_for' => 'Modern driving', 'focus' => 'Electric'];
    }
    return ['type' => 'Rental', 'best_for' => 'Everyday use', 'focus' => 'Convenience'];
}

if (!isset($_SESSION['user_id'])) {
    echo "<script>
            alert('Please login first.');
            window.location.href = 'login.php';
          </script>";
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$car_id = isset($_GET['car_id']) ? (int)$_GET['car_id'] : (int)($_SESSION['pending_car_id'] ?? 0);

$car = null;
if ($car_id > 0) {
    $result = mysqli_query($conn, "SELECT id, brand, model, year, price_per_day, sale_price, availability FROM cars WHERE id = $car_id LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        $car = mysqli_fetch_assoc($result);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $car_id = (int)($_POST['car_id'] ?? 0);
    $method = trim((string)($_POST['payment_method'] ?? ''));
    $allowed = ['GCash', 'PayMaya', 'Credit/Debit Card', 'Bank Transfer', 'Cash on Pickup'];

    if ($car_id <= 0 || !in_array($method, $allowed, true)) {
        echo "<script>alert('Invalid payment selection.'); window.location.href='paymentmethod.php';</script>";
        exit();
    }

    $check = mysqli_query($conn, "SELECT availability, brand, model FROM cars WHERE id = $car_id LIMIT 1");
    if (!$check || mysqli_num_rows($check) === 0) {
        echo "<script>alert('Car not found.'); window.location.href='fleet.php';</script>";
        exit();
    }

    $row = mysqli_fetch_assoc($check);
    $availability_value = strtolower(trim((string)($row['availability'] ?? '')));
    if (!($availability_value === '1' || $availability_value === 'available')) {
        echo "<script>alert('Sorry, this car is already unavailable.'); window.location.href='fleet.php';</script>";
        exit();
    }

    // Step 1 only: store payment choice, then collect renter details on next screen.
    $_SESSION['pending_car_id'] = $car_id;
    $_SESSION['pending_payment_method'] = $method;

    header("Location: rental_details.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FArNorth Rentals | Payment Method</title>
    <link rel="stylesheet" href="stylesheet.css">
    <style>
        .pay-wrap { max-width: 900px; margin: 0 auto; }
        .pay-hero {
            height: 260px;
            border-radius: 18px;
            border: 1px solid #333;
            background-size: cover;
            background-position: center;
            position: relative;
            overflow: hidden;
            box-shadow: 0 18px 38px rgba(0, 0, 0, 0.45);
        }
        .pay-hero::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(0,0,0,0.10) 0%, rgba(0,0,0,0.75) 72%, rgba(0,0,0,0.88) 100%);
        }
        .pay-hero-inner {
            position: absolute;
            left: 16px;
            right: 16px;
            bottom: 14px;
            z-index: 1;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .pay-hero-title { margin: 0; font-size: 18px; color: #fff; }
        .pay-hero-sub { margin: 4px 0 0; font-size: 12px; color: #d1d5db; }
        .pay-badges { display: flex; gap: 8px; flex-wrap: wrap; }
        .pay-badge {
            display: inline-flex;
            align-items: center;
            padding: 7px 10px;
            border-radius: 999px;
            background: rgba(0, 0, 0, 0.30);
            border: 1px solid rgba(255, 255, 255, 0.10);
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            backdrop-filter: blur(6px);
        }
        .pay-badge.accent { color: #000; background: #ff9800; border-color: rgba(255, 152, 0, 0.8); }
        .pay-card {
            background: #252525;
            border: 1px solid #333;
            border-radius: 16px;
            padding: 16px;
            position: relative;
            overflow: hidden;
        }
        .pay-card::before {
            content: "";
            position: absolute;
            inset: -2px;
            border-radius: 18px;
            background: linear-gradient(90deg, #ff9800, #ffd166, #e68a00, #ff9800);
            filter: blur(12px);
            opacity: 0.14;
            z-index: 0;
        }
        .pay-card > * { position: relative; z-index: 1; }
        .pay-sub { color: #bdbdbd; font-size: 13px; margin: 8px 0 14px; line-height: 1.6; }
        .pay-grid { display: grid; grid-template-columns: 160px 1fr; gap: 10px 14px; margin: 12px 0 0; }
        .pay-label { color: #e5e7eb; font-weight: 700; }
        .pay-value { color: #fff; font-weight: 700; }
        .pay-details { margin-top: 14px; padding-top: 14px; border-top: 1px solid #333; }
        .pay-details-grid { display: grid; grid-template-columns: 160px 1fr; gap: 10px 14px; }
        .pay-hint { color: #9ca3af; font-size: 12px; margin-top: 10px; line-height: 1.6; }
        .pay-form { margin-top: 16px; display: grid; gap: 10px; }
        .pay-select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #3a3a3a;
            background: #1a1a1a;
            color: #fff;
        }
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
    <div class="admin-container pay-wrap">
        <h2>Payment Method</h2>

        <?php if (!$car): ?>
            <div class="pay-card">
                <p class="pay-sub">No car selected to pay for. Please go back and click <strong>Rent Now</strong> again.</p>
                <a class="rent-btn" href="fleet.php" style="display:inline-block; text-decoration:none;">Go to Fleet</a>
            </div>
        <?php else: ?>
            <?php
                $carLabel = trim((string)($car['brand'] ?? '') . ' ' . (string)($car['model'] ?? ''));
                if ($carLabel === '') {
                    $carLabel = 'Car ID #' . (int)($car['id'] ?? 0);
                }
                $high = car_highlights((string)($car['brand'] ?? ''));
                $preferredImage = 'images/car1.avif';
                $image_map = [
                    "Tesla Model 3" => "images/car1.avif",
                    "Toyota Vios" => "images/car2.avif",
                    "Mitsubishi Montero" => "images/car3.avif",
                    "Honda Civic" => "images/car5.avif",
                    "Nissan Navara" => "images/car3.avif",
                    "Ford Ranger" => "images/car4.avif",
                ];
                if (isset($image_map[$carLabel])) {
                    $preferredImage = $image_map[$carLabel];
                }
                $price = ($car['sale_price'] ?? null) !== null ? (float)$car['sale_price'] : (float)($car['price_per_day'] ?? 0);
            ?>
            <div class="pay-hero" style="<?php echo background_image_style($preferredImage); ?>">
                <div class="pay-hero-inner">
                    <div>
                        <h3 class="pay-hero-title"><?php echo h($carLabel); ?></h3>
                        <div class="pay-hero-sub">Review details and choose a payment method</div>
                    </div>
                    <div class="pay-badges">
                        <span class="pay-badge accent">&#8369;<?php echo number_format($price, 0); ?>/day</span>
                        <span class="pay-badge"><?php echo h((string)($high['type'] ?? 'Rental')); ?></span>
                    </div>
                </div>
            </div>

            <div class="pay-card">
                <p class="pay-sub">Select how you want to pay for your booking.</p>

                <div class="pay-grid">
                    <div class="pay-label">Car</div>
                    <div class="pay-value">
                        <?php
                            echo h($carLabel);
                        ?>
                    </div>

                    <div class="pay-label">Price</div>
                    <div class="pay-value">
                        &#8369;<?php
                            echo number_format($price, 0);
                        ?>/day
                    </div>
                </div>

                <div class="pay-details">
                    <div class="pay-details-grid">
                        <div class="pay-label">Year</div>
                        <div class="pay-value"><?php echo !empty($car['year']) ? (int)$car['year'] : '—'; ?></div>

                        <div class="pay-label">Best For</div>
                        <div class="pay-value"><?php echo h((string)($high['best_for'] ?? 'Everyday use')); ?></div>

                        <div class="pay-label">Focus</div>
                        <div class="pay-value"><?php echo h((string)($high['focus'] ?? 'Convenience')); ?></div>

                        <div class="pay-label">Payment</div>
                        <div class="pay-value">Choose a method below</div>
                    </div>
                    <div class="pay-hint">Note: These are rental highlights for your website (not manufacturer specs).</div>
                </div>

                <form class="pay-form" method="POST" action="paymentmethod.php">
                    <input type="hidden" name="car_id" value="<?php echo (int)$car['id']; ?>">

                    <select class="pay-select" name="payment_method" required>
                        <option value="" disabled selected>Select a method</option>
                        <option>GCash</option>
                        <option>PayMaya</option>
                        <option>Credit/Debit Card</option>
                        <option>Bank Transfer</option>
                        <option>Cash on Pickup</option>
                    </select>

                    <button type="submit" class="rent-btn">Continue</button>
                </form>
            </div>
        <?php endif; ?>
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
