<?php
header('Content-Type: application/json');
require_once "../connection/dbconn.php";

$barcode = trim($_GET['barcode'] ?? '');
if ($barcode === '') {
    echo json_encode(["ok" => false, "msg" => "No barcode provided"]);
    exit;
}

$sql = "SELECT product_name, selling_price
        FROM inventory
        WHERE barcode = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $barcode);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    echo json_encode([
        "ok" => true,
        "product_name" => $row["product_name"],
        "price" => (float)$row["selling_price"]
    ]);
} else {
    echo json_encode(["ok" => false, "msg" => "Barcode not found in inventory"]);
}
