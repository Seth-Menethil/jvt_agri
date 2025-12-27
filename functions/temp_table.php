<?php
require_once "../connection/dbconn.php";

$sql = "SELECT id, barcode, product_name, quantity, price
        FROM temp_order
        ORDER BY id DESC";
$res = $conn->query($sql);

$gross = 0;
?>
<table class="table table-bordered table-striped table-sm align-middle">
  <thead class="table-dark">
    <tr>
      <th>#</th>
      <th>Barcode</th>
      <th>Product</th>
      <th class="text-center">Qty</th>
      <th class="text-end">Price</th>
      <th class="text-end">Subtotal</th>
      <th class="text-center">Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($res && $res->num_rows > 0): ?>
      <?php $i=1; while($row = $res->fetch_assoc()):
        $qty = (int)$row['quantity'];
        $price = (float)$row['price'];
        $subtotal = $price * $qty;
        $gross += $subtotal;
      ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($row['barcode']) ?></td>
        <td><?= htmlspecialchars($row['product_name']) ?></td>
        <td class="text-center"><?= $qty ?></td>
        <td class="text-end"><?= number_format($price, 2) ?></td>
        <td class="text-end fw-bold"><?= number_format($subtotal, 2) ?></td>
        <td class="text-center">
          <button class="btn btn-danger btn-sm" onclick="deleteItem(<?= (int)$row['id'] ?>)">Delete</button>
        </td>
      </tr>
      <?php endwhile; ?>
      <tr class="table-light">
        <td colspan="5" class="text-end fw-bold">Gross Total</td>
        <td class="text-end fw-bold" id="grossCell"><?= number_format($gross, 2) ?></td>
        <td></td>
      </tr>
    <?php else: ?>
      <tr>
        <td colspan="7" class="text-center text-muted">No items in temp_order yet.</td>
      </tr>
    <?php endif; ?>
  </tbody>
</table>

<!-- hidden gross total (for JS) -->
<input type="hidden" id="grossTotal" value="<?= number_format($gross, 2, '.', '') ?>">
