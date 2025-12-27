<?php
// functions/add_product.php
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

// Inputs
$product_name  = trim($_POST["product_name"] ?? "");
$quantity      = (int)($_POST["quantity"] ?? 0);
$barcode       = trim($_POST["barcode"] ?? "");
$category      = trim($_POST["category"] ?? "");
$capital_price = (float)($_POST["capital_price"] ?? 0);
$selling_price = (float)($_POST["selling_price"] ?? 0);

if ($product_name === "" || $barcode === "" || $category === "") {
  alert_and_back("Please fill in all required fields.");
}
if ($quantity < 0) $quantity = 0;
if ($capital_price < 0) $capital_price = 0;
if ($selling_price < 0) $selling_price = 0;

// Duplicate barcode check
$check = $conn->prepare("SELECT id FROM inventory WHERE barcode = ? LIMIT 1");
$check->bind_param("s", $barcode);
$check->execute();
if ($check->get_result()->fetch_assoc()) {
  alert_and_back("Barcode already exists in inventory.");
}

// -------------------- IMAGE UPLOAD (FIXED) --------------------
if (!isset($_FILES["product_image"])) {
  alert_and_back("Upload failed: file field not received. Check form enctype and input name='product_image'.");
}

$img = $_FILES["product_image"];

// Give real error messages
if ($img["error"] !== UPLOAD_ERR_OK) {
  $err = (int)$img["error"];
  $map = [
    UPLOAD_ERR_INI_SIZE   => "File too large (upload_max_filesize in php.ini). Try a smaller image.",
    UPLOAD_ERR_FORM_SIZE  => "File too large (form limit). Try a smaller image.",
    UPLOAD_ERR_PARTIAL    => "File upload was incomplete. Please try again.",
    UPLOAD_ERR_NO_FILE    => "No image selected. Please choose an image.",
    UPLOAD_ERR_NO_TMP_DIR => "Server error: missing temporary folder.",
    UPLOAD_ERR_CANT_WRITE => "Server error: failed to write file to disk (permissions).",
    UPLOAD_ERR_EXTENSION  => "Server error: upload blocked by a PHP extension.",
  ];
  alert_and_back("Upload failed: " . ($map[$err] ?? ("Unknown upload error code: " . $err)));
}

if (!is_uploaded_file($img["tmp_name"])) {
  alert_and_back("Upload failed: temporary upload file not found.");
}

$allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

// Safer MIME detection
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $img["tmp_name"]);
finfo_close($finfo);

if (!isset($allowed[$mime])) {
  alert_and_back("Invalid image type ($mime). Use JPG, PNG, or WEBP.");
}

$ext = $allowed[$mime];

// Ensure uploads folder exists
$uploadDir = dirname(__DIR__) . "/uploads/";
if (!is_dir($uploadDir)) {
  if (!mkdir($uploadDir, 0755, true)) {
    alert_and_back("Server error: cannot create uploads folder. Check permissions.");
  }
}

$filename = "prod_" . date("Ymd_His") . "_" . bin2hex(random_bytes(4)) . "." . $ext;
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($img["tmp_name"], $targetPath)) {
  alert_and_back("Failed to save uploaded image. Check uploads/ permissions.");
}

// -------------------- INSERT --------------------
$stmt = $conn->prepare("
  INSERT INTO inventory
  (product_name, quantity, barcode, category, capital_price, selling_price, img_path)
  VALUES (?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
  "sissdds",
  $product_name,
  $quantity,
  $barcode,
  $category,
  $capital_price,
  $selling_price,
  $filename
);

if ($stmt->execute()) {
  echo "<script>
          alert('Product added successfully!');
          window.location.href = '../views/inventory.php';
        </script>";
  exit;
}

alert_and_back("Database error: " . $conn->error);
