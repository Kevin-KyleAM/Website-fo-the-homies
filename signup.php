<?php
session_start();
include "db.php"; 

$message = "";
$message_type = ""; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    // Validation: ensure all fields are filled
    if (empty($full_name) || empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
        $message_type = "error";
    } else {
        // Check if the email already exists to avoid duplicates
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) {
            $message = "Registration failed. Please try again.";
            $message_type = "error";
        } else {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) > 0) {
                $message = "This email is already registered.";
                $message_type = "error";
                mysqli_stmt_close($stmt);
            } else {
                mysqli_stmt_close($stmt);

                // Securely hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $insert = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)");
                if (!$insert) {
                    $message = "Registration failed. Please try again.";
                    $message_type = "error";
                } else {
                    mysqli_stmt_bind_param($insert, "sss", $full_name, $email, $hashed_password);
                    if (mysqli_stmt_execute($insert)) {
                        $message = "Account created! <a href='login.php' style='color:#155724; font-weight:bold;'>Login here</a>";
                        $message_type = "success";
                    } else {
                        error_log("Database Error: " . mysqli_stmt_error($insert));
                        $message = "Registration failed. Please check your database connection.";
                        $message_type = "error";
                    }
                    mysqli_stmt_close($insert);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up | FArNorth Rentals</title>
    <link rel="stylesheet" href="stylesheet.css"> <style>
        .auth-container { max-width: 400px; margin: 80px auto; padding: 30px; background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .auth-container h2 { text-align: center; color: #333; margin-bottom: 20px; }
        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .input-group input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; }
        .auth-btn { width: 100%; padding: 12px; background: #100e10; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .message { text-align: center; padding: 10px; margin-bottom: 15px; border-radius: 5px; font-size: 14px; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>

<div class="auth-container">
    <h2>Create Account</h2>
    
    <?php if($message): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form action="signup.php" method="POST">
        <div class="input-group">
            <label>Full Name</label>
            <input type="text" name="full_name" required placeholder="Juan Dela Cruz">
        </div>
        <div class="input-group">
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="juan@example.com">
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="Create a password">
        </div>
        <button type="submit" class="auth-btn">Sign Up</button>
    </form>
    
    <p style="text-align:center; margin-top:20px;">
        Already have an account? <a href="login.php" style="color:#100e10; font-weight:bold;">Login</a>
    </p>
</div>

<footer class="site-footer">
    <div class="footer-wrap">
        <span>&copy; 2026 FarNorth Rentals. All rights reserved.</span>
    </div>
</footer>

<script defer src="faq/widget.js"></script>
</body>
</html>
