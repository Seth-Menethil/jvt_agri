<?php
header('Content-Type: application/json');
require_once "../connection/dbconn.php";
require_once "../functions/auth.php";

if (session_status() === PHP_SESSION_NONE) session_start();

$discount = (float)($_POST['discount_amount'] ?? 0);
if ($discount < 0) $discount = 0;

// NEW: cash/change from POS
$cashTendered = (float)($_POST['cash_tendered'] ?? 0);
$changeAmount = (float)($_POST['change_amount'] ?? 0);
if ($cashTendered < 0) $cashTendered = 0;
if ($changeAmount < 0) $changeAmount = 0;

$cashierId = $_SESSION["user_id"] ?? null;
$cashierUsername = $_SESSION["username"] ?? null;

try {
  $conn->begin_transaction();

  // 1) Load cart items
  $res = $conn->query("SELECT barcode, product_name, quantity, price FROM temp_order");
  if (!$res || $res->num_rows === 0) {
    $conn->rollback();
    echo json_encode(["ok" => false, "msg" => "No items to checkout."]);
    exit;
  }

  $items = [];
  $gross = 0;

  while ($row = $res->fetch_assoc()) {
    $barcode = $row["barcode"];
    $qty = (int)$row["quantity"];
    $price = (float)$row["price"];
    if ($qty < 1) $qty = 1;

    $line_total = $qty * $price;
    $gross += $line_total;

    $items[] = [
      "barcode" => $barcode,
      "product_name" => $row["product_name"],
      "quantity" => $qty,
      "price" => $price,
      "line_total" => $line_total
    ];
  }

  if ($discount > $gross) $discount = $gross;
  $net = $gross - $discount;

  // NEW: if cash not provided, default to exact payment
  if ($cashTendered <= 0) {
    $cashTendered = $net;
    $changeAmount = 0;
  }

  // NEW: Validate cash >= net
  if ($cashTendered < $net) {
    $conn->rollback();
    echo json_encode([
      "ok" => false,
      "msg" => "Insufficient cash. Net: " . number_format($net, 2) . " Cash: " . number_format($cashTendered, 2)
    ]);
    exit;
  }

  // NEW: Recompute change server-side (don’t trust client)
  $changeAmount = $cashTendered - $net;

  // 2) Validate inventory stock (locks rows)
  $stmtCheck = $conn->prepare("
    SELECT quantity AS stock
    FROM inventory
    WHERE barcode = ?
    LIMIT 1
    FOR UPDATE
  ");

  foreach ($items as $it) {
    $stmtCheck->bind_param("s", $it["barcode"]);
    $stmtCheck->execute();
    $invRes = $stmtCheck->get_result();

    if (!($inv = $invRes->fetch_assoc())) {
      $conn->rollback();
      echo json_encode(["ok" => false, "msg" => "Inventory item not found for barcode: " . $it["barcode"]]);
      exit;
    }

    $stock = (int)$inv["stock"];
    if ($stock < $it["quantity"]) {
      $conn->rollback();
      echo json_encode([
        "ok" => false,
        "msg" => "Not enough stock for {$it["barcode"]}. Stock: {$stock}, Needed: {$it["quantity"]}"
      ]);
      exit;
    }
  }

  // 3) Create receipt
  $receipt = "R-" . date("Ymd-His");

  // 4) Insert into sales (UPDATED: includes cash_tendered/change_amount)
  $stmtSale = $conn->prepare("
    INSERT INTO sales (
      receipt_no, cashier_user_id, cashier_username,
      gross_total, discount_amount, net_total,
      cash_tendered, change_amount
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
  ");

  $cashierIdInt = $cashierId ? (int)$cashierId : 0;

  $stmtSale->bind_param(
    "sisddddd",
    $receipt,
    $cashierIdInt,
    $cashierUsername,
    $gross,
    $discount,
    $net,
    $cashTendered,
    $changeAmount
  );

  if (!$stmtSale->execute()) {
    throw new Exception("Sale insert error: " . $conn->error);
  }

  $sale_id = $conn->insert_id;

  // 5) Insert sales items
  $stmtItem = $conn->prepare("
    INSERT INTO sales_items (sale_id, barcode, product_name, quantity, price, line_total)
    VALUES (?, ?, ?, ?, ?, ?)
  ");

  foreach ($items as $it) {
    $stmtItem->bind_param(
      "issidd",
      $sale_id,
      $it["barcode"],
      $it["product_name"],
      $it["quantity"],
      $it["price"],
      $it["line_total"]
    );
    if (!$stmtItem->execute()) {
      throw new Exception("Item insert error: " . $conn->error);
    }
  }

  // 6) Deduct inventory stock
  $stmtDeduct = $conn->prepare("
    UPDATE inventory
    SET quantity = quantity - ?
    WHERE barcode = ?
    LIMIT 1
  ");

  foreach ($items as $it) {
    $qty = (int)$it["quantity"];
    $barcode = $it["barcode"];
    $stmtDeduct->bind_param("is", $qty, $barcode);
    if (!$stmtDeduct->execute()) {
      throw new Exception("Inventory update failed: " . $conn->error);
    }
  }

  // 7) Clear cart
  if (!$conn->query("DELETE FROM temp_order")) {
    throw new Exception("Failed to clear temp_order: " . $conn->error);
  }

  $conn->commit();

  echo json_encode([
    "ok" => true,
    "sale_id" => $sale_id,
    "receipt_no" => $receipt,
    "gross_total" => $gross,
    "discount_amount" => $discount,
    "net_total" => $net,
    "cash_tendered" => $cashTendered,
    "change_amount" => $changeAmount
  ]);
} catch (Exception $e) {
  $conn->rollback();
  echo json_encode(["ok" => false, "msg" => $e->getMessage()]);
}
