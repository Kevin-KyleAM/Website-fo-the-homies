<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "car_rental_db";

// Connect to MySQL
$conn = mysqli_connect($servername, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Ensure consistent encoding (supports emojis and prevents mojibake)
mysqli_set_charset($conn, "utf8mb4");
?>
