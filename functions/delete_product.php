<?php
// functions/delete_product.php
require_once "../connection/dbconn.php";

function alert_and_back($msg) {
  echo "<script>
          alert(" . json_encode($msg) . ");
          window.location.href = '../views/inventory.php';
        </script>";
  exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  alert_and_back("Invalid request.");
}

$id = (int)($_POST["id"] ?? 0);
if ($id <= 0) {
  alert_and_back("Invalid product ID.");
}

/*
 OPTIONAL SAFETY CHECK:
 Prevent deleting products that already have sales history.
 Uncomment this block if you want protection.
*/

// $check = $conn->prepare("SELECT id FROM sales_items WHERE barcode = (SELECT barcode FROM inventory WHERE id = ?) LIMIT 1");
// $check->bind_param("i", $id);
// $check->execute();
// if ($check->get_result()->fetch_assoc()) {
//   alert_and_back("Cannot delete product. It already has sales records.");
// }

// Get image filename
$stmt = $conn->prepare("SELECT img_path FROM inventory WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if (!($row = $res->fetch_assoc())) {
  alert_and_back("Product not found.");
}

$img = $row["img_path"];

// Delete product
$del = $conn->prepare("DELETE FROM inventory WHERE id = ? LIMIT 1");
$del->bind_param("i", $id);

if ($del->execute()) {

  // Delete image file (if exists)
  $path = dirname(__DIR__) . "/uploads/" . $img;
  if ($img && file_exists($path)) {
    @unlink($path);
  }

  alert_and_back("Product deleted successfully.");
}

alert_and_back("Failed to delete product.");
