<?php

/*  GET ORDER ID */

if (!isset($_GET['id'])) {
    header("Location: vieworders.php");
    exit;
}

$id = $_GET['id'];

/* DATABASE CONNECTION */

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

/* UPDATE ORDER STATUS= */

$sql = "
UPDATE ORDER_TABLE
SET STATUS = 'Completed'
WHERE ORDER_ID = '$id'
";

sqlsrv_query($conn, $sql);

/* REDIRECT AFTER MACLICK COMPLETE (SAME PAGE)*/

header("Location: vieworders.php?success=1");
exit;

?>
