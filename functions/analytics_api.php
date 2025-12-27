<?php
header('Content-Type: application/json');
require_once "../connection/dbconn.php";

$range = $_GET['range'] ?? 'daily';
$from  = $_GET['from'] ?? '';
$to    = $_GET['to'] ?? '';

$allowed = ['daily','weekly','monthly'];
if (!in_array($range, $allowed, true)) $range = 'daily';

if ($from === '' || $to === '') {
  $toDate = new DateTime('now');
  $fromDate = new DateTime('now');

  if ($range === 'daily')   $fromDate->modify('-13 days');
  if ($range === 'weekly')  $fromDate->modify('-11 weeks');
  if ($range === 'monthly') $fromDate->modify('-11 months');

  $from = $fromDate->format('Y-m-d');
  $to   = $toDate->format('Y-m-d');
}

$fromStart = $from . ' 00:00:00';
$toDateObj = DateTime::createFromFormat('Y-m-d', $to);
$toExclusive = $toDateObj ? $toDateObj->modify('+1 day')->format('Y-m-d 00:00:00') : ($to . ' 23:59:59');

if ($range === 'daily') {
  $labelExpr = "DATE(s.created_at)";
} elseif ($range === 'weekly') {
  $labelExpr = "DATE_FORMAT(s.created_at, '%x-W%v')";
} else {
  $labelExpr = "DATE_FORMAT(s.created_at, '%Y-%m')";
}

// exclude voided; treat NULL as completed
$statusFilter = "(s.status IS NULL OR s.status = 'completed')";

try {
  // 1) Trend from SALES table (no joins)
  $sqlTrend = "
    SELECT $labelExpr AS label,
           COALESCE(SUM(s.gross_total),0) AS gross,
           COALESCE(SUM(s.discount_amount),0) AS discount,
           COALESCE(SUM(s.net_total),0) AS net,
           COUNT(*) AS tx
    FROM sales s
    WHERE $statusFilter
      AND s.created_at >= ?
      AND s.created_at < ?
    GROUP BY label
    ORDER BY MIN(s.created_at) ASC
  ";
  $stmt = $conn->prepare($sqlTrend);
  $stmt->bind_param("ss", $fromStart, $toExclusive);
  $stmt->execute();
  $trendRes = $stmt->get_result();

  $trendMap = []; // label => data

  $kpiGross = 0; $kpiDisc = 0; $kpiNet = 0; $kpiTx = 0;

  while ($row = $trendRes->fetch_assoc()) {
    $lab = $row['label'];

    $trendMap[$lab] = [
      "gross" => (float)$row['gross'],
      "discount" => (float)$row['discount'],
      "net" => (float)$row['net'],
      "tx" => (int)$row['tx'],
    ];

    $kpiGross += (float)$row['gross'];
    $kpiDisc  += (float)$row['discount'];
    $kpiNet   += (float)$row['net'];
    $kpiTx    += (int)$row['tx'];
  }

  // 2) Profit trend: SUM((selling - capital) * qty)
  // selling = si.price (price at time of sale)
  $sqlProfit = "
    SELECT $labelExpr AS label,
           COALESCE(SUM((si.price - COALESCE(i.capital_price,0)) * si.quantity), 0) AS profit
    FROM sales s
    JOIN sales_items si ON si.sale_id = s.id
    LEFT JOIN inventory i ON i.barcode = si.barcode
    WHERE $statusFilter
      AND s.created_at >= ?
      AND s.created_at < ?
    GROUP BY label
    ORDER BY MIN(s.created_at) ASC
  ";
  $stmtP = $conn->prepare($sqlProfit);
  $stmtP->bind_param("ss", $fromStart, $toExclusive);
  $stmtP->execute();
  $profitRes = $stmtP->get_result();

  $profitMap = [];
  while ($p = $profitRes->fetch_assoc()) {
    $profitMap[$p['label']] = (float)$p['profit'];
  }

  // Build a single ordered labels array based on trend order
  $labels = array_keys($trendMap);
  if (empty($labels) && !empty($profitMap)) {
    $labels = array_keys($profitMap);
  }

  // Build arrays aligned to $labels
  $grossArr  = [];
  $discArr   = [];
  $netArr    = [];
  $txArr     = [];
  $profitArr = [];
  $marginArr = []; // ✅ profit margin per label (%)

  $kpiProfit = 0;

  foreach ($labels as $lab) {
    $gross  = $trendMap[$lab]["gross"] ?? 0;
    $disc   = $trendMap[$lab]["discount"] ?? 0;
    $net    = $trendMap[$lab]["net"] ?? 0;
    $tx     = $trendMap[$lab]["tx"] ?? 0;

    $profit = $profitMap[$lab] ?? 0;

    $grossArr[]  = $gross;
    $discArr[]   = $disc;
    $netArr[]    = $net;
    $txArr[]     = $tx;

    $profitArr[] = $profit;
    $kpiProfit += $profit;

    // ✅ margin = profit / net * 100
    $marginArr[] = ($net > 0) ? (($profit / $net) * 100) : 0;
  }

  // ✅ KPI margin overall
  $kpiMargin = ($kpiNet > 0) ? (($kpiProfit / $kpiNet) * 100) : 0;

  // 3) Recent sales + profit per receipt + margin per receipt
  $sqlRecent = "
    SELECT
      s.id,
      s.receipt_no,
      s.created_at,
      s.gross_total,
      s.discount_amount,
      s.net_total,
      COALESCE(p.profit, 0) AS profit
    FROM sales s
    LEFT JOIN (
      SELECT si.sale_id,
             SUM((si.price - COALESCE(i.capital_price,0)) * si.quantity) AS profit
      FROM sales_items si
      LEFT JOIN inventory i ON i.barcode = si.barcode
      GROUP BY si.sale_id
    ) p ON p.sale_id = s.id
    WHERE $statusFilter
    ORDER BY s.created_at DESC
    LIMIT 10
  ";
  $stmtR = $conn->prepare($sqlRecent);
  $stmtR->execute();
  $recentRes = $stmtR->get_result();

  $recent = [];
  while ($r = $recentRes->fetch_assoc()) {
    $net = (float)($r["net_total"] ?? 0);
    $profit = (float)($r["profit"] ?? 0);
    $r["margin"] = ($net > 0) ? (($profit / $net) * 100) : 0; // ✅ new
    $recent[] = $r;
  }

  echo json_encode([
    "ok" => true,
    "range" => $range,
    "from" => $from,
    "to" => $to,
    "kpi" => [
      "gross" => $kpiGross,
      "discount" => $kpiDisc,
      "net" => $kpiNet,
      "profit" => $kpiProfit,
      "margin" => $kpiMargin, // ✅ new
      "tx" => $kpiTx
    ],
    "trend" => [
      "labels" => $labels,
      "gross" => $grossArr,
      "discount" => $discArr,
      "net" => $netArr,
      "profit" => $profitArr,
      "margin" => $marginArr, // ✅ new
      "tx" => $txArr
    ],
    "recent" => $recent
  ]);
} catch (Throwable $e) {
  echo json_encode(["ok" => false, "msg" => $e->getMessage()]);
}
