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

/* GET PRODUCT ID */

if (!isset($_POST['productid'])) {
    header("Location: viewproducts.php");
    exit;
}

$productid = $_POST['productid'];

/* LOAD PRODUCT DATA */

$SQL = "SELECT * FROM PRODUCT WHERE PRODUCT_ID = $productid";
$result = sqlsrv_query($conn, $SQL);
$row = sqlsrv_fetch_array($result);

if (!$row) {
    die("Product not found.");
}

$productname = $row['PRODUCT_NAME'];
$price       = $row['PRODUCT_PRICE'];
$categoryid  = $row['CATEGORY_ID'];
$imagepath   = $row['PRODUCT_IMAGE'];

?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Product</title>

    <!-- BOOTSTRAP + ICONS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- SAME CSS AS ADD PRODUCT -->
    <link rel="stylesheet" href="addproduct.css">
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-logo">
        <img src="images/logo.png" alt="Cafe Logo">
        <h4>Café Verde</h4>
    </div>

    <a href="admin.php" class="sidebar-link">
        <i class="bi bi-house-door-fill"></i> Dashboard
    </a>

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

    <a href="vieworders.php" class="sidebar-link">
        <i class="bi bi-receipt-cutoff"></i> Orders
    </a>

    <a href="cafelogin.php" class="sidebar-link text-danger">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>
</div>

<!-- MAIN CONTENT -->
<div class="form-wrapper">
    <div class="form-card shadow-lg">

        <h2 class="form-title">Edit Product</h2>

        <form action="updateproducts.php" method="post" enctype="multipart/form-data">

            <input type="hidden" name="productid" value="<?php echo $productid; ?>">

            <label class="form-label">Product Name</label>
            <input type="text"
                   name="productname"
                   class="form-control"
                   value="<?php echo $productname; ?>"
                   required>

            <label class="form-label mt-3">Category</label>
            <select name="categoryid" class="form-select" required>
                <?php
                $C = "SELECT * FROM CATEGORY";
                $cat = sqlsrv_query($conn, $C);

                while ($catrow = sqlsrv_fetch_array($cat)) {
                    $cid = $catrow['CATEGORY_ID'];
                    $cname = $catrow['CATEGORY_NAME'];

                    $selected = "";
                    if ($cid == $categoryid) {
                        $selected = "selected";
                    }

                    echo "<option value='$cid' $selected>$cname</option>";
                }
                ?>
            </select>

            <label class="form-label mt-3">Price</label>
            <input type="number"
                   name="price"
                   class="form-control"
                   value="<?php echo $price; ?>"
                   step="0.01"
                   required>

            <label class="form-label mt-3">Current Image</label><br>
            <img id="previewImage"
                 src="<?php echo $imagepath; ?>"
                 width="140"
                 class="rounded shadow mb-3">

            <label class="form-label">Upload New Image</label>
            <input type="file"
                   name="productimage"
                   class="form-control"
                   accept="image/*"
                   onchange="previewFile(event)">

            <button type="submit" class="btn-submit mt-4">
                Update Product
            </button>
        </form>

    </div>
</div>

<script>
function previewFile(event) {
    const preview = document.getElementById("previewImage");
    const file = event.target.files[0];

    preview.src = URL.createObjectURL(file);
    preview.onload = function () {
        URL.revokeObjectURL(preview.src);
    };
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
