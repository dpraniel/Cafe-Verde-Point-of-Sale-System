<?php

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

/* ================= FILTER VALUES ================= */

$search  = "";
$payment = "";
$dine    = "";
$statusF = "";
$sort    = "DESC";

if (isset($_GET['search'])) {
    $search = $_GET['search'];
}

if (isset($_GET['payment'])) {
    $payment = $_GET['payment'];
}

if (isset($_GET['dine'])) {
    $dine = $_GET['dine'];
}

if (isset($_GET['status'])) {
    $statusF = $_GET['status'];
}

if (isset($_GET['sort'])) {
    $sort = $_GET['sort'];
}

/* ================= QUERY ================= */

$SQL = "SELECT * FROM ORDER_TABLE WHERE 1=1";

if ($search != "") {
    $SQL .= " AND ORDER_ID LIKE '%$search%'";
}

if ($payment != "") {
    $SQL .= " AND PAYMENT_METHOD = '$payment'";
}

if ($dine != "") {
    $SQL .= " AND DINE_OPTION = '$dine'";
}

if ($statusF != "") {
    $SQL .= " AND STATUS = '$statusF'";
}

$SQL .= " ORDER BY ORDER_ID $sort";

$orders = sqlsrv_query($conn, $SQL);

?>
<!DOCTYPE html>
<html>
<head>
    <title>View Orders</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="orders.css">
</head>

<body>

<div class="container mt-4">

<!-- ================= TOP BAR ================= -->
<div class="orders-topbar">
    <div class="orders-title">
        <img src="images/logo.png" class="orders-logo">
        <h2>ORDERS</h2>
    </div>

    <a href="admin.php" class="nav-btn">
        ← Back to Dashboard
    </a>
</div>

<!-- ================= FILTER BAR ================= -->
<form method="GET" class="filter-box shadow-sm p-3 rounded bg-white mb-4">
    <div class="row g-3">

        <div class="col-md-3">
            <input type="text" name="search" class="form-control"
                   placeholder="Search Order ID..."
                   value="<?php echo $search; ?>">
        </div>

        <div class="col-md-2">
            <select name="payment" class="form-select">
                <option value="">Payment</option>
                <option value="Cash"  <?php if ($payment=="Cash") echo "selected"; ?>>Cash</option>
                <option value="GCash" <?php if ($payment=="GCash") echo "selected"; ?>>GCash</option>
            </select>
        </div>

        <div class="col-md-2">
            <select name="dine" class="form-select">
                <option value="">Dine Option</option>
                <option value="Dine-In"  <?php if ($dine=="Dine-In") echo "selected"; ?>>Dine-In</option>
                <option value="Take-Out" <?php if ($dine=="Take-Out") echo "selected"; ?>>Take-Out</option>
            </select>
        </div>

        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Status</option>
                <option value="Pending"   <?php if ($statusF=="Pending") echo "selected"; ?>>Pending</option>
                <option value="Completed" <?php if ($statusF=="Completed") echo "selected"; ?>>Completed</option>
            </select>
        </div>

        <div class="col-md-2">
            <select name="sort" class="form-select">
                <option value="DESC" <?php if ($sort=="DESC") echo "selected"; ?>>Newest</option>
                <option value="ASC"  <?php if ($sort=="ASC") echo "selected"; ?>>Oldest</option>
            </select>
        </div>

        <div class="col-md-1">
            <button class="btn btn-success w-100">Go</button>
        </div>

    </div>
</form>

<!-- ================= ORDER LIST ================= -->
<?php
while ($order = sqlsrv_fetch_array($orders)) {

    $orderid = $order['ORDER_ID'];
    $pay     = $order['PAYMENT_METHOD'];
    $total   = $order['TOTAL_AMOUNT'];
    $dineOpt = $order['DINE_OPTION'];
    $status  = $order['STATUS'];
    $date    = $order['ORDER_DATE'];
?>

<div class="order-card <?php if ($status=="Pending") echo "pending"; ?>">

    <div class="order-header">
        <h5>Order #<?php echo $orderid; ?></h5>

        <?php if ($status == "Pending") { ?>
            <span class="badge bg-warning text-dark">Pending</span>
        <?php } else { ?>
            <span class="badge bg-success">Completed</span>
        <?php } ?>
    </div>

    <div>Date: <?php echo $date->format("Y-m-d"); ?></div>
    <div>Payment: <?php echo $pay; ?></div>
    <div>Dine Option: <?php echo $dineOpt; ?></div>

    <div class="order-total">
        Total: ₱<?php echo number_format($total,2); ?>
    </div>

    <hr>

    <div class="items-title">Items:</div>

<?php
    $SQLitems = "SELECT * FROM ORDER_ITEMS WHERE ORDER_ID = $orderid";
    $items = sqlsrv_query($conn, $SQLitems);

    while ($item = sqlsrv_fetch_array($items)) {

        $pid = $item['PRODUCT_ID'];
        $qty = $item['QUANTITY'];
        $lineTotal = $item['TOTAL'];

        $SQLname = "SELECT PRODUCT_NAME FROM PRODUCT WHERE PRODUCT_ID = $pid";
        $resName = sqlsrv_query($conn, $SQLname);
        $rowName = sqlsrv_fetch_array($resName);
        $productname = $rowName['PRODUCT_NAME'];
?>
        <div>
            - <?php echo $productname; ?>
            (#<?php echo $qty; ?>)
            — ₱<?php echo number_format($lineTotal,2); ?>
        </div>
<?php } ?>

    <!-- ================= ACTION BUTTONS ================= -->
    <div class="order-actions">
        <?php if ($status == "Pending") { ?>
            <a href="markcomplete.php?id=<?php echo $orderid; ?>" 
               class="btn btn-success btn-sm">
                Mark as Completed
            </a>
        <?php } ?>

        <a href="deleteorder.php?id=<?php echo $orderid; ?>" 
           class="btn btn-danger btn-sm">
            Delete
        </a>
    </div>

</div>

<?php } ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
