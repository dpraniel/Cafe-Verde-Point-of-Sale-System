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

$invalid = false;

/* GET FORM VALUES */
$username = "";
$password = "";

if (isset($_POST['user'])) {
    $username = $_POST['user'];
}

if (isset($_POST['password'])) {
    $password = $_POST['password'];
}

/* CHECK LOGIN */
if ($username != "" && $password != "") {

    $sql = "SELECT ROLE FROM LOGIN
            WHERE USERNAME = ? AND PASSWORD = ?";

    $params = array($username, $password);

    $result = sqlsrv_query($conn, $sql, $params);

    if ($result) {

        if ($row = sqlsrv_fetch_array($result)) {

            if ($row['ROLE'] == "admin") {
                header("Location: admin.php");
                exit;
            }

            if ($row['ROLE'] == "cashier") {
                header("Location: cashier.php");
                exit;
            }

        } else {
            $invalid = true;
        }

    } else {
        $invalid = true;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login | Café Verde</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <link rel="stylesheet" href="admin.css">
</head>

<body>

<div class="container d-flex justify-content-center align-items-center vh-100">

    <div class="card p-4 login-box" style="width: 330px">

        <div class="text-center">
            <img src="images/logo.png" class="logo mb-3">
        </div>

        <h3 class="text-center mb-3" style="color:#3a5d3a; font-weight:bold;">
            Café Verde
        </h3>

        <form method="post">
            <label>Username</label>
            <input type="text" name="user" class="form-control mb-3" required>

            <label>Password</label>
            <input type="password" name="password" class="form-control mb-3" required>

            <button type="submit" class="btn btn-success w-100">
                Login
            </button>
        </form>

    </div>
</div>

<div class="position-fixed bottom-0 end-0 p-3" style="z-index:9999;">
    <div id="errorToast" class="toast text-bg-danger border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body">
                ❌ Incorrect username or password!
            </div>
            <button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php if ($invalid): ?>
<script>
    new bootstrap.Toast(document.getElementById('errorToast')).show();
</script>
<?php endif; ?>

</body>
</html>
