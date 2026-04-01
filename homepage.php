<?php
session_start();

// Admin email allowlist (update with your admin account email)
$admin_emails = ["atomicbieber@gmail.com"];
$admin_emails[] = "fernan21@gmail.com";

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
        return "background-image: url('" . htmlspecialchars($only, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "');";
    }

    if (count($candidates) > 1) {
        $parts = array_map(static function (array $c): string {
            return "url('" . htmlspecialchars($c['path'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "') type('" . $c['type'] . "')";
        }, $candidates);
        return "background-image: image-set(" . implode(', ', $parts) . ");";
    }

    return "background-image: url('" . htmlspecialchars($preferredWebPath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "');";
}

// Homepage uses a curated featured list (admin-added cars appear on Fleet).
$cars = [
    [
        "brand" => "Nissan",
        "model" => "Navara",
        "year" => 2020,
        "price_per_day" => 1800.00,
        "sale_price" => null, 
        "availability" => 1,
    ],
    [
        "brand" => "Ford",
        "model" => "Ranger",
        "year" => 2019,
        "price_per_day" => 2200.00,
        "sale_price" => null,
        "availability" => 1,
    ],
    [
        "brand" => "Honda",
        "model" => "Civic",
        "year" => 2023,
        "price_per_day" => 2500.00,
        "sale_price" => 1200000.00,
        "availability" => 1,
    ],
    [
        "brand" => "Toyota",
        "model" => "Vios",
        "year" => 2022,
        "price_per_day" => 1500.00,
        "sale_price" => 600000.00,
        "availability" => 1,
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FArNorth Rentals | Premium Car Rental</title>
    <link rel="stylesheet" href="stylesheet.css"> </head>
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

<main>
    <div class="car-grid">
        <?php foreach ($cars as $car): ?>
            <?php
                $display_name = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? ''));
                $display_desc = $display_name;
                if (!empty($car['year'])) {
                    $display_desc .= ' (' . $car['year'] . ')';
                }
                $display_price = $car['sale_price'] !== null ? $car['sale_price'] : $car['price_per_day'];
                $display_image = $image_map[$display_name] ?? 'images/car1.avif';
            ?>
            <div class="car">
                <div class="car-img" style="<?php echo background_image_style($display_image); ?>"></div>
                <div class="car-info">
                    <h3><?php echo htmlspecialchars($display_name); ?></h3>
                    <p><?php echo htmlspecialchars($display_desc); ?></p>
                    <div class="car-footer">
                        <span class="price">&#8369;<?php echo number_format((float)$display_price, 0); ?>/day</span>
                        <form action="rent_process.php" method="POST">
                            <input type="hidden" name="car_id" value="<?php echo htmlspecialchars($car['id'] ?? ''); ?>">
                            <input type="hidden" name="car_name" value="<?php echo htmlspecialchars($display_name); ?>">
                            <input type="hidden" name="price" value="<?php echo htmlspecialchars($display_price); ?>">
                            <button type="submit" class="rent-btn">Rent Now</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<footer class="site-footer">
    <div class="footer-wrap">
        <span>&copy; 2026 FarNorth Rentals. All rights reserved.</span>
    </div>
</footer>

<?php if (!empty($_SESSION['admin_just_logged_in']) && isset($_SESSION['user_email']) && in_array($_SESSION['user_email'], $admin_emails, true)): ?>
<script>
    alert('Admin detected');
</script>
<?php unset($_SESSION['admin_just_logged_in']); ?>
<?php endif; ?>

<script>
    const slideshow = document.getElementById('slideshow');
    const images = [
        'images/car1.avif',
        'images/car2.avif',
        'images/car3.avif',
        'images/car4.avif'
    ];

    let current = 0;

    function changeBackground() {
        if (!slideshow) return;
        slideshow.style.opacity = 0;
        setTimeout(() => {
            if (!slideshow) return;
            slideshow.style.backgroundImage = `url('${images[current]}')`;
            slideshow.style.opacity = 1;
            current = (current + 1) % images.length;
        }, 700);
    }

    if (slideshow && images.length > 0) {
        slideshow.style.backgroundImage = `url('${images[0]}')`;
        setInterval(changeBackground, 5000);
    }
</script>
<?php if (isset($_SESSION['user_id'])) { include "profile_drawer.php"; } ?>
<script defer src="faq/widget.js"></script>
</body>
</html>
