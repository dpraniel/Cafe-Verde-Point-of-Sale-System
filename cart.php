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
    die(print_r(sqlsrv_errors(), true));
}

/* PAG EMPTY ANG CART*/
if (!isset($_SESSION['cart']) || count($_SESSION['cart']) == 0) {
    echo "<h2>Your cart is empty.</h2>";
    echo "<a href='orderpage.php'>Back to Menu</a>";
    exit;
}

$cart = $_SESSION['cart'];

$total = 0;

echo "<h2>Your Cart</h2>";

/* EACH ITEM MAY INFO LIKE PRODUCT NAME AT PRODUCT IMAGE SA CART */
foreach ($cart as $pid => $qty) {

    /* GET PRODUCT INFO MUNA */
    $SQL = "SELECT PRODUCT_NAME, PRODUCT_PRICE, PRODUCT_IMAGE
            FROM PRODUCT
            WHERE PRODUCT_ID = $pid";

    $result = sqlsrv_query($conn, $SQL);
    $row = sqlsrv_fetch_array($result);

    /* IF EVER MATANGGAL SA DATABASE */
    if (!$row) {
        $name = "Unknown Product";
        $price = 0;
        $image = "";
    } else {
        $name = $row['PRODUCT_NAME'];
        $price = $row['PRODUCT_PRICE'];
        $image = $row['PRODUCT_IMAGE'];
    }

    $lineTotal = $price * $qty;
    $total = $total + $lineTotal;

    echo "<div style='border-bottom:1px solid #ccc; padding:10px;'>";

    /* CHECKER IF MAY IMAGE YUNG PRODUCT */
    if ($image != "") {
        echo "<img src='" . $image . "' width='80' height='80'><br>";
    } else {
        echo "<div style='width:80px; height:80px; border:1px solid #ddd; display:inline-block; vertical-align:middle;'></div><br>";
    }

    echo "<b>" . $name . "</b><br>";
    echo "Price: ₱" . $price . "<br>";
    echo "Quantity: " . $qty . "<br>";
    echo "Total: ₱" . $lineTotal . "<br><br>";

    /* -- SMALL FORM FOR ADD / MINUS / REMOVE -- */
    /* Each product has its own form. Buttons are type="submit". */
    echo "<form action='updatecart.php' method='post' style='display:inline-block; margin-right:5px;'>";
    echo "<input type='hidden' name='pid' value='" . $pid . "'>";
    echo "<input type='hidden' name='action' value='add'>";
    echo "<button type='submit'> + </button>";
    echo "</form>";

    echo "<form action='updatecart.php' method='post' style='display:inline-block; margin-right:5px;'>";
    echo "<input type='hidden' name='pid' value='" . $pid . "'>";
    echo "<input type='hidden' name='action' value='minus'>";
    echo "<button type='submit'> - </button>";
    echo "</form>";

    echo "<form action='updatecart.php' method='post' style='display:inline-block; margin-right:5px;'>";
    echo "<input type='hidden' name='pid' value='" . $pid . "'>";
    echo "<input type='hidden' name='action' value='remove'>";
    echo "<button type='submit'> Remove </button>";
    echo "</form>";

    echo "</div>";
}

echo "<h3>Total: ₱" . $total . "</h3>";
?>

<br>

<form action="ordersave.php" method="post">

    <input type="hidden" name="subtotal" value="<?php echo $total; ?>">

    <label>Dine Option</label><br>
    <select name="dine">
        <option value="Dine-In">Dine-In</option>
        <option value="Take-Out">Take-Out</option>
    </select><br><br>

    <label>Payment Method</label><br>
    <select name="payment">
        <option value="Cash">Cash</option>
        <option value="GCash">GCash</option>
        <option value="Card">Card</option>
    </select><br><br>

    <button type="submit">Place Order</button>

</form>

<br>
<a href="orderpage.php">Back to Menu</a>
