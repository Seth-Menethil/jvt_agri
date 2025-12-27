<?php
require_once "../functions/auth.php";
require_login();
require_once "../connection/dbconn.php";

$sale_id = (int)($_GET["sale_id"] ?? 0);
if ($sale_id <= 0) {
  die("Invalid sale_id");
}

// Sale header (UPDATED: includes cash & change)
$stmt = $conn->prepare("
  SELECT 
    receipt_no,
    cashier_username,
    gross_total,
    discount_amount,
    net_total,
    cash_tendered,
    change_amount,
    created_at
  FROM sales
  WHERE id=?
  LIMIT 1
");
$stmt->bind_param("i", $sale_id);
$stmt->execute();
$saleRes = $stmt->get_result();

if (!($sale = $saleRes->fetch_assoc())) {
  die("Sale not found");
}

// Items
$it = $conn->prepare("
  SELECT product_name, quantity, price, line_total
  FROM sales_items
  WHERE sale_id=?
");
$it->bind_param("i", $sale_id);
$it->execute();
$itemsRes = $it->get_result();

// Safe defaults (important for old records)
$cashTendered = (float)($sale["cash_tendered"] ?? 0);
$changeAmount = (float)($sale["change_amount"] ?? 0);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Receipt <?= htmlspecialchars($sale["receipt_no"]) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <style>
    /* 57mm thermal printing */
    @media print {
      body { margin: 0; }
      .no-print { display: none !important; }
    }

    body{
      font-family: Arial, sans-serif;
      font-size: 12px;
      width: 57mm;
      margin: 0 auto;
      padding: 8px;
      color: #000;
    }

    .center { text-align: center; }
    .line { border-top: 1px dashed #000; margin: 6px 0; }
    .row { display: flex; justify-content: space-between; gap: 8px; }
    .bold { font-weight: 700; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 2px 0; vertical-align: top; }
    .qty { width: 18%; text-align: right; }
    .amt { width: 30%; text-align: right; }
    .name { width: 52%; }
    .small { font-size: 11px; }
    button { padding: 8px 10px; }
  </style>
</head>
<body>

  <div class="center bold">JVT AGRICULTURAL SUPPLY</div>
  <div class="center small">Sales Invoice</div>

  <div class="line"></div>

  <div class="small">
    <div>Receipt: <span class="bold"><?= htmlspecialchars($sale["receipt_no"]) ?></span></div>
    <div>Cashier: <?= htmlspecialchars($sale["cashier_username"] ?? "") ?></div>
    <div>Date: <?= htmlspecialchars($sale["created_at"]) ?></div>
  </div>

  <div class="line"></div>

  <table>
    <?php while($r = $itemsRes->fetch_assoc()): ?>
      <tr>
        <td class="name"><?= htmlspecialchars($r["product_name"]) ?></td>
        <td class="qty"><?= (int)$r["quantity"] ?>x</td>
        <td class="amt"><?= number_format((float)$r["line_total"], 2) ?></td>
      </tr>
      <tr>
        <td colspan="3" class="small">
          @ <?= number_format((float)$r["price"], 2) ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>

  <div class="line"></div>

  <div class="row">
    <div>Gross</div>
    <div><?= number_format((float)$sale["gross_total"], 2) ?></div>
  </div>

  <div class="row">
    <div>Discount</div>
    <div><?= number_format((float)$sale["discount_amount"], 2) ?></div>
  </div>

  <div class="row bold">
    <div>Net Total</div>
    <div><?= number_format((float)$sale["net_total"], 2) ?></div>
  </div>

  <?php if ($cashTendered > 0): ?>
    <div class="line"></div>

    <div class="row">
      <div>Cash</div>
      <div><?= number_format($cashTendered, 2) ?></div>
    </div>

    <div class="row bold">
      <div>Change</div>
      <div><?= number_format($changeAmount, 2) ?></div>
    </div>
  <?php endif; ?>

  <div class="line"></div>

  <div class="center small">Thank you! Please come again.</div>

  <div class="center no-print" style="margin-top:10px;">
    <button onclick="window.print()">Print</button>
    <button onclick="window.close()">Close</button>
  </div>

  <script>
    // Auto-print on open (perfect for POS flow)
    window.onload = () => window.print();
  </script>
</body>
</html>
