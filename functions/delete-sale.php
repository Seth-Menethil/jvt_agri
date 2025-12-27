<?php
header("Content-Type: application/json");
require_once "../connection/dbconn.php";

$sale_id = (int)($_POST["sale_id"] ?? 0);
if ($sale_id <= 0) {
    echo json_encode(["ok" => false, "msg" => "Invalid sale_id"]);
    exit;
}

$conn->begin_transaction();

try {
    // Get items
    $it = $conn->prepare("SELECT barcode, quantity FROM sales_items WHERE sale_id=?");
    $it->bind_param("i", $sale_id);
    $it->execute();
    $items = $it->get_result();

    // Restore inventory quantities
    $upd = $conn->prepare("UPDATE inventory SET quantity = quantity + ? WHERE barcode=?");
    while ($r = $items->fetch_assoc()) {
        $qty = (int)$r["quantity"];
        $barcode = $r["barcode"];
        $upd->bind_param("is", $qty, $barcode);
        $upd->execute();
    }

    // Delete sale (sales_items cascade deletes if FK set; otherwise delete items first)
    $del = $conn->prepare("DELETE FROM sales WHERE id=?");
    $del->bind_param("i", $sale_id);
    $del->execute();

    $conn->commit();
    echo json_encode(["ok" => true]);
} catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(["ok" => false, "msg" => "Delete failed: " . $e->getMessage()]);
}
