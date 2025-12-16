<?php
$serverName = "MSI\SQLEXPRESS";
$connectionOptions = [
    "Database" => "PROJECT",
    "Uid" => "",
    "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);

$productname = $_POST['productname'];
$categoryid = $_POST['categoryid'];
$price = $_POST['price'];

$destination = "Products/";
$filename = basename($_FILES["productimage"]["name"]);
$targetFilePath = $destination . $filename;

$allowtypes = array('jpg','png','jpeg');
$filetype = pathinfo($targetFilePath, PATHINFO_EXTENSION);

if(in_array(strtolower($filetype), $allowtypes)){
    $finalfolder = move_uploaded_file($_FILES["productimage"]["tmp_name"], $targetFilePath);
}

if($finalfolder){
    $sql = "INSERT INTO PRODUCT (CATEGORY_ID, PRODUCT_NAME, PRODUCT_PRICE, PRODUCT_IMAGE)
            VALUES ('$categoryid', '$productname', '$price', '$targetFilePath')";
    $result = sqlsrv_query($conn, $sql);
}

if ($result) {
    echo "
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>

    <div class='modal fade show' tabindex='-1' style='display:block; background:rgba(0,0,0,0.5);'>
      <div class='modal-dialog'>
        <div class='modal-content'>

          <div class='modal-header bg-success text-white'>
            <h5 class='modal-title'>Product Added</h5>
          </div>

          <div class='modal-body'>
            <p>The product has been added successfully.</p>
          </div>

          <div class='modal-footer'>
            <button class='btn btn-success' onclick=\"window.location='addproducts.html'\">OK</button>
          </div>

        </div>
      </div>
    </div>
    ";
} else {

    echo "
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>

    <div class='modal fade show' tabindex='-1' style='display:block; background:rgba(0,0,0,0.5);'>
      <div class='modal-dialog'>
        <div class='modal-content'>

          <div class='modal-header bg-danger text-white'>
            <h5 class='modal-title'>Error</h5>
          </div>

          <div class='modal-body'>
            <p>There was an error inserting the product.</p>
          </div>

          <div class='modal-footer'>
            <button class='btn btn-danger' onclick=\"window.location='addproducts.html'\">OK</button>
          </div>

        </div>
      </div>
    </div>
    ";
}
?>

