<?php
// functions/export_sales.php
require_once "../functions/auth.php";
require_login();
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
    $toExclusive = $toDate->format("Y-m-d 00:00:00");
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

$sql .= " ORDER BY s.id DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$filename = "sales_export_" . date("Ymd_His") . ".csv";

header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header("Pragma: no-cache");
header("Expires: 0");

$out = fopen("php://output", "w");

// Prevent Excel formula injection by prefixing =, +, - and @ with a single quote
function safeCell($value) {
  $v = (string)$value;
  if ($v === "") return "";
  if (in_array($v[0], ["=", "+", "-", "@"])) {
    return "'" . $v;
  }
  return $v;
}

fputcsv($out, [
  "ID",
  "Receipt",
  "Cashier",
  "Gross",
  "Discount",
  "Net",
  "Profit",
  "Created At",
  "Status"
]);

if ($res) {
  while ($r = $res->fetch_assoc()) {
    fputcsv($out, [
      (int)$r["id"],
      safeCell($r["receipt_no"]),
      safeCell($r["cashier_username"]),
      number_format((float)$r["gross_total"], 2, ".", ""),
      number_format((float)$r["discount_amount"], 2, ".", ""),
      number_format((float)$r["net_total"], 2, ".", ""),
      number_format((float)$r["profit"], 2, ".", ""),
      safeCell($r["created_at"]),
      safeCell($r["status"] ?? "completed")
    ]);
  }
}

fclose($out);
exit;
