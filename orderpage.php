<?php
session_start();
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

/* ================= CATEGORY ================= */

if (!isset($_SESSION['cat'])) {
    $_SESSION['cat'] = 0;
}

if (isset($_POST['cat'])) {
    $_SESSION['cat'] = $_POST['cat'];
}

$category = $_SESSION['cat'];

/* ================= SEARCH & SORT ================= */

$search = "";
if (isset($_POST['search'])) {
    $search = $_POST['search'];
}

$sort = "";
if (isset($_POST['sortby'])) {
    $sort = $_POST['sortby'];
}

/* ================= CART INITIALIZE PARA MAGKAROON NG CART ================= */

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

/* ================= ADD FROM MODAL (QUANTITY MODAL) ================= */

if (isset($_POST['pid']) && isset($_POST['qty'])) {

    $pid = $_POST['pid'];
    $qty = $_POST['qty'];

    if (isset($_SESSION['cart'][$pid])) {
        $_SESSION['cart'][$pid] = $_SESSION['cart'][$pid] + $qty;
    } else {
        $_SESSION['cart'][$pid] = $qty;
    }

    $_SESSION['toast'] = "Item added to cart";
}

/* ================= CART ACTIONS ================= */

if (isset($_POST['add_qty'])) {
    $_SESSION['cart'][$_POST['add_qty']]++;
}

if (isset($_POST['minus_qty'])) {
    $pid = $_POST['minus_qty'];
    $_SESSION['cart'][$pid]--;

    if ($_SESSION['cart'][$pid] <= 0) {
        unset($_SESSION['cart'][$pid]);
    }
}

if (isset($_POST['remove'])) {
    unset($_SESSION['cart'][$_POST['remove']]);
}

/* ================= CART COUNT ================= */

$cartCount = 0;
foreach ($_SESSION['cart'] as $qty) {
    $cartCount = $cartCount + $qty;
}

/* ================= PRODUCTS QUERY ================= */

$SQL = "SELECT * FROM PRODUCT WHERE 1=1";

if ($category != 0) {
    $SQL .= " AND CATEGORY_ID = $category";
}

if ($search != "") {
    $SQL .= " AND PRODUCT_NAME LIKE '%$search%'";
}

if ($sort == "price") {
    $SQL .= " ORDER BY PRODUCT_PRICE ASC";
} else {
    $SQL .= " ORDER BY PRODUCT_NAME ASC";
}

$result = sqlsrv_query($conn, $SQL);

/* ================= PRODUCT COUNT ================= */

$countRes = sqlsrv_query($conn, "SELECT COUNT(*) AS CNT FROM PRODUCT");
$countRow = sqlsrv_fetch_array($countRes);
$totalProducts = $countRow['CNT'];

?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Page</title>
    <link rel="stylesheet" href="orderpage.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body>

<!-- ================= TOP NAV ================= -->
<div class="top-nav">
    <div class="nav-left">
        <img src="images/logo.png" class="nav-logo">
        <span class="nav-title">Café Verde</span>
        <span class="nav-mode">Cashier</span>
    </div>

    <a href="cashier.php" class="nav-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<!-- ================= MAIN ================= -->
<div class="content-area">

    <!-- CATEGORY -->
    <form method="post">
        <div class="category-bar">
            <?php
            $cats = array("All","Coffees","Sandwiches","Pastries","Frappes");

            foreach ($cats as $i => $c) {
                $active = "";
                if ($category == $i) {
                    $active = "active-cat";
                }
                echo "<button name='cat' value='$i' class='cat-btn $active'>$c</button>";
            }
            ?>
        </div>
    </form>

    <!-- SEARCH -->
    <form method="post" class="topbar">
        <input type="hidden" name="cat" value="<?php echo $category; ?>">
        <input name="search" class="search-input"
               placeholder="Search product..."
               value="<?php echo htmlspecialchars($search); ?>">

        <select name="sortby" class="sort-select">
            <option value="">Sort</option>
            <option value="name">Name</option>
            <option value="price">Price</option>
        </select>

        <button class="btn-apply">Apply</button>
    </form>

    <!-- PRODUCTS -->
    <div class="product-grid">
        <?php while ($p = sqlsrv_fetch_array($result)) { ?>
            <div class="product-card">
                <img src="<?php echo $p['PRODUCT_IMAGE']; ?>">

                <div class="product-info">
                    <h5><?php echo $p['PRODUCT_NAME']; ?></h5>
                    <p class="price">
                        ₱<?php echo number_format($p['PRODUCT_PRICE'],2); ?>
                    </p>

                    <button type="button" class="add-btn"
                        onclick="openQty(
                            <?php echo $p['PRODUCT_ID']; ?>,
                            '<?php echo addslashes($p['PRODUCT_NAME']); ?>',
                            <?php echo $p['PRODUCT_PRICE']; ?>
                        )">
                        Add
                    </button>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<!-- ================= CART ================= -->
<div class="cart-bar">

    <div class="cart-header">
        <i class="bi bi-cart3"></i> Current Order
    </div>

    <div class="cart-body">
        <?php
        $total = 0;

        if (!empty($_SESSION['cart'])) {

            foreach ($_SESSION['cart'] as $pid => $qty) {

                $p = sqlsrv_fetch_array(
                    sqlsrv_query($conn, "SELECT * FROM PRODUCT WHERE PRODUCT_ID = $pid")
                );

                $total = $total + ($p['PRODUCT_PRICE'] * $qty);
        ?>
        <div class="cart-item">
            <img src="<?php echo $p['PRODUCT_IMAGE']; ?>">

            <div class="cart-details">
                <div class="cart-top">
                    <span class="cart-name"><?php echo $p['PRODUCT_NAME']; ?></span>
                    <span class="cart-price">
                        ₱<?php echo number_format($p['PRODUCT_PRICE'],2); ?>
                    </span>
                </div>

                <div class="qty">
                    <form method="post">
                        <button name="minus_qty" value="<?php echo $pid; ?>">−</button>
                        <span><?php echo $qty; ?></span>
                        <button name="add_qty" value="<?php echo $pid; ?>">+</button>
                    </form>
                </div>
            </div>

            <form method="post">
                <button name="remove" value="<?php echo $pid; ?>" class="remove">✕</button>
            </form>
        </div>
        <?php
            }

        } else {
            echo "<p class='empty-cart'>Cart is empty</p>";
        }
        ?>
    </div>

    <div class="cart-footer">
        <div class="total-row">
            <span>Total</span>
            <strong>₱<?php echo number_format($total,2); ?></strong>
        </div>

        <?php
        $disableCheckout = "";
        if ($cartCount == 0) {
            $disableCheckout = "disabled";
        }
        ?>

        <form action="billing.php" method="post">
            <button type="submit"
                    name="checkout"
                    class="checkout-btn"
                    <?php echo $disableCheckout; ?>>
                Checkout
            </button>
        </form>
    </div>
</div>

<!-- ================= TOAST ================= -->
<?php
if (isset($_SESSION['toast'])) {
    echo "<div class='toast'>" . $_SESSION['toast'] . "</div>";
    unset($_SESSION['toast']);
}
?>

<!-- ================= MODAL ================= -->
<div class="qty-modal" id="qtyModal">
  <div class="qty-box">
    <h4 id="modalProductName"></h4>
    <p class="modal-price" id="modalProductPrice"></p>

    <div class="qty-controls">
      <button type="button" onclick="changeQty(-1)">−</button>
      <span id="qtyValue">1</span>
      <button type="button" onclick="changeQty(1)">+</button>
    </div>

    <form method="post">
      <input type="hidden" name="pid" id="modalPid">
      <input type="hidden" name="qty" id="modalQty">

      <div class="qty-actions">
        <button type="button" class="cancel" onclick="closeQty()">Cancel</button>
        <button type="submit" class="confirm">Add to Order</button>
      </div>
    </form>
  </div>
</div>


<!-- =================QUANTITY NG CART ITEMS ======================== -->
<script>
let qty = 1;

function openQty(pid, name, price) {
  qty = 1;
  document.getElementById("qtyValue").innerText = qty;
  document.getElementById("modalProductName").innerText = name;
  document.getElementById("modalProductPrice").innerText = "₱" + price;
  document.getElementById("modalPid").value = pid;
  document.getElementById("modalQty").value = qty;
  document.getElementById("qtyModal").style.display = "flex";
}

function closeQty() {
  document.getElementById("qtyModal").style.display = "none";
}

function changeQty(v) {
  qty = Math.max(1, qty + v);
  document.getElementById("qtyValue").innerText = qty;
  document.getElementById("modalQty").value = qty;
}
</script>

</body>
</html>
