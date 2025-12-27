<?php
require_once "../connection/dbconn.php";

$from   = trim($_GET["from"] ?? "");
$to     = trim($_GET["to"] ?? "");
$search = trim($_GET["search"] ?? "");

$fromStart = $from !== "" ? ($from . " 00:00:00") : null;
$toExclusive = null;
if ($to !== "") {
  $toDate = DateTime::createFromFormat("Y-m-d", $to);
  if ($toDate) {
    $toDate->modify("+1 day");
    $toExclusive = $toDate->format("Y-m-d");
  }
}

$where = [];
$params = [];
$types  = "";

if ($fromStart !== null) {
  $where[] = "s.created_at >= ?";
  $params[] = $fromStart;
  $types .= "s";
}

if ($toExclusive !== null) {
  $where[] = "s.created_at < ?";
  $params[] = $toExclusive;
  $types .= "s";
}

if ($search !== "") {
  $where[] = "(s.receipt_no LIKE ? OR s.cashier_username LIKE ?)";
  $params[] = "%$search%";
  $params[] = "%$search%";
  $types .= "ss";
}

$sql = "
  SELECT 
    s.id,
    s.receipt_no,
    s.cashier_username,
    s.gross_total,
    s.discount_amount,
    s.net_total,
    s.created_at,
    s.status,
    COALESCE(p.profit, 0) AS profit
  FROM sales s
  LEFT JOIN (
    SELECT si.sale_id,
           SUM((si.price - COALESCE(i.capital_price,0)) * si.quantity) AS profit
    FROM sales_items si
    LEFT JOIN inventory i ON i.barcode = si.barcode
    GROUP BY si.sale_id
  ) p ON p.sale_id = s.id
";

if ($where) $sql .= " WHERE " . implode(" AND ", $where);

$sql .= " ORDER BY s.id DESC LIMIT 300";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
?>

<table class="table table-bordered table-striped table-sm align-middle">
  <thead class="table-dark">
    <tr>
      <th>#</th>
      <th>Receipt</th>
      <th>Cashier</th>
      <th class="text-end">Gross</th>
      <th class="text-end">Discount</th>
      <th class="text-end">Net</th>
      <th class="text-end">Profit</th>
      <th>Created</th>
      <th>Status</th>
      <th class="text-center">Actions</th>
    </tr>
  </thead>
  <tbody>

    <?php if ($res && $res->num_rows > 0): $i = 1;
      while ($r = $res->fetch_assoc()): ?>
        <tr class="<?= ($r["status"] === "voided") ? "table-danger" : "" ?>">
          <td><?= $i++ ?></td>

          <td><strong><?= htmlspecialchars($r["receipt_no"]) ?></strong></td>

          <td><?= htmlspecialchars($r["cashier_username"]) ?></td>

          <td class="text-end"><?= number_format((float)$r["gross_total"], 2) ?></td>

          <td class="text-end"><?= number_format((float)$r["discount_amount"], 2) ?></td>

          <td class="text-end fw-bold"><?= number_format((float)$r["net_total"], 2) ?></td>
          <td class="text-end fw-bold text-success"><?= number_format((float)$r["profit"], 2) ?></td>

          <td><?= htmlspecialchars($r["created_at"]) ?></td>

          <td>
            <?php if ($r["status"] === "voided"): ?>
              <span class="badge bg-danger">VOIDED</span>
            <?php else: ?>
              <span class="badge bg-success">COMPLETED</span>
            <?php endif; ?>
          </td>

          <td class="text-center">
            <button
              class="btn btn-sm btn-primary mb-1"
              onclick="openEditSale(<?= (int)$r['id'] ?>)">
              <i class="bi bi-eye"></i> View
            </button>

            <?php if ($r["status"] !== "voided"): ?>
              <button
                class="btn btn-sm btn-warning"
                onclick="voidSale(<?= (int)$r['id'] ?>)">
                <i class="bi bi-x-circle"></i> Void
              </button>
            <?php endif; ?>
          </td>

        </tr>
      <?php endwhile;
    else: ?>

      <tr>
        <td colspan="9" class="text-center text-muted">No sales found.</td>
      </tr>

    <?php endif; ?>
  </tbody>
</table>
