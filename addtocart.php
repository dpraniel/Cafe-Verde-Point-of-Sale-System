<?php
session_start();

$pid = $_POST['pid'];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_SESSION['cart'][$pid])) {
    $_SESSION['cart'][$pid] = $_SESSION['cart'][$pid] + 1;
} else {
    $_SESSION['cart'][$pid] = 1;
}

header("Location: orderpage.php");
?>
