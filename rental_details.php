<?php
session_start();
include "db.php";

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

$user_id = (int)$_SESSION['user_id'];
$car_id = (int)($_SESSION['pending_car_id'] ?? 0);
$method = trim((string)($_SESSION['pending_payment_method'] ?? ''));
$allowed = ['GCash', 'PayMaya', 'Credit/Debit Card', 'Bank Transfer', 'Cash on Pickup'];

if ($car_id <= 0 || !in_array($method, $allowed, true)) {
    echo "<script>
            alert('No pending booking found. Please rent a car again.');
            window.location.href = 'fleet.php';
          </script>";
    exit();
}

$car = null;
$result = mysqli_query($conn, "SELECT id, brand, model, year, price_per_day, sale_price, availability FROM cars WHERE id = $car_id LIMIT 1");
if ($result && mysqli_num_rows($result) > 0) {
    $car = mysqli_fetch_assoc($result);
}
if (!$car) {
    echo "<script>alert('Car not found.'); window.location.href='fleet.php';</script>";
    exit();
}

$availability_value = strtolower(trim((string)($car['availability'] ?? '')));
if (!($availability_value === '1' || $availability_value === 'available')) {
    unset($_SESSION['pending_car_id'], $_SESSION['pending_payment_method']);
    echo "<script>alert('Sorry, this car is already unavailable.'); window.location.href='fleet.php';</script>";
    exit();
}

$carLabel = trim((string)($car['brand'] ?? '') . ' ' . (string)($car['model'] ?? ''));
if ($carLabel === '') {
    $carLabel = 'Car ID #' . (int)($car['id'] ?? 0);
}
$pricePerDay = ($car['sale_price'] ?? null) !== null ? (float)$car['sale_price'] : (float)($car['price_per_day'] ?? 0);

$error = '';

$prefill_name = trim((string)($_SESSION['user_name'] ?? ''));
$prefill_email = trim((string)($_SESSION['user_email'] ?? ''));

$full_name = trim((string)($_POST['full_name'] ?? $prefill_name));
$email = strtolower(trim((string)($_POST['email'] ?? $prefill_email)));
$phone = trim((string)($_POST['phone'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$license_no = trim((string)($_POST['license_no'] ?? ''));
$pickup_date = trim((string)($_POST['pickup_date'] ?? ''));
$return_date = trim((string)($_POST['return_date'] ?? ''));
$notes = trim((string)($_POST['notes'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($full_name === '' || $email === '' || $phone === '' || $address === '' || $license_no === '' || $pickup_date === '' || $return_date === '') {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $pickup_ts = strtotime($pickup_date);
        $return_ts = strtotime($return_date);
        if ($pickup_ts === false || $return_ts === false) {
            $error = "Please enter valid pickup/return dates.";
        } elseif ($return_ts < $pickup_ts) {
            $error = "Return date must be the same day or after the pickup date.";
        } else {
            $days = (int)ceil(($return_ts - $pickup_ts) / 86400);
            if ($days < 1) {
                $days = 1;
            }

            $total = $days * $pricePerDay;

            // Finalize booking: set car unavailable (supports both numeric and string availability).
            $update = mysqli_query(
                $conn,
                "UPDATE cars
                 SET availability = 'unavailable'
                 WHERE id = $car_id
                   AND (availability = 1 OR availability = 'available')
                 LIMIT 1"
            );

            if ($update && mysqli_affected_rows($conn) === 1) {
                // Optional loyalty tracking (works only if DB has users.credits and rentals table)
                $hasCreditsCol = false;
                $checkCredits = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'credits'");
                if ($checkCredits && mysqli_num_rows($checkCredits) > 0) {
                    $hasCreditsCol = true;
                }
                if ($hasCreditsCol) {
                    mysqli_query($conn, "UPDATE users SET credits = COALESCE(credits, 0) + 10 WHERE id = $user_id LIMIT 1");
                }

                $checkRentals = mysqli_query($conn, "SHOW TABLES LIKE 'rentals'");
                if ($checkRentals && mysqli_num_rows($checkRentals) > 0) {
                    $method_sql = mysqli_real_escape_string($conn, $method);
                    mysqli_query($conn, "INSERT INTO rentals (user_id, car_id, payment_method) VALUES ($user_id, $car_id, '$method_sql')");
                }

                $_SESSION['rental_receipt'] = [
                    'car_id' => $car_id,
                    'car_label' => $carLabel,
                    'payment_method' => $method,
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'license_no' => $license_no,
                    'pickup_date' => $pickup_date,
                    'return_date' => $return_date,
                    'days' => $days,
                    'price_per_day' => $pricePerDay,
                    'total' => $total,
                    'notes' => $notes,
                ];

                unset($_SESSION['pending_car_id'], $_SESSION['pending_payment_method']);

                header("Location: rental_success.php");
                exit();
            }

            $error = "Sorry—someone else may have booked this car already. Please choose another car.";
            unset($_SESSION['pending_car_id'], $_SESSION['pending_payment_method']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FArNorth Rentals | Booking Details</title>
    <link rel="stylesheet" href="stylesheet.css">
    <style>
        .details-wrap { max-width: 900px; margin: 0 auto; }
        .details-card {
            background: #252525;
            border: 1px solid #333;
            border-radius: 16px;
            padding: 16px;
        }
        .details-title { margin: 0 0 6px; color: #fff; }
        .details-sub { margin: 0 0 14px; color: #bdbdbd; font-size: 13px; line-height: 1.6; }
        .details-error { background: #3a1d1d; border: 1px solid #7a2b2b; color: #ffd1d1; padding: 10px 12px; border-radius: 10px; margin-bottom: 12px; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .details-grid .full { grid-column: 1 / -1; }
        .details-label { display:block; margin-bottom: 6px; font-weight: 700; color: #e5e7eb; }
        .details-input, .details-textarea {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #3a3a3a;
            background: #1a1a1a;
            color: #fff;
            outline: none;
        }
        .details-textarea { min-height: 92px; resize: vertical; }
        .details-row { display:flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 12px; padding-top: 12px; border-top: 1px solid #333; }
        .details-pill { display:inline-flex; align-items:center; gap: 8px; padding: 8px 10px; border-radius: 999px; background: rgba(255,152,0,0.10); border: 1px solid rgba(255,152,0,0.25); color: #ffd166; font-weight: 800; font-size: 12px; }
        .details-actions { display:flex; gap: 10px; flex-wrap: wrap; margin-top: 12px; }
        .details-back { display:inline-block; text-decoration:none; padding: 12px 14px; border-radius: 10px; border: 1px solid #333; background: #1a1a1a; color: #fff; }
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
    <div class="admin-container details-wrap">
        <div class="details-card">
            <h2 class="details-title">Booking Details</h2>
            <p class="details-sub">Almost done. Please enter your general renter info to finish your booking for <strong><?php echo h($carLabel); ?></strong>.</p>

            <?php if ($error !== ''): ?>
                <div class="details-error"><?php echo h($error); ?></div>
            <?php endif; ?>

            <div class="details-row">
                <span class="details-pill">Payment: <?php echo h($method); ?></span>
                <span class="details-pill">&#8369;<?php echo number_format($pricePerDay, 0); ?>/day</span>
            </div>

            <form method="POST" action="rental_details.php" style="margin-top:14px;">
                <div class="details-grid">
                    <div class="full">
                        <label class="details-label" for="full_name">Full Name *</label>
                        <input class="details-input" id="full_name" name="full_name" type="text" required value="<?php echo h($full_name); ?>" placeholder="Juan Dela Cruz">
                    </div>

                    <div>
                        <label class="details-label" for="email">Email *</label>
                        <input class="details-input" id="email" name="email" type="email" required value="<?php echo h($email); ?>" placeholder="juan@example.com">
                    </div>

                    <div>
                        <label class="details-label" for="phone">Contact Number *</label>
                        <input class="details-input" id="phone" name="phone" type="tel" required value="<?php echo h($phone); ?>" placeholder="09xx xxx xxxx">
                    </div>

                    <div class="full">
                        <label class="details-label" for="address">Address *</label>
                        <input class="details-input" id="address" name="address" type="text" required value="<?php echo h($address); ?>" placeholder="House #, Street, City">
                    </div>

                    <div>
                        <label class="details-label" for="license_no">Driver's License No. *</label>
                        <input class="details-input" id="license_no" name="license_no" type="text" required value="<?php echo h($license_no); ?>" placeholder="N00-00-000000">
                    </div>

                    <div>
                        <label class="details-label" for="pickup_date">Pickup Date *</label>
                        <input class="details-input" id="pickup_date" name="pickup_date" type="date" required value="<?php echo h($pickup_date); ?>">
                    </div>

                    <div>
                        <label class="details-label" for="return_date">Return Date *</label>
                        <input class="details-input" id="return_date" name="return_date" type="date" required value="<?php echo h($return_date); ?>">
                    </div>

                    <div class="full">
                        <label class="details-label" for="notes">Notes (optional)</label>
                        <textarea class="details-textarea" id="notes" name="notes" placeholder="Pickup time, special requests, etc."><?php echo h($notes); ?></textarea>
                    </div>
                </div>

                <div class="details-actions">
                    <a class="details-back" href="paymentmethod.php">Back</a>
                    <button type="submit" class="rent-btn">Confirm Booking</button>
                </div>
            </form>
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
