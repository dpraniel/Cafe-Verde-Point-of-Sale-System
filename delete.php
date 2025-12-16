<?php
$serverName = "MSI\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "PROJECT",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if (!$conn) { die(print_r(sqlsrv_errors(), true)); }

if (!isset($_GET['id'])) {
    header("Location: vieworders.php");
    exit();
}

$orderID = $_GET['id'];

/* DELETE ITEMS FIRST */
$sql1 = "DELETE FROM ORDER_ITEMS WHERE ORDER_ID = ?";
$stmt1 = sqlsrv_query($conn, $sql1, [$orderID]);

/* DELETE ORDER */
$sql2 = "DELETE FROM ORDER_TABLE WHERE ORDER_ID = ?";
$stmt2 = sqlsrv_query($conn, $sql2, [$orderID]);

if ($stmt1 && $stmt2) {
    header("Location: vieworders.php?deleted=1");
} else {
    echo "Error deleting order.";
}
?>
