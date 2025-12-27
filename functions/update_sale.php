<?php
require_once "../connection/dbconn.php";

function alert_and_back($msg) {
  echo "<script>alert(" . json_encode($msg) . "); window.location.href='../views/sales.php';</script>";
  exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") alert_and_back("Invalid request.");

$sale_id = (int)($_POST["sale_id"] ?? 0);
$discount_amount = (float)($_POST["discount_amount"] ?? 0);

if ($sale_id <= 0) alert_and_back("Invalid sale id.");
if ($discount_amount < 0) $discount_amount = 0;

$stmt = $conn->prepare("SELECT gross_total FROM sales WHERE id=? LIMIT 1");
$stmt->bind_param("i", $sale_id);
$stmt->execute();
$res = $stmt->get_result();
if (!($row = $res->fetch_assoc())) alert_and_back("Sale not found.");

$gross = (float)$row["gross_total"];
if ($discount_amount > $gross) $discount_amount = $gross;

$net = $gross - $discount_amount;

$up = $conn->prepare("UPDATE sales SET discount_amount=?, net_total=? WHERE id=?");
$up->bind_param("ddi", $discount_amount, $net, $sale_id);

if ($up->execute()) alert_and_back("Sale updated.");
alert_and_back("Update failed: " . $conn->error);
