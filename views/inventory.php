<?php
include "../connection/dbconn.php";
require_once "../functions/auth.php";
require_login();

// Fetch all products
$query = mysqli_query($conn, "SELECT * FROM inventory ORDER BY category ASC, product_name ASC");

// Fetch categories
$catRes = mysqli_query($conn, "SELECT DISTINCT category FROM inventory WHERE category <> '' ORDER BY category ASC");
$categories = [];
while ($c = mysqli_fetch_assoc($catRes)) $categories[] = $c['category'];

// Group products by category
$grouped = [];
while ($row = mysqli_fetch_assoc($query)) {
  $cat = trim($row['category'] ?? '');
  if ($cat === '') $cat = 'Uncategorized';
  $grouped[$cat][] = $row;
}

$employeeName = $_SESSION["username"] ?? "Employee";
?>
<!doctype html>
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
    .inv-toolbar {
      display: flex;
      gap: .75rem;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap
    }

    .inv-search {
      max-width: 420px
    }

    .cat-card {
      border: 1px solid rgba(0, 0, 0, .08);
      box-shadow: 0 6px 18px rgba(0, 0, 0, .06)
    }

    .cat-title {
      font-weight: 800;
      letter-spacing: .2px
    }

    .prod-card {
      cursor: pointer;
      border: 1px solid rgba(0, 0, 0, .08);
      transition: transform .08s ease
    }

    .prod-card:hover {
      transform: translateY(-2px)
    }

    .prod-img {
      height: 150px;
      object-fit: cover
    }

    .prod-name {
      font-weight: 700
    }

    .prod-meta {
      font-size: .9rem
    }

    .badge-stock {
      font-weight: 700
    }

    .price {
      font-weight: 800
    }

    .low-stock {
      border-color: rgba(220, 53, 69, .35) !important
    }

  </style>
</head>

<body class="layout-fixed sidebar-expand-lg sidebar-open bg-body-tertiary">
  <div class="app-wrapper">

    <!-- Header -->
    <nav class="app-header navbar navbar-expand bg-body">
      <div class="container-fluid">
        <ul class="navbar-nav">
          <li class="nav-item">
            <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list"></i></a>
          </li>
          <li class="nav-item d-block">
            <span class="nav-link fw-semibold">Inventory</span>
          </li>
        </ul>

        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <span class="nav-link"><i class="bi bi-person-circle"></i> <strong><?= htmlspecialchars($employeeName) ?></strong></span>
          </li>
          <li class="nav-item">
            <a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
          </li>
        </ul>
      </div>
    </nav>

    <!-- Sidebar -->
    <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
      <div class="sidebar-brand">
        <a href="#" class="brand-link"><span class="brand-text fw-light">JVT AGRI-System</span></a>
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
                  <a href="inventory.php" class="nav-link active">
                    <i class="nav-icon bi bi-circle"></i>
                    <p>Inventory</p>
                  </a>
                </li>

                
                <li class="nav-item">
                  <a href="sales.php" class="nav-link">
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

          <!-- Toolbar -->
          <div class="card mb-3">
            <div class="card-body inv-toolbar">
              <div class="d-flex gap-2 align-items-center flex-wrap">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add_product">
                  <i class="bi bi-plus-circle"></i> Add Item
                </button>
                <span class="text-muted">
                  <i class="bi bi-layers"></i> Categories: <strong><?= count($grouped) ?></strong>
                </span>
              </div>

              <div class="inv-search">
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-search"></i></span>
                  <input type="text" id="invSearch" class="form-control" placeholder="Search product name, barcode, category...">
                </div>
              </div>
            </div>
          </div>

          <!-- Category Sections -->
          <?php foreach ($grouped as $catName => $items): ?>
            <div class="card cat-card mb-3 inventory-category" data-category="<?= htmlspecialchars(strtolower($catName)) ?>">
              <div class="card-header d-flex justify-content-between align-items-center">
                <div class="cat-title"><i class="bi bi-folder2-open"></i> <?= htmlspecialchars($catName) ?></div>
                <span class="badge text-bg-secondary"><?= count($items) ?> item(s)</span>
              </div>

              <div class="card-body">
                <div class="row g-3">
                  <?php foreach ($items as $row):
                    $isLow = ((int)$row['quantity'] <= 5);
                  ?>
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2 inventory-item"
                      data-name="<?= htmlspecialchars(strtolower($row['product_name'])) ?>"
                      data-barcode="<?= htmlspecialchars(strtolower($row['barcode'])) ?>"
                      data-category="<?= htmlspecialchars(strtolower($catName)) ?>">

                      <div class="card prod-card <?= $isLow ? 'low-stock' : '' ?>"
                        data-bs-toggle="modal"
                        data-bs-target="#editModal<?= (int)$row['id'] ?>">

                        <img class="card-img-top prod-img"
                          src="../uploads/<?= htmlspecialchars($row['img_path']) ?>"
                          alt="<?= htmlspecialchars($row['product_name']) ?>">

                        <div class="card-body p-2">
                          <div class="prod-name text-truncate" title="<?= htmlspecialchars($row['product_name']) ?>">
                            <?= htmlspecialchars($row['product_name']) ?>
                          </div>

                          <div class="prod-meta d-flex justify-content-between align-items-center mt-1">
                            <span class="badge <?= $isLow ? 'text-bg-danger' : 'text-bg-dark' ?> badge-stock">
                              Qty: <?= (int)$row['quantity'] ?>
                            </span>
                            <span class="price">₱ <?= number_format((float)$row['selling_price'], 2) ?></span>
                          </div>

                          <div class="text-muted small text-truncate mt-1" title="<?= htmlspecialchars($row['barcode']) ?>">
                            <i class="bi bi-upc"></i> <?= htmlspecialchars($row['barcode']) ?>
                          </div>
                        </div>
                      </div>
                    </div>

                    <!-- EDIT MODAL -->
                    <div class="modal fade" id="editModal<?= (int)$row['id'] ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content">

                          <form action="../functions/update.php" method="POST" enctype="multipart/form-data">
                            <div class="modal-header">
                              <h5 class="modal-title">Edit Product: <?= htmlspecialchars($row['product_name']) ?></h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>

                            <div class="modal-body">
                              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

                              <div class="mb-3">
                                <label class="form-label">Product Name</label>
                                <input type="text" name="product_name" class="form-control" value="<?= htmlspecialchars($row['product_name']) ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Quantity</label>
                                <input type="number" name="quantity" class="form-control" value="<?= (int)$row['quantity'] ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Barcode</label>
                                <input type="text" name="barcode" class="form-control" value="<?= htmlspecialchars($row['barcode']) ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Category</label>
                                <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($row['category']) ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Capital Price</label>
                                <input type="number" step="0.01" name="capital_price" class="form-control" value="<?= htmlspecialchars($row['capital_price']) ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Selling Price</label>
                                <input type="number" step="0.01" name="selling_price" class="form-control" value="<?= htmlspecialchars($row['selling_price']) ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Change Product Image (optional)</label>
                                <input type="file" name="product_image" class="form-control" accept="image/*">
                              </div>
                            </div>

                            <div class="modal-footer d-flex justify-content-between">
                              <button type="button" class="btn btn-danger"
                                onclick="submitDelete(<?= (int)$row['id'] ?>)">
                                <i class="bi bi-trash"></i> Delete
                              </button>

                              <div class="d-flex gap-2">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="update" class="btn btn-primary">Save Changes</button>
                              </div>
                            </div>
                          </form>

                          <form id="deleteForm<?= (int)$row['id'] ?>" action="../functions/delete_product.php" method="POST" class="d-none">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                          </form>

                        </div>
                      </div>
                    </div>
                    <!-- /EDIT MODAL -->
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

        </div>
      </div>
    </main>

    <footer class="app-footer">
      <strong>&copy; 2025 JVT AGRICULTURAL SUPPLY</strong> All rights reserved.
    </footer>
  </div>

  <!-- Add Product Modal -->
  <div class="modal fade" id="add_product" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form action="../functions/add_product.php" method="POST" enctype="multipart/form-data">

          <div class="modal-header">
            <h5 class="modal-title">Add New Product</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>

          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Product Name</label>
              <input type="text" name="product_name" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Quantity</label>
              <input type="number" name="quantity" class="form-control" required>
            </div>

            <div class="mb-2">
              <label class="form-label">Category (Choose existing)</label>
              <select id="categorySelect" class="form-select">
                <option value="" selected>-- Select Category --</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                <?php endforeach; ?>
              </select>
              <small class="text-muted">Or type a new category below.</small>
            </div>

            <div class="mb-3">
              <label class="form-label">Category (New / Custom)</label>
              <input type="text" id="categoryInput" name="category" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Barcode Number</label>
              <input type="text" name="barcode" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Capital Price</label>
              <input type="number" step="0.01" name="capital_price" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Selling Price</label>
              <input type="number" step="0.01" name="selling_price" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Product Image</label>
              <input type="file" name="product_image" class="form-control" accept="image/*" required>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Add Product</button>
          </div>

        </form>
      </div>
    </div>
  </div>

  <!-- Core scripts -->
  <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
  <script src="../assets/js/adminlte.js"></script>

  <!-- Inventory page logic -->
  <script src="../js/inventory.js"></script>
</body>

</html>