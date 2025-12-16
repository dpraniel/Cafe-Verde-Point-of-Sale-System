<?php
session_start();

/* =========================
   BASIC CHECKS
========================= */

if (!isset($_POST['pid']) || !isset($_POST['action'])) {
    header("Location: cart.php");
    exit;
}

$pid    = $_POST['pid'];
$action = $_POST['action'];

/*CART INITIALIZATION */

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

/* MAKE SURE PRODUCT ID IS INTEGER */
$pid = intval($pid);

/* CART ACTIONS*/

if ($action == "add") {

    if (isset($_SESSION['cart'][$pid])) {
        $_SESSION['cart'][$pid] = $_SESSION['cart'][$pid] + 1;
    } else {
        $_SESSION['cart'][$pid] = 1;
    }
}

else if ($action == "minus") {

    if (isset($_SESSION['cart'][$pid])) {

        $_SESSION['cart'][$pid] = $_SESSION['cart'][$pid] - 1;

        if ($_SESSION['cart'][$pid] < 1) {
            unset($_SESSION['cart'][$pid]);
        }
    }
}

else if ($action == "remove") {

    if (isset($_SESSION['cart'][$pid])) {
        unset($_SESSION['cart'][$pid]);
    }
}

/* SAVE SESSION AND REDIRECT */
session_write_close();

header("Location: cart.php");
exit;
?>
