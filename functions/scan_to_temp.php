<?php
header('Content-Type: application/json');
require_once "../connection/dbconn.php";

$barcode  = trim($_POST['barcode'] ?? '');
$quantity = (int)($_POST['quantity'] ?? 1);
$discount = (float)($_POST['discount'] ?? 0);

if ($barcode === '') {
    echo json_encode(["ok" => false, "msg" => "Barcode is required"]);
    exit;
}
if ($quantity < 1) $quantity = 1;
if ($discount < 0) $discount = 0;

// 1) Get product from inventory
$sqlInv = "SELECT product_name, selling_price
           FROM inventory
           WHERE barcode = ?
           LIMIT 1";
$stmtInv = $conn->prepare($sqlInv);
$stmtInv->bind_param("s", $barcode);
$stmtInv->execute();
$resInv = $stmtInv->get_result();

if (!($inv = $resInv->fetch_assoc())) {
    echo json_encode(["ok" => false, "msg" => "Barcode not found in inventory"]);
    exit;
}

$product_name = $inv["product_name"];
$price = (float)$inv["selling_price"];

// 2) Insert/update in temp_order
$sql = "INSERT INTO temp_order (barcode, product_name, quantity, price, discount)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            quantity = quantity + VALUES(quantity),
            price = VALUES(price),
            discount = VALUES(discount)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssidd", $barcode, $product_name, $quantity, $price, $discount);

if ($stmt->execute()) {
    echo json_encode(["ok" => true, "msg" => "Added/Updated temp_order"]);
} else {
    echo json_encode(["ok" => false, "msg" => "DB error: " . $conn->error]);
}
