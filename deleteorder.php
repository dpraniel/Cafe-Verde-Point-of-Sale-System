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

/*GET ORDER ID*/

if (!isset($_GET['id'])) {
    header("Location: vieworders.php");
    exit;
}

$orderid = $_GET['id'];

/* DELETE ORDER ITEMS FIRST PARA MAWALA SA RECORDS*/

sqlsrv_query(
    $conn,
    "DELETE FROM ORDER_ITEMS WHERE ORDER_ID = '$orderid'"
);

/* DELETE ORDER RECORD*/

sqlsrv_query(
    $conn,
    "DELETE FROM ORDER_TABLE WHERE ORDER_ID = '$orderid'"
);

/* REDIRECT= */

header("Location: vieworders.php?deleted=1");
exit;

?>
