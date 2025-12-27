<?php
require_once "../functions/auth.php";
require_login();

$employeeName = $_SESSION["username"] ?? "Employee";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>JVT AGRI-System | POS</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />

  <link rel="preload" href="../assets/css/adminlte.css" as="style" />
  <link rel="stylesheet" href="../assets/css/adminlte.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/styles/overlayscrollbars.min.css" crossorigin="anonymous" />

  <style>
    /* POS feel */
    .pos-card-title {
      font-weight: 700;
      letter-spacing: .2px;
    }

    .pos-total {
      font-size: 1.6rem;
      font-weight: 800;
    }

    .pos-sticky {
      position: sticky;
      top: 90px;
    }

    .barcode-input {
      font-size: 1.15rem;
      font-weight: 700;
      letter-spacing: .5px;
    }
  </style>
</head>

<body class="layout-fixed sidebar-expand-lg sidebar-open bg-body-tertiary">
  <div class="app-wrapper">

    <!-- Header -->
    <nav class="app-header navbar navbar-expand bg-body">
      <div class="container-fluid">

        <!-- Left -->
        <ul class="navbar-nav">
          <li class="nav-item">
            <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
              <i class="bi bi-list"></i>
            </a>
          </li>
          <li class="nav-item d-block">
            <span class="nav-link fw-semibold">Point of Sale</span>
          </li>
        </ul>

        <!-- Right -->
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <span class="nav-link">
              <i class="bi bi-person-circle"></i>
              <strong><?= htmlspecialchars($employeeName) ?></strong>
            </span>
          </li>
          <li class="nav-item">
            <span class="nav-link" id="posClock">
              <i class="bi bi-clock"></i> --
            </span>
          </li>
          <li class="nav-item">
            <a class="nav-link text-danger" href="../logout.php">
              <i class="bi bi-box-arrow-right"></i> Logout
            </a>
          </li>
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
                  <a href="pos.php" class="nav-link active">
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

    <!-- Main -->
    <main class="app-main">
      <div class="app-content">
        <div class="container-fluid">

          <div class="row g-3">

            <!-- LEFT: CART -->
            <div class="col-lg-8">
              <div class="card shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                  <div class="pos-card-title">
                    <i class="bi bi-cart3"></i> Current Cart
                  </div>
                  <small class="text-muted">Scan items using the barcode scanner</small>
                </div>

                <div class="card-body">
                  <!-- Table loads here -->
                  <div id="leftSection"></div>
                </div>
              </div>
            </div>

            <!-- RIGHT: SCAN + CHECKOUT -->
            <div class="col-lg-4">

              <div class="pos-sticky">

                <!-- Scan Card -->
                <div class="card shadow-sm mb-3">
                  <div class="card-header pos-card-title">
                    <i class="bi bi-upc-scan"></i> Scan Item
                  </div>
                  <div class="card-body">
                    <form onsubmit="return false;">
                      <div class="mb-2">
                        <label class="form-label">Barcode</label>
                        <input type="text" name="barcode" id="barcode" class="form-control barcode-input" autocomplete="off" autofocus>
                        <small id="barcodeMsg" class="text-muted"></small>
                      </div>

                      <div class="mb-2">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="product_name" id="product_name" class="form-control" readonly disabled>
                      </div>

                      <div class="mb-2">
                        <label class="form-label">Quantity</label>
                        <input type="number" name="quantity" id="quantity" class="form-control" value="1" min="1" required>
                      </div>

                      <div class="mb-2">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" name="price" id="price" class="form-control" readonly disabled>
                      </div>

                      <button type="button" class="btn btn-primary w-100" onclick="manualAdd()">
                        <i class="bi bi-plus-circle"></i> Add to Cart
                      </button>
                    </form>
                  </div>
                </div>

                <!-- Checkout Card -->
                <div class="card shadow-sm">
                  <div class="card-header pos-card-title">
                    <i class="bi bi-receipt-cutoff"></i> Checkout Summary
                  </div>

                  <div class="card-body">
                    <div class="form-check mb-2">
                      <input class="form-check-input" type="checkbox" id="applyDiscount">
                      <label class="form-check-label" for="applyDiscount">Apply discount to total</label>
                    </div>

                    <div class="mb-2">
                      <label class="form-label">Discount Amount (₱)</label>
                      <input type="number" step="0.01" min="0" id="discountAmount" class="form-control" value="0" disabled>
                    </div>

                    <div class="mb-2">
                      <label class="form-label">Net Total (₱)</label>
                      <input type="text" id="netTotal" class="form-control pos-total" readonly>
                    </div>

                    <div class="mb-2">
                      <label class="form-label">Cash Tendered (₱)</label>
                      <input type="number" step="0.01" min="0" id="cashTendered" class="form-control" value="">
                    </div>

                    <div class="mb-2">
                      <label class="form-label">Change (₱)</label>
                      <input type="text" id="changeAmount" class="form-control fw-bold" readonly value="0.00">
                    </div>


                    <button class="btn btn-success w-100 mt-2 py-2" onclick="checkout()">
                      <i class="bi bi-check2-circle"></i> Checkout / Save Sale
                    </button>

                    <small class="text-muted d-block mt-2">
                      * Checkout will deduct stock from inventory automatically.
                    </small>
                  </div>
                </div>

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

  <!-- POS logic -->
  <script src="../js/functions.js"></script>

  <!-- Required -->
  <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
  <script src="../assets/js/adminlte.js"></script>

  <!-- Sidebar scrollbar config (same as yours) -->
  <script>
    const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
    const Default = {
      scrollbarTheme: 'os-theme-light',
      scrollbarAutoHide: 'leave',
      scrollbarClickScroll: true
    };
    document.addEventListener('DOMContentLoaded', function() {
      const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);
      if (sidebarWrapper && OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined) {
        OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
          scrollbars: Default
        });
      }
    });
  </script>

  <!-- Clock -->
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const el = document.getElementById("posClock");
      if (!el) return;
      setInterval(() => {
        el.innerHTML = `<i class="bi bi-clock"></i> ${new Date().toLocaleString()}`;
      }, 1000);
    });
  </script>
</body>

</html>