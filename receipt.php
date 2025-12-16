<?php
session_start();

/* CHECJER NG CART KUNG MAY LAMAN OR WALA= */

if (!isset($_SESSION['last_order_id'])) {
    header("Location: orderpage.php");
    exit;
}

$orderID = $_SESSION['last_order_id'];


$serverName = "MSI\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "PROJECT",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn == false) {
    die("Connection Error");
}

/* LOAD ORDER DETAILS GALING SA BILLING TO*/

$orderSQL = "
    SELECT ORDER_ID, ORDER_DATE, PAYMENT_METHOD, TOTAL_AMOUNT,
           DINE_OPTION, CASH, CHANGE, DISCOUNT_AMOUNT
    FROM ORDER_TABLE
    WHERE ORDER_ID = ?
";

$orderStmt = sqlsrv_query($conn, $orderSQL, array($orderID));
$order = sqlsrv_fetch_array($orderStmt, SQLSRV_FETCH_ASSOC);

if ($order == false) {
    die("Order not found.");
}

/* LOAD ORDER ITEMS */

$itemSQL = "
    SELECT P.PRODUCT_NAME, OI.QUANTITY, OI.TOTAL
    FROM ORDER_ITEMS OI
    JOIN PRODUCT P ON OI.PRODUCT_ID = P.PRODUCT_ID
    WHERE OI.ORDER_ID = ?
";

$itemStmt = sqlsrv_query($conn, $itemSQL, array($orderID));

/*FORMAT DATE */

$orderDate = "";
if ($order['ORDER_DATE'] instanceof DateTime) {
    $orderDate = $order['ORDER_DATE']->format("Y-m-d");
}

/*COMPUTE SUBTOTAL */

$subtotal = $order['TOTAL_AMOUNT'] + $order['DISCOUNT_AMOUNT'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Receipt | Café Verde</title>
    <link rel="stylesheet" href="receipt.css">
</head>

<body>

<div class="receipt">

    <!-- HEADER -->
    <div class="receipt-header">
        <img src="images/logo.png" class="logo">
        <h2>Café Verde</h2>
        <p>Official Receipt</p>
    </div>

    <!-- ORDER INFO -->
    <div class="receipt-info">
        <span>Order #: <?php echo $orderID; ?></span>
        <span><?php echo $orderDate; ?></span>
    </div>

    <!-- META INFO -->
    <div class="receipt-meta">
        <div><strong>Dine:</strong> <?php echo strtoupper($order['DINE_OPTION']); ?></div>
        <div><strong>Payment:</strong> <?php echo strtoupper($order['PAYMENT_METHOD']); ?></div>
    </div>

    <hr>

    <!-- ITEMS -->
    <?php while ($item = sqlsrv_fetch_array($itemStmt, SQLSRV_FETCH_ASSOC)) { ?>
        <div class="item-row">
            <span>
                <?php echo $item['PRODUCT_NAME']; ?> × <?php echo $item['QUANTITY']; ?>
            </span>
            <strong>
                ₱<?php echo number_format($item['TOTAL'], 2); ?>
            </strong>
        </div>
    <?php } ?>

    <hr>

    <!-- TOTALS -->
    <div class="row">
        <span>Subtotal</span>
        <strong>₱<?php echo number_format($subtotal, 2); ?></strong>
    </div>

    <?php if ($order['DISCOUNT_AMOUNT'] > 0) { ?>
    <div class="row">
        <span>Discount</span>
        <strong>- ₱<?php echo number_format($order['DISCOUNT_AMOUNT'], 2); ?></strong>
    </div>
    <?php } ?>

    <div class="row total">
        <span>Total</span>
        <strong>₱<?php echo number_format($order['TOTAL_AMOUNT'], 2); ?></strong>
    </div>

    <?php
    $paymentMethod = strtolower($order['PAYMENT_METHOD']);
    if ($paymentMethod == "cash") {
    ?>
        <div class="row">
            <span>Cash</span>
            <strong>₱<?php echo number_format($order['CASH'], 2); ?></strong>
        </div>

        <div class="row">
            <span>Change</span>
            <strong>₱<?php echo number_format($order['CHANGE'], 2); ?></strong>
        </div>
    <?php } ?>

    <hr>

    <p class="thank-you">Wait a minute, kapeng mainit!</p>

    <!-- ACTIONS -->
    <div class="receipt-actions">
        <button onclick="window.print()">Print Receipt</button>
        <a href="orderpage.php">New Order</a>
    </div>

</div>

</body>
</html>
