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

/* DELETE PRODUCT ID*/

$SQL = "DELETE FROM PRODUCT WHERE PRODUCT_ID = '$productid'";
$result = sqlsrv_query($conn, $SQL);

/* REDIRECT AFTER CLICKING A BUTTON */

if ($result) {
    header("Location: viewproducts.php");
    exit;
} else {
    echo "Delete failed.";
}

?>
