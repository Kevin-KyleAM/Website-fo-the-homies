<?php
session_start();
include "db.php";

// 1. I-check kung ang user ay naka-login
if (!isset($_SESSION['user_id'])) {
    echo "<script>
            alert('Please login first to rent a car.');
            window.location.href = 'login.php';
          </script>";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : 0;
    $car_name = '';
    $price = 0;

    $posted_car_name = isset($_POST['car_name']) ? (string)$_POST['car_name'] : '';
    $posted_price = isset($_POST['price']) ? (float)$_POST['price'] : 0;

    if ($car_id > 0) {
        $car_query = "SELECT id, brand, model, year, price_per_day, sale_price, availability FROM cars WHERE id = $car_id LIMIT 1";
        $car_result = mysqli_query($conn, $car_query);
        if ($car_result && mysqli_num_rows($car_result) > 0) {
            $car = mysqli_fetch_assoc($car_result);
            $car_id = (int)$car['id'];
            $car_name = trim($car['brand'] . ' ' . $car['model']);
            $price = $car['sale_price'] !== null ? $car['sale_price'] : $car['price_per_day'];

            $availability_value = strtolower(trim((string)($car['availability'] ?? '')));
            if (!($availability_value === '1' || $availability_value === 'available')) {
                echo "<script>
                        alert('Sorry, this car is not available right now.');
                        window.location.href = 'fleet.php';
                      </script>";
                exit();
            }
        }
    }

    if ($car_id <= 0 && $posted_car_name !== '') {
        $safe_name = mysqli_real_escape_string($conn, $posted_car_name);
        $car_query = "SELECT id, brand, model, year, price_per_day, sale_price, availability FROM cars WHERE CONCAT(brand, ' ', model) = '$safe_name' LIMIT 1";
        $car_result = mysqli_query($conn, $car_query);
        if ($car_result && mysqli_num_rows($car_result) > 0) {
            $car = mysqli_fetch_assoc($car_result);
            $car_id = (int)$car['id'];
            $car_name = trim($car['brand'] . ' ' . $car['model']);
            $price = $car['sale_price'] !== null ? $car['sale_price'] : $car['price_per_day'];

            $availability_value = strtolower(trim((string)($car['availability'] ?? '')));
            if (!($availability_value === '1' || $availability_value === 'available')) {
                echo "<script>
                        alert('Sorry, this car is not available right now.');
                        window.location.href = 'fleet.php';
                      </script>";
                exit();
            }
        }
    }

    if ($car_name === '' || $price <= 0) {
        $car_name = $posted_car_name;
        $price = $posted_price;
    }

    if ($car_id <= 0) {
        echo "<script>
                alert('Car not found in the database. Please rent from the Fleet page.');
                window.location.href = 'fleet.php';
              </script>";
        exit();
    }

    $_SESSION['pending_car_id'] = (int)$car_id;
    echo "<script>
            alert('Success! Choose a payment method for $car_name.');
            window.location.href = 'paymentmethod.php';
          </script>";
    exit();
}
?>
