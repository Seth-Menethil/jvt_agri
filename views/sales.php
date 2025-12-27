<?php
require_once "../functions/auth.php";
require_login();
$employeeName = $_SESSION["username"] ?? "Employee";
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>JVT AGRI-System | Sales</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="../assets/css/adminlte.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/styles/overlayscrollbars.min.css">

  <style>
    .page-title {
      font-weight: 800;
    }

    .sticky-tools {
      position: sticky;
      top: 90px;
      z-index: 5;
    }
  </style>
</head>

<body class="layout-fixed sidebar-expand-lg sidebar-open bg-body-tertiary">
  <div class="app-wrapper">

    <!-- Header -->
    <nav class="app-header navbar navbar-expand bg-body">
      <div class="container-fluid">
        <ul class="navbar-nav">
          <li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#"><i class="bi bi-list"></i></a></li>
          <li class="nav-item"><span class="nav-link fw-semibold">Sales</span></li>
        </ul>
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><span class="nav-link"><i class="bi bi-person-circle"></i> <strong><?= htmlspecialchars($employeeName) ?></strong></span></li>
          <li class="nav-item"><a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
      </div>
    </nav>

    <!-- Sidebar (same links as others) -->
    <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
      <div class="sidebar-brand"><span class="brand-text fw-light">JVT AGRI-System</span></div>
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
                  <a href="pos.php" class="nav-link ">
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
                  <a href="sales.php" class="nav-link active">
                    <i class="nav-icon bi bi-circle"></i>
                    <p>Sales</p>
                  </a>
                </li>

                <li class="nav-item">
                  <a href="analytics.php" class="nav-link ">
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

    <main class="app-main">
      <div class="app-content">
        <div class="container-fluid">

          <!-- Filters -->
          <div class="card sticky-tools mb-4">
            <div class="card-body">
              <div class="row g-2 align-items-end">
                <div class="col-md-3">
                  <label class="form-label">From</label>
                  <input type="date" id="dateFrom" class="form-control">
                </div>
                <div class="col-md-3">
                  <label class="form-label">To</label>
                  <input type="date" id="dateTo" class="form-control">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Search (receipt/cashier)</label>
                  <input type="text" id="search" class="form-control" placeholder="e.g. OR-2025... / Juan">
                </div>
                <div class="col-md-3 d-flex gap-2">
                  <button class="btn btn-primary w-100" onclick="loadSales()"><i class="bi bi-funnel"></i> Apply</button>
                  <button class="btn btn-outline-secondary w-100" onclick="resetFilters()"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                  <button class="btn btn-success w-100" onclick="exportSales()"><i class="bi bi-file-earmark-spreadsheet"></i> Export</button>
                </div>
              </div>
            </div>
          </div>
          <br><br><br>
          <!-- Table -->
          <div class="card mt-4">
            <div class="card-header"><strong><i class="bi bi-receipt"></i> Sales Records</strong></div>
            <div class="card-body mt-4">
              <div id="salesTableWrap" class="table-responsive"></div>
            </div>
          </div>

        </div>
      </div>
    </main>

    <footer class="app-footer">
      <strong>&copy; 2025 JVT AGRICULTURAL SUPPLY</strong>
    </footer>
  </div>

  <!-- Edit Modal -->
  <div class="modal fade" id="editSaleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <form action="../functions/update_sale.php" method="POST" onsubmit="return confirm('Save changes to this sale?');">
          <div class="modal-header">
            <h5 class="modal-title">Edit Sale</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>

          <div class="modal-body">
            <input type="hidden" name="sale_id" id="sale_id">

            <div class="row g-2">
              <div class="col-md-4">
                <label class="form-label">Receipt No</label>
                <input type="text" id="receipt_no" class="form-control" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label">Cashier</label>
                <input type="text" id="cashier_username" class="form-control" readonly>
              </div>
              <div class="col-md-4">
                <label class="form-label">Created</label>
                <input type="text" id="created_at" class="form-control" readonly>
              </div>
            </div>

            <hr>

            <div class="row g-2">
              <div class="col-md-4">
                <label class="form-label">Discount Amount (₱)</label>
                <input type="number" step="0.01" min="0" class="form-control" name="discount_amount" id="discount_amount">
              </div>
            </div>


            <div class="mt-3">
              <label class="form-label">Items</label>
              <div id="saleItemsWrap" class="table-responsive"></div>
              <small class="text-muted">
                For safety, this edit screen changes only discount/payment/notes. (We can add item-qty editing later.)
              </small>
            </div>
          </div>

          <div class="modal-footer d-flex justify-content-between">
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>

              <!-- ✅ NEW: Print button (modal only) -->
              <button type="button" class="btn btn-outline-secondary" onclick="printReceiptFromModal()">
                <i class="bi bi-printer"></i> Print Receipt
              </button>
            </div>

            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save"></i> Save Changes
            </button>
          </div>


        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/browser/overlayscrollbars.browser.es6.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.min.js"></script>
  <script src="../assets/js/adminlte.js"></script>

  <script src="../js/sales.js"></script>
</body>

</html>
