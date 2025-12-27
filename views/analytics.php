<?php
// views/analytics.php
require_once "../functions/auth.php";
require_login();
$employeeName = $_SESSION["username"] ?? "Employee";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>JVT AGRI-System | Sales Analytics</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />

  <link rel="stylesheet" href="../assets/css/adminlte.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
</head>

<body class="layout-fixed sidebar-expand-lg sidebar-open bg-body-tertiary">
  <div class="app-wrapper">

    <!-- Header -->
    <nav class="app-header navbar navbar-expand bg-body">
      <div class="container-fluid">
        <ul class="navbar-nav">
          <li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#"><i class="bi bi-list"></i></a></li>
          <li class="nav-item"><span class="nav-link fw-semibold">Analytics</span></li>
        </ul>
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><span class="nav-link"><i class="bi bi-person-circle"></i> <strong><?= htmlspecialchars($employeeName) ?></strong></span></li>
          <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
      </div>
    </nav>

    <!-- Sidebar -->
    <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
      <div class="sidebar-brand">
        <a href="#" class="brand-link">
          <span class="brand-text fw-light">JVT AGRI-System</span>
        </a>
      </div>

      <div class="sidebar-wrapper">
        <nav class="mt-2">
          <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="navigation" data-accordion="false">
            <li class="nav-item menu-open">
              <a href="#" class="nav-link">
                <i class="nav-icon bi bi-speedometer"></i>
                <p>Dashboard <i class="nav-arrow bi bi-chevron-right"></i></p>
              </a>

              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="pos.php" class="nav-link">
                    <i class="nav-icon bi bi-circle"></i>
                    <p>POS</p>
                  </a>
                </li>

                <li class="nav-item">
                  <a href="inventory.php" class="nav-link">
                    <i class="nav-icon bi bi-circle"></i>
                    <p>Inventory</p>
                  </a>
                </li>

                <li class="nav-item">
                  <a href="sales.php" class="nav-link ">
                    <i class="nav-icon bi bi-circle"></i>
                    <p>Sales</p>
                  </a>
                </li>

                <li class="nav-item">
                  <a href="analytics.php" class="nav-link active">
                    <i class="nav-icon bi bi-circle"></i>
                    <p>Analytics</p>
                  </a>
                </li>
              </ul>
            </li>
          </ul>
        </nav>
      </div>
    </aside>

    <!-- Main -->
    <main class="app-main">
      <div class="app-content-header">
        <div class="container-fluid">
          <div class="row">
            <div class="col-sm-6">
              <h3 class="mb-0">Sales Analytics</h3>
            </div>
          </div>
        </div>
      </div>

      <div class="app-content">
        <div class="container-fluid">

          <!-- Filters -->
          <div class="card mb-3">
            <div class="card-body">
              <div class="row g-2 align-items-end">
                <div class="col-md-3">
                  <label class="form-label">Range</label>
                  <select class="form-select" id="range">
                    <option value="daily" selected>Daily (last 14 days)</option>
                    <option value="weekly">Weekly (last 12 weeks)</option>
                    <option value="monthly">Monthly (last 12 months)</option>
                  </select>
                </div>

                <div class="col-md-3">
                  <label class="form-label">From</label>
                  <input type="date" class="form-control" id="fromDate">
                </div>

                <div class="col-md-3">
                  <label class="form-label">To</label>
                  <input type="date" class="form-control" id="toDate">
                </div>

                <div class="col-md-3">
                  <button class="btn btn-primary w-100" id="btnApply">
                    <i class="bi bi-funnel"></i> Apply
                  </button>
                </div>
              </div>

              <small class="text-muted d-block mt-2">
                Tip: Leave From/To blank to use the default range.
              </small>
            </div>
          </div>

          <!-- KPI cards -->
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <div class="card">
                <div class="card-body">
                  <div class="d-flex justify-content-between">
                    <div>
                      <div class="text-muted">Gross Sales</div>
                      <div class="fs-4 fw-bold" id="kpiGross">₱0.00</div>
                    </div>
                    <i class="bi bi-cash-coin fs-3"></i>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="card">
                <div class="card-body">
                  <div class="d-flex justify-content-between">
                    <div>
                      <div class="text-muted">Discounts</div>
                      <div class="fs-4 fw-bold" id="kpiDiscount">₱0.00</div>
                    </div>
                    <i class="bi bi-tag fs-3"></i>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="card">
                <div class="card-body">
                  <div class="d-flex justify-content-between">
                    <div>
                      <div class="text-muted">Net Sales</div>
                      <div class="fs-4 fw-bold" id="kpiNet">₱0.00</div>
                    </div>
                    <i class="bi bi-graph-up-arrow fs-3"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <div class="card">
                <div class="card-body">
                  <div class="d-flex justify-content-between">
                    <div>
                      <div class="text-muted">Profit</div>
                      <div class="fs-4 fw-bold text-success" id="kpiProfit">₱0.00</div>
                    </div>
                    <i class="bi bi-piggy-bank fs-3"></i>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="card">
                <div class="card-body">
                  <div class="d-flex justify-content-between">
                    <div>
                      <div class="text-muted">Profit Margin</div>
                      <div class="fs-4 fw-bold" id="kpiMargin">0%</div>
                    </div>
                    <i class="bi bi-percent fs-3"></i>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="card">
                <div class="card-body">
                  <div class="d-flex justify-content-between">
                    <div>
                      <div class="text-muted"># Transactions</div>
                      <div class="fs-4 fw-bold" id="kpiTx">0</div>
                    </div>
                    <i class="bi bi-receipt fs-3"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Chart -->
          <div class="card mb-3">
            <div class="card-header fw-semibold">
              Sales Trend
            </div>
            <div class="card-body">
              <div style="min-height:320px;">
                <canvas id="salesChart"></canvas>
              </div>
            </div>
          </div>

          <!-- Recent sales table -->
          <div class="card">
            <div class="card-header fw-semibold">
              Recent Sales
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm align-middle">
                  <thead class="table-dark">
                    <tr>
                      <th>Receipt</th>
                      <th>Date</th>
                      <th class="text-end">Gross</th>
                      <th class="text-end">Discount</th>
                      <th class="text-end">Net</th>
                      <th class="text-end">Profit</th>
                      <th class="text-end">Margin %</th> <!-- ✅ NEW -->
                    </tr>
                  </thead>
                  <tbody id="recentSalesBody">
                    <tr>
                      <td colspan="7" class="text-center text-muted">Loading...</td> <!-- ✅ 5 -> 6 -->
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

        </div>
      </div>
    </main>

    <footer class="app-footer">
      <strong>Copyright &copy; 2025 JVT AGRICULTURAL SUPPLY</strong>
      All rights reserved.
    </footer>

  </div>

  <!-- Required scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
  <script src="../assets/js/adminlte.js"></script>

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin="anonymous"></script>

  <!-- Your analytics JS -->
  <script src="../js/analytics.js"></script>
</body>

</html>
