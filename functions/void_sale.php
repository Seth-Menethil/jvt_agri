<?php
// functions/void_sale.php
header("Content-Type: application/json");

require_once "../connection/dbconn.php";
require_once "../functions/auth.php";
require_login();

$sale_id   = (int)($_POST["sale_id"] ?? 0);
$voided_by = $_SESSION["username"] ?? "unknown";

if ($sale_id <= 0) {
  echo json_encode(["ok" => false, "msg" => "Invalid sale id"]);
  exit;
}

try {
  // Use transaction so inventory restore + status update is all-or-nothing
  $conn->begin_transaction();

  // 1) Lock the sale row to prevent double-void or concurrent edits
  $stmtSale = $conn->prepare("
    SELECT status
    FROM sales
    WHERE id = ?
    LIMIT 1
    FOR UPDATE
  ");
  $stmtSale->bind_param("i", $sale_id);
  $stmtSale->execute();
  $saleRow = $stmtSale->get_result()->fetch_assoc();

  if (!$saleRow) {
    $conn->rollback();
    echo json_encode(["ok" => false, "msg" => "Sale not found"]);
    exit;
  }

  if (($saleRow["status"] ?? "") === "voided") {
    $conn->rollback();
    echo json_encode(["ok" => false, "msg" => "Sale already voided"]);
    exit;
  }

  // 2) Load items (lock items rows; not strictly required but safer)
  $stmtItems = $conn->prepare("
    SELECT barcode, quantity
    FROM sales_items
    WHERE sale_id = ?
    FOR UPDATE
  ");
  $stmtItems->bind_param("i", $sale_id);
  $stmtItems->execute();
  $itemsRes = $stmtItems->get_result();

  if (!$itemsRes || $itemsRes->num_rows === 0) {
    // If no items, still allow voiding (up to you). We'll allow and just mark voided.
    // $conn->rollback(); echo json_encode(["ok"=>false,"msg"=>"No sale items found"]); exit;
  }

  // 3) Restore inventory using one prepared statement reused in loop
  $stmtRestore = $conn->prepare("
    UPDATE inventory
    SET quantity = quantity + ?
    WHERE barcode = ?
    LIMIT 1
  ");

  $restoredCount = 0;
  while ($it = $itemsRes->fetch_assoc()) {
    $qty = (int)($it["quantity"] ?? 0);
    $bc  = (string)($it["barcode"] ?? "");

    if ($qty <= 0 || $bc === "") continue;

    $stmtRestore->bind_param("is", $qty, $bc);
    if (!$stmtRestore->execute()) {
      throw new Exception("Failed restoring stock for barcode {$bc}: " . $conn->error);
    }

    // If barcode not found in inventory, affected_rows could be 0 — decide what to do:
    // We'll treat missing inventory barcode as an error (safer).
    if ($stmtRestore->affected_rows === 0) {
      throw new Exception("Inventory record not found for barcode {$bc}. Cannot restore stock.");
    }

    $restoredCount++;
  }

  // 4) Mark sale as voided
  $stmtVoid = $conn->prepare("
    UPDATE sales
    SET status='voided',
        voided_at=NOW(),
        voided_by=?
    WHERE id=?
    LIMIT 1
  ");
  $stmtVoid->bind_param("si", $voided_by, $sale_id);
  if (!$stmtVoid->execute()) {
    throw new Exception("Failed to void sale: " . $conn->error);
  }

  if ($stmtVoid->affected_rows === 0) {
    throw new Exception("Sale not updated (unexpected).");
  }

  $conn->commit();

  echo json_encode([
    "ok" => true,
    "msg" => "Sale voided successfully",
    "restored_items" => $restoredCount
  ]);
} catch (Exception $e) {
  if ($conn && $conn->errno === 0) {
    // no-op
  }
  if ($conn) $conn->rollback();

  echo json_encode([
    "ok" => false,
    "msg" => $e->getMessage()
  ]);
}
