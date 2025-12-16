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

/* GET FORM VALUES*/

$productid  = $_POST['productid'];
$name       = $_POST['productname'];
$price      = $_POST['price'];
$categoryid = $_POST['categoryid'];

/*IMAGE UPLOAD */

$destination = "Products/";
$filename = basename($_FILES["productimage"]["name"]);
$targetFilePath = $destination . $filename;

$allowtypes = array("jpg", "jpeg", "png");
$newImageUploaded = false;

if ($filename != "") {

    $filetype = pathinfo($targetFilePath, PATHINFO_EXTENSION);

    if (in_array(strtolower($filetype), $allowtypes)) {

        $move = move_uploaded_file(
            $_FILES["productimage"]["tmp_name"],
            $targetFilePath
        );

        if ($move) {
            $newImageUploaded = true;
        }
    }
}

/* UPDATE QUERY */

if ($newImageUploaded == true) {

    $SQL = "
    UPDATE PRODUCT
    SET PRODUCT_NAME = '$name',
        PRODUCT_PRICE = '$price',
        CATEGORY_ID = '$categoryid',
        PRODUCT_IMAGE = '$targetFilePath'
    WHERE PRODUCT_ID = '$productid'
    ";

} else {

    $SQL = "
    UPDATE PRODUCT
    SET PRODUCT_NAME = '$name',
        PRODUCT_PRICE = '$price',
        CATEGORY_ID = '$categoryid'
    WHERE PRODUCT_ID = '$productid'
    ";
}

$result = sqlsrv_query($conn, $SQL);

/*MODAL MESSAGE AFTER MAG-ORDER*/

if ($result) {

    echo "
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>

    <div class='modal fade show' tabindex='-1'
         style='display:block; background:rgba(0,0,0,0.5);'>
      <div class='modal-dialog'>
        <div class='modal-content'>

          <div class='modal-header bg-success text-white'>
            <h5 class='modal-title'>Product Updated</h5>
          </div>

          <div class='modal-body'>
            <p>The product has been successfully updated.</p>
          </div>

          <div class='modal-footer'>
            <button class='btn btn-success'
                    onclick=\"window.location='viewproducts.php'\">
                OK
            </button>
          </div>

        </div>
      </div>
    </div>
    ";

} else {

    echo "
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>

    <div class='modal fade show' tabindex='-1'
         style='display:block; background:rgba(0,0,0,0.5);'>
      <div class='modal-dialog'>
        <div class='modal-content'>

          <div class='modal-header bg-danger text-white'>
            <h5 class='modal-title'>Update Failed</h5>
          </div>

          <div class='modal-body'>
            <p>There was an error updating the product. Please try again.</p>
          </div>

          <div class='modal-footer'>
            <button class='btn btn-danger'
                    onclick=\"window.location='viewproducts.php'\">
                OK
            </button>
          </div>

        </div>
      </div>
    </div>
    ";
}

?>
