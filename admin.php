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

/* =========================
   SALES METRICS
========================= */

/* TODAY SALES */
$SQL1 = "
SELECT SUM(TOTAL_AMOUNT) AS TODAY_SALES
FROM ORDER_TABLE
WHERE CONVERT(date, ORDER_DATE) = CONVERT(date, GETDATE())
";
$result1 = sqlsrv_query($conn, $SQL1);
$row1 = sqlsrv_fetch_array($result1);
$todaySales = $row1['TODAY_SALES'];
if ($todaySales == null) { $todaySales = 0; }

/* WEEK SALES */
$SQL2 = "
SELECT SUM(TOTAL_AMOUNT) AS WEEK_SALES
FROM ORDER_TABLE
WHERE ORDER_DATE >= DATEADD(day, -6, GETDATE())
";
$result2 = sqlsrv_query($conn, $SQL2);
$row2 = sqlsrv_fetch_array($result2);
$weekSales = $row2['WEEK_SALES'];
if ($weekSales == null) { $weekSales = 0; }

/* MONTH SALES */
$SQL3 = "
SELECT SUM(TOTAL_AMOUNT) AS MONTH_SALES
FROM ORDER_TABLE
WHERE MONTH(ORDER_DATE) = MONTH(GETDATE())
AND YEAR(ORDER_DATE) = YEAR(GETDATE())
";
$result3 = sqlsrv_query($conn, $SQL3);
$row3 = sqlsrv_fetch_array($result3);
$monthSales = $row3['MONTH_SALES'];
if ($monthSales == null) { $monthSales = 0; }

/* TOTAL ORDERS */
$SQL4 = "SELECT COUNT(*) AS TOTAL_ORDERS FROM ORDER_TABLE";
$result4 = sqlsrv_query($conn, $SQL4);
$row4 = sqlsrv_fetch_array($result4);
$totalOrders = $row4['TOTAL_ORDERS'];

/* BEST SELLER */
$SQL5 = "
SELECT TOP 1 PRODUCT_ID, SUM(QUANTITY) AS SOLD
FROM ORDER_ITEMS
GROUP BY PRODUCT_ID
ORDER BY SOLD DESC
";
$result5 = sqlsrv_query($conn, $SQL5);
$row5 = sqlsrv_fetch_array($result5);

if ($row5) {
    $pid = $row5['PRODUCT_ID'];
    $bestSold = $row5['SOLD'];

    $SQLname = "SELECT PRODUCT_NAME FROM PRODUCT WHERE PRODUCT_ID = $pid";
    $resultName = sqlsrv_query($conn, $SQLname);
    $rowName = sqlsrv_fetch_array($resultName);
    $bestProduct = $rowName['PRODUCT_NAME'];
} else {
    $bestProduct = "No sales yet";
    $bestSold = 0;
}

/* =========================
   LAST 7 DAYS SALES
========================= */

$SQLdays = "
SELECT CONVERT(varchar, ORDER_DATE, 23) AS DAYDATE,
       SUM(TOTAL_AMOUNT) AS DAYTOTAL
FROM ORDER_TABLE
WHERE ORDER_DATE >= DATEADD(day, -6, CONVERT(date, GETDATE()))
GROUP BY CONVERT(varchar, ORDER_DATE, 23)
ORDER BY DAYDATE ASC
";

$resultDays = sqlsrv_query($conn, $SQLdays);

$dayLabels = [];
$dayTotals = [];

while ($rowDay = sqlsrv_fetch_array($resultDays)) {
    $dayLabels[] = $rowDay['DAYDATE'];
    $dayTotals[] = $rowDay['DAYTOTAL'];
}

$dayLabelsJS = "'" . implode("','", $dayLabels) . "'";
$dayTotalsJS = implode(",", $dayTotals);

?>

<!DOCTYPE html>
<html>
<head>
    <title>ADMIN DASHBOARD</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">

    <link rel="stylesheet" href="admindash.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
<!------- SIDEBAR ------->
<div class="sidebar">
    <div class="sidebar-logo">
        <img src="images/logo.png">
        <h4>Café Verde</h4>
    </div>

    <a class="sidebar-section" data-bs-toggle="collapse" href="#productsMenu">
        <i class="bi bi-bag-fill"></i> Products
        <i class="bi bi-caret-down-fill float-end"></i>
    </a>
    <div class="collapse" id="productsMenu">
        <a href="viewproducts.php" class="sub-link">View Products</a>
        <a href="addproducts.html" class="sub-link">Add Product</a>
    </div>

    <a class="sidebar-section" data-bs-toggle="collapse" href="#reportsMenu">
        <i class="bi bi-bar-chart-line-fill"></i> Reports
        <i class="bi bi-caret-down-fill float-end"></i>
    </a>
    <div class="collapse" id="reportsMenu">
        <a href="viewreports.php" class="sub-link">Sales Report</a>
    </div>

    <a href="vieworders.php">
        <i class="bi bi-receipt-cutoff"></i> Orders
    </a>

    <a href="cafelogin.php" class="text-danger">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>
</div>

<div class="main-content">


<!----------- CHART / DATA SA DASHBOAR -------->
    <div class="dashboard-header">
        <h2>ADMIN DASHBOARD</h2>
    </div>

    <div class="row mb-4">

        <div class="col-md-3 mb-3">
            <div class="card p-3">
                <h5>Today's Sales</h5>
                <h3>₱<?= $todaySales ?></h3>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card p-3">
                <h5>This Week</h5>
                <h3>₱<?= $weekSales ?></h3>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card p-3">
                <h5>This Month</h5>
                <h3>₱<?= $monthSales ?></h3>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card p-3">
                <h5>Total Orders</h5>
                <h3><?= $totalOrders ?></h3>
            </div>
        </div>

        <div class="col-md-12 mb-3">
            <div class="card p-3">
                <h5>Best Seller</h5>
                <h4><?= $bestProduct ?> (<?= $bestSold ?> sold)</h4>
            </div>
        </div>

    </div>

    <div class="row">

        <div class="col-md-6 mb-4">
            <div class="chart-card">
                <h4>Sales Overview</h4>
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="chart-card">
                <h4>Daily Sales (Last 7 Days)</h4>
                <canvas id="lineChart"></canvas>
            </div>
        </div>

    </div>

</div>

<script>
new Chart(document.getElementById('salesChart'), {
    type: 'bar',
    data: {
        labels: ['Today', 'This Week', 'This Month'],
        datasets: [{
            label: 'Sales (₱)',
            data: [<?= $todaySales ?>, <?= $weekSales ?>, <?= $monthSales ?>]
        }]
    }
});
</script>

<script>
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: {
        labels: [<?= $dayLabelsJS ?>],
        datasets: [{
            label: 'Daily Sales (₱)',
            data: [<?= $dayTotalsJS ?>],
            borderWidth: 3,
            fill: false,
            tension: 0.2
        }]
    }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
