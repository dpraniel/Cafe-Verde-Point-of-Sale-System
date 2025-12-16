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

/* PRODUCT COUNT*/

$countSQL = "SELECT COUNT(*) AS TOTAL FROM PRODUCT";
$countResult = sqlsrv_query($conn, $countSQL);
$countRow = sqlsrv_fetch_array($countResult);

$totalProducts = 0;
if ($countRow) {
    $totalProducts = $countRow["TOTAL"];
}

/* FILTER VALUES*/

$category = 0;
$sort = "";
$search = "";

if (isset($_POST['cat'])) {
    $category = $_POST['cat'];
}

if (isset($_POST['sortby'])) {
    $sort = $_POST['sortby'];
}

if (isset($_POST['search'])) {
    $search = $_POST['search'];
}

/* PRODUCT QUERY */

$SQL = "SELECT * FROM PRODUCT WHERE 1=1";

if ($category != 0) {
    $SQL .= " AND CATEGORY_ID = $category";
}

if ($search != "") {
    $SQL .= " AND PRODUCT_NAME LIKE '%$search%'";
}

if ($sort == "name") {
    $SQL .= " ORDER BY PRODUCT_NAME ASC";
}
elseif ($sort == "price") {
    $SQL .= " ORDER BY PRODUCT_PRICE ASC";
}
elseif ($sort == "category") {
    $SQL .= " ORDER BY CATEGORY_ID ASC";
}
else {
    $SQL .= " ORDER BY PRODUCT_ID ASC";
}

$result = sqlsrv_query($conn, $SQL);

?>
<!DOCTYPE html>
<html>
<head>
    <title>View Products</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="viewproducts.css">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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

    <a href="vieworders.php"><i class="bi bi-receipt-cutoff"></i> Orders</a>
    <a href="cafelogin.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">

    <!-- HEADER -->
    <div class="product-header">
        <div class="product-title">
            <h2>PRODUCT LIST</h2>
            <span><?php echo $totalProducts; ?> Products Available</span>
        </div>

        <a href="addproducts.html" class="add-btn">+ Add Product</a>
    </div>

    <!-- CATEGORY FILTER -->
    <form method="post" class="mb-3">
        <input type="hidden" name="search" value="<?php echo $search; ?>">
        <input type="hidden" name="sortby" value="<?php echo $sort; ?>">

        <div class="category-pills">
            <button name="cat" value="0" class="pill <?php if($category==0) echo 'active'; ?>">All</button>
            <button name="cat" value="1" class="pill <?php if($category==1) echo 'active'; ?>">Coffee</button>
            <button name="cat" value="2" class="pill <?php if($category==2) echo 'active'; ?>">Sandwiches</button>
            <button name="cat" value="3" class="pill <?php if($category==3) echo 'active'; ?>">Pastries</button>
            <button name="cat" value="4" class="pill <?php if($category==4) echo 'active'; ?>">Frappes</button>
        </div>
    </form>

    <!-- SEARCH + SORT -->
    <form method="post" class="search-sort-bar">
        <input type="hidden" name="cat" value="<?php echo $category; ?>">

        <input type="text" name="search" class="form-control search-input"
               placeholder="Search product..." value="<?php echo $search; ?>">

        <select name="sortby" class="form-select sort-select">
            <option value="name">Product Name</option>
            <option value="price">Price</option>
            <option value="category">Category</option>
        </select>

        <button class="btn apply-btn">Apply</button>
    </form>

    <!-- PRODUCT GRID -->
    <div class="row mt-4">

<?php
while ($row = sqlsrv_fetch_array($result)) {

    $productid   = $row['PRODUCT_ID'];
    $productname = $row['PRODUCT_NAME'];
    $price       = $row['PRODUCT_PRICE'];
    $img         = $row['PRODUCT_IMAGE'];
    $categoryid  = $row['CATEGORY_ID'];

    $catQ = sqlsrv_query($conn, "SELECT CATEGORY_NAME FROM CATEGORY WHERE CATEGORY_ID = $categoryid");
    $catData = sqlsrv_fetch_array($catQ);

    $categoryname = "Unknown";
    if ($catData) {
        $categoryname = $catData['CATEGORY_NAME'];
    }
?>

        <div class="col-md-4">
            <div class="card product-card">

                <img src="<?php echo $img; ?>" class="product-img">

                <div class="card-body product-info">
                    <h5><?php echo $productname; ?></h5>

                    <p>
                        Category: <?php echo $categoryname; ?><br>
                        Price: ₱<?php echo number_format($price,2); ?>
                    </p>

                    <div class="d-flex gap-2">
                        <form action="editproducts.php" method="post">
                            <input type="hidden" name="productid" value="<?php echo $productid; ?>">
                            <button class="btn-edit">Edit</button>
                        </form>

                        <form action="deleteproduct.php" method="post">
                            <input type="hidden" name="productid" value="<?php echo $productid; ?>">
                            <button class="btn-delete">Delete</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>

<?php
}
?>

    </div>
</div>

</body>
</html>
