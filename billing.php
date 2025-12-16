<?php
session_start();
$serverName = "MSI\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "PROJECT",
    "Uid" => "",
    "PWD" => ""
];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if (!$conn) {
    die(print_r(sqlsrv_errors(), true));
}

/* ================= ACCESS CHECK ================= */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: orderpage.php");
    exit;
}

if (empty($_SESSION['cart']) && !isset($_POST['confirm'])) {
    header("Location: orderpage.php");
    exit;
}

/* ================= LOAD CART ================= */
$subtotal = 0;
$items = [];

foreach ($_SESSION['cart'] as $pid => $qty) {

    $stmt = sqlsrv_query(
        $conn,
        "SELECT PRODUCT_NAME, PRODUCT_PRICE FROM PRODUCT WHERE PRODUCT_ID = ?",
        [$pid]
    );

    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $p = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    $lineTotal = $p['PRODUCT_PRICE'] * $qty;
    $subtotal += $lineTotal;

    $items[] = [
        'name'  => $p['PRODUCT_NAME'],
        'qty'   => $qty,
        'total' => $lineTotal
    ];
}

/* ================= CONFIRM PAYMENT ================= */
if (isset($_POST['confirm'])) {

    $paymentMethod = $_POST['payment_method'];
    $dineOption    = $_POST['dine_option'];
    $discountType  = floatval($_POST['discountType']);

    $discountAmount = $subtotal * $discountType;
    $totalPayable   = $subtotal - $discountAmount;

    $cash   = floatval($_POST['cash']);
    $change = $cash - $totalPayable;

    if ($cash < $totalPayable) {
        die("Insufficient cash.");
    }

    /* INSERT ORDER */
    $sql = "
        INSERT INTO ORDER_TABLE
        (
            ORDER_DATE,
            PAYMENT_METHOD,
            SUBTOTAL,
            DISCOUNT_TYPE,
            DISCOUNT_AMOUNT,
            TOTAL_AMOUNT,
            CASH,
            CHANGE,
            DINE_OPTION,
            STATUS
        )
        OUTPUT INSERTED.ORDER_ID
        VALUES (GETDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = sqlsrv_query($conn, $sql, [
        $paymentMethod,
        $subtotal,
        $discountType,
        $discountAmount,
        $totalPayable,
        $cash,
        $change,
        $dineOption,
        'Pending'
    ]);

    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $orderID = $row['ORDER_ID'];

    /* INSERT ORDER ITEMS */
    foreach ($_SESSION['cart'] as $pid => $qty) {

        $priceRow = sqlsrv_fetch_array(
            sqlsrv_query(
                $conn,
                "SELECT PRODUCT_PRICE FROM PRODUCT WHERE PRODUCT_ID = ?",
                [$pid]
            ),
            SQLSRV_FETCH_ASSOC
        );

        sqlsrv_query($conn, "
            INSERT INTO ORDER_ITEMS
            (ORDER_ID, PRODUCT_ID, QUANTITY, TOTAL)
            VALUES (?, ?, ?, ?)
        ", [
            $orderID,
            $pid,
            $qty,
            $priceRow['PRODUCT_PRICE'] * $qty
        ]);
    }

    $_SESSION['last_order_id'] = $orderID;
    unset($_SESSION['cart']);

    header("Location: receipt.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Billing</title>
    <link rel="stylesheet" href="billing.css">
</head>
<body>

<!--TOP NAV -->

<div class="top-nav">
    <div class="nav-left">
        <img src="images/logo.png" class="nav-logo">
        <span class="nav-title">Café Verde</span>
        <span class="nav-mode">Cashier</span>
    </div>

    <a href="orderpage.php" class="nav-back">
        <i class="bi bi-arrow-left"></i> Back to Order Menu
    </a>
</div>

<form method="post">

<div class="billing-container">

<!-- SUMMARY -->
<div class="summary-box">
    <h2>Order Summary</h2>

    <?php foreach ($items as $item) { ?>
        <div class="row">
            <span><?= $item['name'] ?> × <?= $item['qty'] ?></span>
            <strong>₱<?= number_format($item['total'],2) ?></strong>
        </div>
    <?php } ?>

    <hr>

    <div class="row">
        <span>Subtotal</span>
        <strong>₱<?= number_format($subtotal,2) ?></strong>
    </div>

    <div class="row">
        <span>Discount</span>
        <strong id="discount">₱0.00</strong>
    </div>

    <div class="row total">
        <span>Total</span>
        <strong id="total">₱<?= number_format($subtotal,2) ?></strong>
    </div>
</div>

<!-- PAYMENT -->
<div class="payment-box">
    <h2>Payment</h2>

    <label>Payment Method</label>
    <label><input type="radio" name="payment_method" value="Cash" checked> Cash</label>
    <label><input type="radio" name="payment_method" value="GCash"> GCash</label>

    <label>Dine Option</label>
    <label><input type="radio" name="dine_option" value="Dine-In" checked> Dine-In</label>
    <label><input type="radio" name="dine_option" value="Take-Out"> Take-Out</label>

    <label>Discount</label>
    <label><input type="radio" name="discountType" value="0" checked> None</label>
    <label><input type="radio" name="discountType" value="0.10"> Student</label>
    <label><input type="radio" name="discountType" value="0.20"> PWD / Senior</label>

    <label>Cash Received (₱)</label>
    <input type="number" name="cash" id="cash">

    <div class="row">
        <span>Change</span>
        <strong id="change">₱0.00</strong>
    </div>

    <input type="hidden" name="total" id="totalInput">

    <button type="submit" name="confirm" id="confirmBtn" disabled>
        Confirm Payment
    </button>
</div>

</div>
</form>

<script>
const subtotal = <?= $subtotal ?>;
const radios = document.querySelectorAll("input[name='discountType']");
const cashInput = document.getElementById("cash");
const confirmBtn = document.getElementById("confirmBtn");

function compute() {
    let rate = 0;
    radios.forEach(r => { if (r.checked) rate = parseFloat(r.value); });

    const discount = subtotal * rate;
    const total = subtotal - discount;
    const cash = parseFloat(cashInput.value) || 0;
    const change = cash - total;

    document.getElementById("discount").innerText = "₱" + discount.toFixed(2);
    document.getElementById("total").innerText = "₱" + total.toFixed(2);
    document.getElementById("change").innerText = cash >= total ? "₱" + change.toFixed(2) : "₱0.00";
    document.getElementById("totalInput").value = total;

    confirmBtn.disabled = cash < total;
}

radios.forEach(r => r.addEventListener("change", compute));
cashInput.addEventListener("input", compute);
compute();
</script>

</body>
</html>
