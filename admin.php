<?php
session_start();
include "db.php";

// Admin email allowlist (update with your admin account email)
$admin_emails = ["atomicbieber@gmail.com", "fernan21@gmail.com"];

$is_logged_in = isset($_SESSION['user_id']);
$is_admin = $is_logged_in && isset($_SESSION['user_email']) && in_array($_SESSION['user_email'], $admin_emails, true);

if (!$is_admin) {
    http_response_code(403);
    echo "<h2 style='font-family: Arial, sans-serif;'>Access denied</h2>";
    echo "<p style='font-family: Arial, sans-serif;'>You do not have permission to view this page.</p>";
    exit();
}

$flash = "";
$flash_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "add") {
        $brand = trim($_POST["brand"] ?? "");
        $model = trim($_POST["model"] ?? "");
        $year = isset($_POST["year"]) && $_POST["year"] !== '' ? (int)$_POST["year"] : null;
        $price_per_day = $_POST["price_per_day"] ?? "";
        $sale_price = isset($_POST["sale_price"]) && $_POST["sale_price"] !== '' ? $_POST["sale_price"] : null;
        $availability = isset($_POST["availability"]) ? "available" : "unavailable";

        if ($brand === "" || $model === "" || $price_per_day === "") {
            $flash = "Please fill in required fields (brand, model, price per day).";
            $flash_type = "error";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO cars (brand, model, year, price_per_day, sale_price, availability) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $price_val = (float)$price_per_day;
                $sale_price_val = $sale_price !== null ? (float)$sale_price : null;
                mysqli_stmt_bind_param($stmt, "ssidds", $brand, $model, $year, $price_val, $sale_price_val, $availability);
                if (mysqli_stmt_execute($stmt)) {
                    $flash = "Car added successfully.";
                    $flash_type = "success";
                } else {
                    $flash = "Failed to add car.";
                    $flash_type = "error";
                }
                mysqli_stmt_close($stmt);
            } else {
                $flash = "Database error. Please check your cars table.";
                $flash_type = "error";
            }
        }
    }

    if ($action === "edit") {
        $id = (int)($_POST["id"] ?? 0);
        $brand = trim($_POST["brand"] ?? "");
        $model = trim($_POST["model"] ?? "");
        $year = isset($_POST["year"]) && $_POST["year"] !== '' ? (int)$_POST["year"] : null;
        $price_per_day = $_POST["price_per_day"] ?? "";
        $sale_price = isset($_POST["sale_price"]) && $_POST["sale_price"] !== '' ? $_POST["sale_price"] : null;
        $availability = isset($_POST["availability"]) ? "available" : "unavailable";

        if ($id <= 0 || $brand === "" || $model === "" || $price_per_day === "") {
            $flash = "Please fill in required fields.";
            $flash_type = "error";
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE cars SET brand = ?, model = ?, year = ?, price_per_day = ?, sale_price = ?, availability = ? WHERE id = ?");
            if ($stmt) {
                $price_val = (float)$price_per_day;
                $sale_price_val = $sale_price !== null ? (float)$sale_price : null;
                mysqli_stmt_bind_param($stmt, "ssiddsi", $brand, $model, $year, $price_val, $sale_price_val, $availability, $id);
                if (mysqli_stmt_execute($stmt)) {
                    $flash = "Car updated successfully.";
                    $flash_type = "success";
                } else {
                    $flash = "Failed to update car.";
                    $flash_type = "error";
                }
                mysqli_stmt_close($stmt);
            } else {
                $flash = "Database error. Please check your cars table.";
                $flash_type = "error";
            }
        }
    }

    if ($action === "delete") {
        $id = (int)($_POST["id"] ?? 0);
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM cars WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $id);
                if (mysqli_stmt_execute($stmt)) {
                    $flash = "Car deleted successfully.";
                    $flash_type = "success";
                } else {
                    $flash = "Failed to delete car.";
                    $flash_type = "error";
                }
                mysqli_stmt_close($stmt);
            } else {
                $flash = "Database error. Please check your cars table.";
                $flash_type = "error";
            }
        }
    }
}

$cars = [];
$table_error = false;
if (isset($conn)) {
    $result = mysqli_query($conn, "SELECT id, brand, model, year, price_per_day, sale_price, availability FROM cars ORDER BY id");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $cars[] = $row;
        }
    } else {
        $table_error = true;
    }
} else {
    $table_error = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin | FarNorth Rentals</title>
    <link rel="stylesheet" href="stylesheet.css">
</head>
<body>

<header>
    <nav>
        <a href="homepage.php">Home</a>
        <a href="admin.php">Admin</a>
    </nav>
    <h1 class="brand-text">Admin Panel</h1>
    <div class="auth-links">
        <span class="user-greeting">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        <span class="auth-sep">|</span>
        <a href="logout.php">Logout</a>
    </div>
</header>

<main class="admin-page">
    <div class="admin-container">
        <h2>Manage Cars</h2>

        <?php if ($flash): ?>
            <div class="admin-message <?php echo $flash_type; ?>">
                <?php echo $flash; ?>
            </div>
        <?php endif; ?>

        <?php if ($table_error): ?>
            <div class="admin-message error">
                Cars table not found. Please create it first using the SQL in `setup_cars.sql`.
            </div>
        <?php else: ?>
            <form method="POST" class="admin-form">
                <input type="hidden" name="action" value="add">
                <div class="admin-row">
                    <input type="text" name="brand" placeholder="Brand" required>
                    <input type="text" name="model" placeholder="Model" required>
                </div>
                <div class="admin-row">
                    <input type="number" name="year" placeholder="Year" min="1900" max="2100">
                    <input type="number" name="price_per_day" placeholder="Price per day" min="0" step="0.01" required>
                </div>
                <div class="admin-row">
                    <input type="number" name="sale_price" placeholder="Sale price (optional)" min="0" step="0.01">
                </div>
                <label class="admin-checkbox">
                    <input type="checkbox" name="availability" checked>
                    Available
                </label>
                <button type="submit" class="rent-btn">Add Car</button>
            </form>

            <div class="admin-table">
                <?php foreach ($cars as $car): ?>
                    <form method="POST" class="admin-card">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?php echo (int)$car['id']; ?>">
                        <div class="admin-row">
                            <input type="text" name="brand" value="<?php echo htmlspecialchars($car['brand']); ?>" required>
                            <input type="text" name="model" value="<?php echo htmlspecialchars($car['model']); ?>" required>
                        </div>
                        <div class="admin-row">
                            <input type="number" name="year" value="<?php echo htmlspecialchars($car['year']); ?>" min="1900" max="2100">
                            <input type="number" name="price_per_day" value="<?php echo htmlspecialchars($car['price_per_day']); ?>" min="0" step="0.01" required>
                        </div>
                        <div class="admin-row">
                            <input type="number" name="sale_price" value="<?php echo htmlspecialchars($car['sale_price']); ?>" min="0" step="0.01">
                        </div>
                        <label class="admin-checkbox">
                            <?php $is_available = in_array(strtolower(trim((string)($car['availability'] ?? ''))), ['1', 'available'], true); ?>
                            <input type="checkbox" name="availability" <?php echo $is_available ? 'checked' : ''; ?>>
                            Available
                        </label>
                        <div class="admin-actions">
                            <button type="submit" class="rent-btn">Save</button>
                            <button type="submit" class="admin-danger" name="action" value="delete" onclick="return confirm('Delete this car?');">Delete</button>
                        </div>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<footer class="site-footer">
    <div class="footer-wrap">
        <span>&copy; 2026 FarNorth Rentals. All rights reserved.</span>
        <span>Admin Panel</span>
    </div>
</footer>

<script defer src="faq/widget.js"></script>
</body>
</html>
