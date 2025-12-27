// js/functions.js

document.addEventListener("DOMContentLoaded", () => {
  // ---------- Elements ----------
  const barcodeEl = document.getElementById("barcode");
  const productEl = document.getElementById("product_name");
  const qtyEl = document.getElementById("quantity");
  const priceEl = document.getElementById("price");
  const msgEl = document.getElementById("barcodeMsg");
  const leftSection = document.getElementById("leftSection");

  // Cash + change
  const cashTenderedEl = document.getElementById("cashTendered");
  const changeAmountEl = document.getElementById("changeAmount");

  // Order-level discount
  const applyDiscountEl = document.getElementById("applyDiscount");
  const discountAmountEl = document.getElementById("discountAmount");
  const netTotalEl = document.getElementById("netTotal");

  // Optional clock
  const clockEl = document.getElementById("posClock");

  // Page safety
  if (!barcodeEl || !leftSection || !productEl || !qtyEl || !priceEl) return;

  // ---------- Helpers ----------
  function setMsg(text, cls = "text-muted") {
    if (!msgEl) return;
    msgEl.className = cls;
    msgEl.textContent = text;
  }

  // Live preview debounce state
  let lookupTimer = null;
  let lastLookupBarcode = "";

  function resetFormForNextScan() {
    barcodeEl.value = "";
    productEl.value = "";
    priceEl.value = "";
    qtyEl.value = 1;
    lastLookupBarcode = "";
    setMsg("", "text-muted");
    barcodeEl.focus();
  }

  function resetCashUI() {
    if (cashTenderedEl) cashTenderedEl.value = "";
    if (changeAmountEl) changeAmountEl.value = "0.00";
  }

  function getGrossFromTable() {
    const grossHidden = document.getElementById("grossTotal");
    return grossHidden ? parseFloat(grossHidden.value || "0") : 0;
  }

  function getDiscountFromUI(gross) {
    let disc = 0;

    if (applyDiscountEl && discountAmountEl && applyDiscountEl.checked) {
      disc = parseFloat(discountAmountEl.value || "0");
      if (Number.isNaN(disc) || disc < 0) disc = 0;
      if (disc > gross) disc = gross;
      // keep UI tidy
      discountAmountEl.value = disc.toFixed(2);
    }
    return disc;
  }

  function recomputeTotals() {
    const gross = getGrossFromTable();
    const disc = getDiscountFromUI(gross);

    const net = gross - disc;
    if (netTotalEl) netTotalEl.value = net.toFixed(2);

    recomputeChange();
  }

  function recomputeChange() {
    if (!cashTenderedEl || !changeAmountEl) return;

    const gross = getGrossFromTable();
    const disc = getDiscountFromUI(gross);
    const net = gross - disc;

    const cash = parseFloat(cashTenderedEl.value || "0");
    const change = cash - net;

    changeAmountEl.value = (Number.isFinite(change) ? change : 0).toFixed(2);
  }

  // fixes "discount input can't be edited" due to restore state / caching
  function syncDiscountUI() {
    if (!applyDiscountEl || !discountAmountEl) return;
    discountAmountEl.disabled = !applyDiscountEl.checked;
    if (!applyDiscountEl.checked) discountAmountEl.value = "0";
    recomputeTotals();
  }

  async function loadTempTable() {
    const html = await fetch("../functions/temp_table.php", { cache: "no-store" }).then((r) => r.text());
    leftSection.innerHTML = html;
    recomputeTotals();
    recomputeChange();
  }

  async function fetchProduct(barcode) {
    const res = await fetch(
      `../functions/get_product.php?barcode=${encodeURIComponent(barcode)}`,
      { cache: "no-store" }
    );
    return await res.json();
  }

  // live preview fill for product name + price
  async function previewProduct(barcode) {
    const b = (barcode || "").trim();

    if (!b) {
      productEl.value = "";
      priceEl.value = "";
      lastLookupBarcode = "";
      setMsg("", "text-muted");
      return;
    }

    // Avoid repeated lookups for same barcode
    if (b === lastLookupBarcode) return;
    lastLookupBarcode = b;

    setMsg("Looking up product...", "text-muted");

    try {
      const prod = await fetchProduct(b);

      if (!prod.ok) {
        productEl.value = "";
        priceEl.value = "";
        setMsg(prod.msg || "Barcode not found", "text-danger");
        return;
      }

      productEl.value = prod.product_name || "";
      priceEl.value = prod.price ?? "";
      setMsg("Ready (press Enter or click Add).", "text-success");
    } catch (e) {
      console.error("previewProduct error:", e);
      setMsg("Lookup failed.", "text-danger");
    }
  }

  async function addScan(barcode) {
    const payload = new URLSearchParams();
    payload.append("barcode", barcode);
    payload.append("quantity", qtyEl.value || 1);

    const res = await fetch("../functions/scan_to_temp.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: payload.toString(),
    });

    return await res.json();
  }

  // ---------- Actions ----------
  async function manualAdd() {
    const barcode = barcodeEl.value.trim();
    if (!barcode) {
      setMsg("Scan/enter a barcode first.", "text-danger");
      barcodeEl.focus();
      return;
    }

    const added = await addScan(barcode);
    if (added.ok) {
      setMsg("Added to cart!", "text-success");
      await loadTempTable();
      resetFormForNextScan();
    } else {
      setMsg(added.msg || "Error adding item", "text-danger");
    }
  }

  async function deleteItem(id) {
    if (!confirm("Delete this item?")) return;

    const payload = new URLSearchParams();
    payload.append("id", id);

    const res = await fetch("../functions/delete_temp.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: payload.toString(),
    });

    const data = await res.json();
    if (data.ok) {
      await loadTempTable();
      barcodeEl.focus();
    } else {
      alert(data.msg || "Delete failed");
    }
  }

  async function checkout() {
    const gross = getGrossFromTable();
    if (gross <= 0) {
      alert("No items to checkout.");
      return;
    }

    const disc = getDiscountFromUI(gross);
    const net = gross - disc;

    // Cash + change validation
    if (!cashTenderedEl || !changeAmountEl) {
      alert("Cash/Change fields not found. Add them in pos.php (cashTendered + changeAmount).");
      return;
    }

    let cash = parseFloat(cashTenderedEl.value || "0");
    if (Number.isNaN(cash) || cash < 0) cash = 0;

    if (cash < net) {
      alert(`Insufficient cash.\nNet: ₱${net.toFixed(2)}\nCash: ₱${cash.toFixed(2)}`);
      cashTenderedEl.focus();
      return;
    }

    const change = cash - net;
    changeAmountEl.value = change.toFixed(2); // keep UI consistent

    // Confirm checkout (now includes cash/change)
    const ok = confirm(
      `Checkout?\n` +
      `Gross: ₱${gross.toFixed(2)}\n` +
      `Discount: ₱${disc.toFixed(2)}\n` +
      `Net: ₱${net.toFixed(2)}\n` +
      `Cash: ₱${cash.toFixed(2)}\n` +
      `Change: ₱${change.toFixed(2)}`
    );
    if (!ok) return;

    // Send to backend
    const payload = new URLSearchParams();
    payload.append("discount_amount", disc.toFixed(2));
    payload.append("cash_tendered", cash.toFixed(2));
    payload.append("change_amount", change.toFixed(2));

    const res = await fetch("../functions/checkout.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: payload.toString(),
    });

    const data = await res.json();

    if (!data.ok) {
      alert(data.msg || "Checkout failed");
      return;
    }

    // Single prompt that includes print decision
    const wantPrint = confirm(
      `Sale saved!\nReceipt: ${data.receipt_no}\nNet Total: ₱${Number(data.net_total).toFixed(2)}\n\nPrint receipt now?`
    );

    // reset UI first
    await loadTempTable();
    resetFormForNextScan();

    // reset discount
    if (applyDiscountEl && discountAmountEl) {
      applyDiscountEl.checked = false;
      discountAmountEl.value = "0";
      syncDiscountUI();
    }

    // reset cash/change
    resetCashUI();

    // open receipt
    if (wantPrint) {
      const url = data.sale_id
        ? `../views/receipt.php?sale_id=${encodeURIComponent(data.sale_id)}`
        : `../views/receipt.php?receipt_no=${encodeURIComponent(data.receipt_no)}`;
      window.open(url, "_blank");
    }
  }

  // ---------- Events ----------
  // Live preview on barcode input (debounced)
  barcodeEl.addEventListener("input", () => {
    setMsg("Typing barcode…", "text-muted");
    if (lookupTimer) clearTimeout(lookupTimer);
    lookupTimer = setTimeout(() => previewProduct(barcodeEl.value), 120);
  });

  // Barcode scanners usually send ENTER after the code
  barcodeEl.addEventListener("keydown", async (e) => {
    if (e.key !== "Enter") return;
    e.preventDefault();

    const barcode = barcodeEl.value.trim();
    if (!barcode) return;

    setMsg("Adding to cart...", "text-muted");

    // fallback lookup for feedback
    if (!productEl.value || !priceEl.value) {
      const prod = await fetchProduct(barcode);
      if (!prod.ok) {
        setMsg(prod.msg || "Not found", "text-danger");
        resetFormForNextScan();
        return;
      }
      productEl.value = prod.product_name || "";
      priceEl.value = prod.price ?? "";
    }

    const added = await addScan(barcode);
    if (added.ok) {
      setMsg("Added to cart!", "text-success");
      await loadTempTable();
    } else {
      setMsg(added.msg || "Error adding item", "text-danger");
    }

    resetFormForNextScan();
  });

  // Discount UI
  if (applyDiscountEl && discountAmountEl) {
    syncDiscountUI();
    applyDiscountEl.addEventListener("change", syncDiscountUI);
    discountAmountEl.addEventListener("input", recomputeTotals);
  }

  // Cash input -> recompute change live
  if (cashTenderedEl) {
    cashTenderedEl.addEventListener("input", recomputeChange);
  }

  // Clock
  if (clockEl) {
    setInterval(() => {
      clockEl.innerHTML = `<i class="bi bi-clock"></i> ${new Date().toLocaleString()}`;
    }, 1000);
  }

  // Expose to inline onclick
  window.manualAdd = manualAdd;
  window.deleteItem = deleteItem;
  window.checkout = checkout;

  // ---------- Init ----------
  loadTempTable();
  recomputeTotals();
  recomputeChange();
  resetCashUI();
  barcodeEl.focus();
});
