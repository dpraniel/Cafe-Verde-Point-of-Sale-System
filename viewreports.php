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

/* FILTERING */

$filter = "today";
if (isset($_GET['filter'])) {
    $filter = $_GET['filter'];
}

if ($filter == "today") {
    $dateSQL = "CONVERT(date, o.ORDER_DATE) = CONVERT(date, GETDATE())";
}
elseif ($filter == "yesterday") {
    $dateSQL = "CONVERT(date, o.ORDER_DATE) = CONVERT(date, DATEADD(day,-1,GETDATE()))";
}
elseif ($filter == "week") {
    $dateSQL = "DATEPART(week, o.ORDER_DATE) = DATEPART(week, GETDATE())
                AND DATEPART(year, o.ORDER_DATE) = DATEPART(year, GETDATE())";
}
elseif ($filter == "month") {
    $dateSQL = "MONTH(o.ORDER_DATE) = MONTH(GETDATE())
                AND YEAR(o.ORDER_DATE) = YEAR(GETDATE())";
}
else {
    $dateSQL = "1=1";
}

/* FILTERED SALES */
$SQLfilter = "
    SELECT SUM(oi.TOTAL) AS FILTER_SALES
    FROM ORDER_ITEMS oi
    JOIN ORDER_TABLE o ON oi.ORDER_ID = o.ORDER_ID
    WHERE $dateSQL
";
$resultF = sqlsrv_query($conn, $SQLfilter);
$rowF = sqlsrv_fetch_array($resultF);
$filterSales = $rowF['FILTER_SALES'];
if ($filterSales == null) { $filterSales = 0; }


/* TODAY */
$SQLtoday = "
SELECT SUM(TOTAL_AMOUNT) AS TODAY_SALES
FROM ORDER_TABLE
WHERE CONVERT(date, ORDER_DATE) = CONVERT(date, GETDATE())
";
$rowToday = sqlsrv_fetch_array(sqlsrv_query($conn, $SQLtoday));
$todaySales = $rowToday['TODAY_SALES'];
if ($todaySales == null) { $todaySales = 0; }

/* YESTERDAY */
$SQLy = "
SELECT SUM(oi.TOTAL) AS YDAY_SALES
FROM ORDER_ITEMS oi
JOIN ORDER_TABLE o ON oi.ORDER_ID = o.ORDER_ID
WHERE CONVERT(date, o.ORDER_DATE) = CONVERT(date, DATEADD(day,-1,GETDATE()))
";
$rowY = sqlsrv_fetch_array(sqlsrv_query($conn, $SQLy));
$ydaySales = $rowY['YDAY_SALES'];
if ($ydaySales == null) { $ydaySales = 0; }

/* WEEK */
$SQLweek = "
SELECT SUM(TOTAL_AMOUNT) AS WEEK_SALES
FROM ORDER_TABLE
WHERE ORDER_DATE >= DATEADD(day, -6, GETDATE())
";
$rowWeek = sqlsrv_fetch_array(sqlsrv_query($conn, $SQLweek));
$weekSales = $rowWeek['WEEK_SALES'];
if ($weekSales == null) { $weekSales = 0; }

/* MONTH */
$SQLmonth = "
SELECT SUM(TOTAL_AMOUNT) AS MONTH_SALES
FROM ORDER_TABLE
WHERE MONTH(ORDER_DATE) = MONTH(GETDATE())
AND YEAR(ORDER_DATE) = YEAR(GETDATE())
";
$rowMonth = sqlsrv_fetch_array(sqlsrv_query($conn, $SQLmonth));
$monthSales = $rowMonth['MONTH_SALES'];
if ($monthSales == null) { $monthSales = 0; }

/* TOTAL ORDERS */
$rowOrders = sqlsrv_fetch_array(
    sqlsrv_query($conn, "SELECT COUNT(*) AS TOTAL_ORDERS FROM ORDER_TABLE")
);
$totalOrders = $rowOrders['TOTAL_ORDERS'];

/* BEST SELLER */
$SQLbest = "
SELECT TOP 1 PRODUCT_ID, SUM(QUANTITY) AS SOLD
FROM ORDER_ITEMS
GROUP BY PRODUCT_ID
ORDER BY SOLD DESC
";
$rowBest = sqlsrv_fetch_array(sqlsrv_query($conn, $SQLbest));

if ($rowBest) {
    $pid = $rowBest['PRODUCT_ID'];
    $bestSold = $rowBest['SOLD'];

    $rowProd = sqlsrv_fetch_array(
        sqlsrv_query($conn, "SELECT PRODUCT_NAME FROM PRODUCT WHERE PRODUCT_ID = $pid")
    );
    $bestProduct = $rowProd['PRODUCT_NAME'];
} else {
    $bestProduct = "No sales yet";
    $bestSold = 0;
}


$dayMap = [];

/* CREATE LAST 7 DAYS */
for ($i = 6; $i >= 0; $i--) {
    $date = date("Y-m-d", strtotime("-$i days"));
    $dayMap[$date] = 0;
}

$SQLdays = "
SELECT CONVERT(date, ORDER_DATE) AS OrderDay,
       SUM(TOTAL_AMOUNT) AS DayTotal
FROM ORDER_TABLE
WHERE ORDER_DATE >= DATEADD(day, -6, CONVERT(date, GETDATE()))
GROUP BY CONVERT(date, ORDER_DATE)
";
$resDays = sqlsrv_query($conn, $SQLdays);

while ($rowDay = sqlsrv_fetch_array($resDays, SQLSRV_FETCH_ASSOC)) {
    $day = $rowDay['OrderDay']->format('Y-m-d');
    $dayMap[$day] = $rowDay['DayTotal'];
}

$dayLabelsJS = "'" . implode("','", array_keys($dayMap)) . "'";
$dayTotalsJS = implode(",", array_values($dayMap));

?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Report</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="viewreports.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-logo">
        <img src="images/logo.png">
        <h4>Café Verde</h4>
    </div>

    <a href="admin.php"><i class="bi bi-house-door-fill"></i> Dashboard</a>

    <a class="sidebar-section" data-bs-toggle="collapse" href="#productsMenu">
        <i class="bi bi-bag-fill"></i> Products
    </a>
    <div class="collapse" id="productsMenu">
        <a href="viewproducts.php" class="sub-link">View Products</a>
        <a href="addproducts.html" class="sub-link">Add Product</a>
    </div>

    <a class="sidebar-section" data-bs-toggle="collapse" href="#reportsMenu">
        <i class="bi bi-bar-chart-line-fill"></i> Reports
    </a>
    <div class="collapse" id="reportsMenu">
        <a href="viewreports.php" class="sub-link">Sales Report</a>
    </div>

    <a href="vieworders.php"><i class="bi bi-receipt-cutoff"></i> Orders</a>

    <a href="cafelogin.php" class="text-danger">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">

    <div class="dashboard-header">
        <h2>SALES REPORT AND ANALYTICS</h2>
        <span>Sales Overview</span>
    </div>

    <form method="GET" class="d-flex gap-2 mb-4">
        <select name="filter" class="form-select" style="width:200px;">
            <option value="today" <?= $filter=='today'?'selected':'' ?>>Today</option>
            <option value="yesterday" <?= $filter=='yesterday'?'selected':'' ?>>Yesterday</option>
            <option value="week" <?= $filter=='week'?'selected':'' ?>>This Week</option>
            <option value="month" <?= $filter=='month'?'selected':'' ?>>This Month</option>
        </select>
        <button class="btn btn-success">Apply</button>
    </form>

    <button class="btn btn-success mb-4" onclick="window.print()">
        <i class="bi bi-printer"></i> Print Report
    </button>

    <div class="row g-3">

        <?php if ($filter != "today"): ?>
        <div class="col-md-3">
            <div class="card p-3">
                <h5>Filtered Sales</h5>
                <h3>₱<?= number_format($filterSales,2) ?></h3>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-md-3"><div class="card p-3"><h5>Today</h5><h3>₱<?= number_format($todaySales,2) ?></h3></div></div>
        <div class="col-md-3"><div class="card p-3"><h5>Yesterday</h5><h3>₱<?= number_format($ydaySales,2) ?></h3></div></div>
        <div class="col-md-3"><div class="card p-3"><h5>This Week</h5><h3>₱<?= number_format($weekSales,2) ?></h3></div></div>
        <div class="col-md-3"><div class="card p-3"><h5>This Month</h5><h3>₱<?= number_format($monthSales,2) ?></h3></div></div>

        <div class="col-md-12">
            <div class="card p-3">
                <h5>Best Seller</h5>
                <h4><?= $bestProduct ?> (<?= $bestSold ?> sold)</h4>
            </div>
        </div>

    </div>

    <div class="row mt-4 g-4">
        <div class="col-md-6">
            <canvas id="barChart"></canvas>
        </div>
        <div class="col-md-6">
            <canvas id="lineChart"></canvas>
        </div>
    </div>

</div>

<!-- JAVASCRIPT FOR CHART -->
<script>
new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
        labels: ['Yesterday', 'Today'],
        datasets: [{
            label: '₱ Sales',
            data: [<?= $ydaySales ?>, <?= $todaySales ?>],
            borderRadius: 8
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
