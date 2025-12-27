<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

header("Content-Type: application/json; charset=utf-8");
require_once "../connection/dbconn.php";

try {
  $sale_id = (int)($_GET["sale_id"] ?? 0);
  if ($sale_id <= 0) {
    echo json_encode(["ok" => false, "msg" => "Invalid sale_id"]);
    exit;
  }

  $stmt = $conn->prepare("
    SELECT id, receipt_no, cashier_username, gross_total, discount_amount, net_total, created_at
    FROM sales
    WHERE id = ?
    LIMIT 1
  ");
  if (!$stmt) throw new Exception("Prepare failed (sales): " . $conn->error);

  $stmt->bind_param("i", $sale_id);
  $stmt->execute();
  $saleRes = $stmt->get_result();

  $sale = $saleRes->fetch_assoc();
  if (!$sale) {
    echo json_encode(["ok" => false, "msg" => "Sale not found"]);
    exit;
  }

  $it = $conn->prepare("SELECT barcode, product_name, quantity, price, line_total
                      FROM sales_items WHERE sale_id=?");

  if (!$it) throw new Exception("Prepare failed (sales_items): " . $conn->error);

  $it->bind_param("i", $sale_id);
  $it->execute();
  $itemsRes = $it->get_result();

  ob_start();
  ?>
  <table class="table table-bordered table-sm align-middle">
    <thead class="table-light">
      <tr>
        <th>Barcode</th>
        <th>Product</th>
        <th class="text-center">Qty</th>
        <th class="text-end">Price</th>
        <th class="text-end">Line Total</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($r = $itemsRes->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($r["barcode"]) ?></td>
          <td><?= htmlspecialchars($r["product_name"]) ?></td>
          <td class="text-center"><?= (int)$r["quantity"] ?></td>
          <td class="text-end"><?= number_format((float)$r["price"], 2) ?></td>
          <td class="text-end fw-bold"><?= number_format((float)$r["line_total"], 2) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
  <?php
  $items_html = ob_get_clean();

  echo json_encode(["ok" => true, "sale" => $sale, "items_html" => $items_html]);
} catch (Throwable $e) {
  echo json_encode(["ok" => false, "msg" => "Server error: " . $e->getMessage()]);
}
