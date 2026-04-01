<?php
session_start();
include "db.php"; // Connects to your database

$admin_emails = ["atomicbieber@gmail.com"];
$admin_emails[] = "fernan21@gmail.com";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Query user safely (prevents SQL injection)
        $stmt = mysqli_prepare($conn, "SELECT id, full_name, email, password FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) {
            $error = "Login failed. Please try again.";
        } else {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) === 1) {
                mysqli_stmt_bind_result($stmt, $id, $full_name, $db_email, $password_hash);
                mysqli_stmt_fetch($stmt);

                // Verify the hashed password
                if (is_string($password_hash) && password_verify($password, $password_hash)) {
                    // Prevent session fixation
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int)$id;
                    $_SESSION['user_name'] = (string)$full_name;
                    $_SESSION['user_email'] = (string)$db_email;

                    if (in_array((string)$db_email, $admin_emails, true)) {
                        $_SESSION['admin_just_logged_in'] = true;
                    } else {
                        unset($_SESSION['admin_just_logged_in']);
                    }

                    // Redirect after login
                    header("Location: homepage.php");
                    exit();
                }

                $error = "Invalid email or password.";
            } else {
                $error = "Invalid email or password.";
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | FarNorth Rentals</title>
    <link rel="stylesheet" href="stylesheet.css">
    <style>
        .auth-container {
            max-width: 400px;
            margin: 80px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .auth-container h2 { margin-bottom: 20px; color: #100e10; }
        .input-group { margin-bottom: 15px; text-align: left; }
        .input-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .input-group input { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
        }
        .error-msg { color: #d9534f; margin-bottom: 15px; font-size: 14px; }
        .signup-link { margin-top: 20px; display: block; font-size: 14px; color: #666; }
    </style>
</head>
<body>

<header>
    <div class="logo" style="font-weight: bold; font-size: 24px;">FarNorth</div>
    <nav>
        <a href="homepage.php">Home</a>
        <a href="signup.php">Sign Up</a>
    </nav>
</header>

<div class="auth-container">
    <h2>Login</h2>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="input-group">
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="example@mail.com">
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="Enter your password">
        </div>
        <button type="submit" class="search-btn">Sign In</button>
    </form>

    <a href="signup.php" class="signup-link">Don't have an account? Create one here.</a>
</div>

<footer class="site-footer">
    <div class="footer-wrap">
        <span>&copy; 2026 FarNorth Rentals. All rights reserved.</span>
    </div>
</footer>

<script defer src="faq/widget.js"></script>
</body>
</html>
