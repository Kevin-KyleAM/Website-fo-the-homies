<?php
session_start();

$admin_emails = ["atomicbieber@gmail.com"];
$admin_emails[] = "fernan21@gmail.com";

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$service = strtolower((string)($_GET['service'] ?? ''));
$allowedServices = ['daily_weekly', 'long_term', 'fast_booking', 'support'];
if (!in_array($service, $allowedServices, true)) {
    $service = '';
}

if (file_exists("db.php")) {
    include "db.php";
}

$cars = [];
if (isset($conn)) {
    $sql = "SELECT id, brand, model, year, price_per_day, sale_price, availability
            FROM cars
            WHERE (availability = 1 OR LOWER(availability) = 'available')
            ORDER BY id";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $cars[] = $row;
        }
    }
}

$image_map = [
    "Tesla Model 3" => "images/car1.avif",
    "Toyota Vios" => "images/car2.avif",
    "Mitsubishi Montero" => "images/car3.avif",
    "Honda Civic" => "images/car5.avif",
    "Nissan Navara" => "images/car3.avif",
    "Ford Ranger" => "images/car4.avif",
];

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

    $hasAvif = web_file_exists($avif);
    $hasWebp = web_file_exists($webp);
    $hasJpg = web_file_exists($jpg);
    $hasJpeg = web_file_exists($jpeg);

    $candidates = [];
    if ($hasAvif) {
        $candidates[] = ['path' => $avif, 'type' => 'image/avif'];
    }
    if ($hasWebp) {
        $candidates[] = ['path' => $webp, 'type' => 'image/webp'];
    }
    if ($hasJpg) {
        $candidates[] = ['path' => $jpg, 'type' => 'image/jpeg'];
    } elseif ($hasJpeg) {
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

if (count($cars) === 0) {
    $cars = [
        ["brand" => "Nissan", "model" => "Navara", "year" => 2020, "price_per_day" => 1800.00, "sale_price" => null, "availability" => 1],
        ["brand" => "Ford", "model" => "Ranger", "year" => 2019, "price_per_day" => 2200.00, "sale_price" => null, "availability" => 1],
        ["brand" => "Honda", "model" => "Civic", "year" => 2023, "price_per_day" => 2500.00, "sale_price" => 1200000.00, "availability" => 1],
        ["brand" => "Toyota", "model" => "Vios", "year" => 2022, "price_per_day" => 1500.00, "sale_price" => 600000.00, "availability" => 1],
        ["brand" => "Mitsubishi", "model" => "Mirage", "year" => 2021, "price_per_day" => 1200.00, "sale_price" => 450000.00, "availability" => 1],
        ["brand" => "Mitsubishi", "model" => "Montero", "year" => 2020, "price_per_day" => 2800.00, "sale_price" => null, "availability" => 1],
        ["brand" => "Toyota", "model" => "Innova", "year" => 2021, "price_per_day" => 2100.00, "sale_price" => null, "availability" => 1],
        ["brand" => "Honda", "model" => "City", "year" => 2022, "price_per_day" => 1600.00, "sale_price" => null, "availability" => 1],
    ];
}

function pick_random(array $items, int $count): array
{
    if ($count <= 0) {
        return [];
    }
    if (count($items) <= $count) {
        shuffle($items);
        return $items;
    }
    shuffle($items);
    return array_slice($items, 0, $count);
}

$selectedCars = [];
if ($service !== '') {
    $pool = $cars;

    if ($service === 'long_term') {
        $pool = array_values(array_filter($cars, static function ($car): bool {
            $pricePerDay = (float)($car['price_per_day'] ?? 0);
            return $pricePerDay > 0 && $pricePerDay <= 1800;
        }));
        if (count($pool) === 0) {
            $pool = $cars;
        }
        $selectedCars = pick_random($pool, 4);
    } elseif ($service === 'fast_booking') {
        $selectedCars = pick_random($pool, 3);
    } elseif ($service === 'support') {
        $selectedCars = pick_random($pool, 2);
    } else { // daily_weekly
        $selectedCars = pick_random($pool, 4);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FArNorth Rentals | Services</title>
    <link rel="stylesheet" href="stylesheet.css">
    <style>
        .services-wrap { max-width: 1100px; margin: 0 auto; }
        .services-lead { color: #bdbdbd; font-size: 13px; margin: 8px 0 18px; line-height: 1.6; }
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 14px;
        }
        .service-card {
            position: relative;
            border-radius: 16px;
            padding: 16px;
            background: #252525;
            border: 1px solid #333;
            overflow: hidden;
            transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }
        .service-card::before {
            content: "";
            position: absolute;
            inset: -2px;
            border-radius: 18px;
            background: linear-gradient(90deg, #ff9800, #ffd166, #e68a00, #ff9800);
            filter: blur(12px);
            opacity: 0.16;
            z-index: 0;
        }
        .service-card > * { position: relative; z-index: 1; }
        .service-card:hover {
            transform: translateY(-6px);
            border-color: rgba(255, 152, 0, 0.9);
            box-shadow: 0 10px 30px rgba(255, 152, 0, 0.12);
        }
        .service-title { margin: 0 0 6px; font-size: 16px; color: #fff; }
        .service-desc { margin: 0; font-size: 13px; color: #aaa; line-height: 1.55; }
        .service-tag {
            display: inline-block;
            margin-top: 12px;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            color: #000;
            background: #ff9800;
            text-decoration: none;
        }
        .service-tag:hover { background: #e68a00; }
        .service-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .service-note { font-size: 12px; color: #9a9a9a; margin-top: 10px; }
        .service-results-title { margin-top: 18px; }
        .service-results-sub { color: #bdbdbd; font-size: 13px; margin: 8px 0 0; }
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
    <div class="admin-container services-wrap">
        <h2>Services</h2>
        <p class="services-lead">
            FarNorth Rentals offers flexible vehicle options for daily use, business trips, and special occasions.
            Choose a car from our fleet and rent in minutes.
        </p>

        <div class="services-grid">
            <section class="service-card">
                <h3 class="service-title">Daily &amp; Weekly Rentals</h3>
                <p class="service-desc">Affordable rates for short trips, errands, and weekend getaways.</p>
                <div class="service-actions">
                    <a class="service-tag" href="services.php?service=daily_weekly">Browse Cars</a>
                    <span class="service-note">Shows random picks</span>
                </div>
            </section>

            <section class="service-card">
                <h3 class="service-title">Long-Term Rentals</h3>
                <p class="service-desc">Monthly options for work assignments, extended stays, or ongoing needs.</p>
                <div class="service-actions">
                    <a class="service-tag" href="services.php?service=long_term">Browse Cars</a>
                    <span class="service-note">Budget-friendly</span>
                </div>
            </section>

            <section class="service-card">
                <h3 class="service-title">Fast Booking</h3>
                <p class="service-desc">Simple booking flow: select a vehicle, confirm details, and you’re ready.</p>
                <div class="service-actions">
                    <a class="service-tag" href="services.php?service=fast_booking">Browse Cars</a>
                    <span class="service-note">Quick picks</span>
                </div>
            </section>

            <section class="service-card">
                <h3 class="service-title">Support &amp; Assistance</h3>
                <p class="service-desc">Need help choosing a unit or updating a booking? Contact us anytime.</p>
                <div class="service-actions">
                    <a class="service-tag" href="services.php?service=support">Browse Cars</a>
                    <span class="service-note">We can help</span>
                </div>
            </section>
        </div>

        <?php if ($service !== ''): ?>
            <h3 class="service-results-title">Recommended Cars</h3>
            <p class="service-results-sub">
                Click again to refresh and get a new random set.
                <?php if ($service === 'long_term'): ?> (Long-term shows more budget-friendly units)<?php endif; ?>
            </p>

            <div class="car-grid" style="padding: 18px 0 0; max-width: 1400px;">
                <?php foreach ($selectedCars as $car): ?>
                    <?php
                        $display_name = trim(((string)($car['brand'] ?? '')) . ' ' . ((string)($car['model'] ?? '')));
                        $display_desc = $display_name;
                        if (!empty($car['year'])) {
                        $display_desc .= ' (' . (int)$car['year'] . ')';
                    }
                    $display_price = ($car['sale_price'] ?? null) !== null ? (float)$car['sale_price'] : (float)($car['price_per_day'] ?? 0);
                        $display_image = $image_map[$display_name] ?? 'images/car1.avif';
                    ?>
                    <div class="car">
                        <div class="car-img" style="<?php echo background_image_style($display_image); ?>"></div>
                        <div class="car-info">
                            <h3><?php echo h($display_name); ?></h3>
                            <p><?php echo h($display_desc); ?></p>
                            <div class="car-footer">
                                <span class="price">&#8369;<?php echo number_format((float)$display_price, 0); ?>/day</span>
                                <form action="rent_process.php" method="POST">
                                    <input type="hidden" name="car_id" value="<?php echo h((string)($car['id'] ?? '')); ?>">
                                    <input type="hidden" name="car_name" value="<?php echo h($display_name); ?>">
                                    <input type="hidden" name="price" value="<?php echo h((string)$display_price); ?>">
                                    <button type="submit" class="rent-btn">Rent Now</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($service === 'support'): ?>
                <p class="services-lead" style="margin-top: 14px;">
                    Need help? Visit <a href="contact.php" style="color:#ff9800; text-decoration:none;">Contact</a>.
                </p>
            <?php endif; ?>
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
