// js/sales.js
document.addEventListener("DOMContentLoaded", () => {
  const wrap = document.getElementById("salesTableWrap");

  function qs(params) {
    const p = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => {
      if (v !== undefined && v !== null) p.append(k, v);
    });
    return p.toString();
  }

  function getFilters() {
    return {
      from: document.getElementById("dateFrom")?.value || "",
      to: document.getElementById("dateTo")?.value || "",
      search: document.getElementById("search")?.value || "",
    };
  }

  async function fetchText(url) {
    const res = await fetch(url, { cache: "no-store" });
    return await res.text();
  }

  // ✅ safer JSON fetcher that logs RAW response if JSON parse fails
  async function fetchJson(url, options = {}) {
    const res = await fetch(url, { cache: "no-store", ...options });
    const text = await res.text();

    console.log("fetchJson URL:", url);
    console.log("fetchJson HTTP:", res.status, res.statusText);
    console.log("fetchJson RAW:", text);

    if (!res.ok) {
      throw new Error(`HTTP ${res.status} ${res.statusText}`);
    }

    try {
      return JSON.parse(text);
    } catch {
      throw new Error("Response is not valid JSON. See console: fetchJson RAW.");
    }
  }

  // Load sales list (HTML)
  window.loadSales = async function loadSales() {
    if (!wrap) return;

    try {
      wrap.innerHTML = `<div class="text-muted">Loading sales...</div>`;
      const { from, to, search } = getFilters();

      const html = await fetchText(
        `../functions/sales_list.php?${qs({ from, to, search })}`
      );
      wrap.innerHTML = html;
    } catch (err) {
      console.error("loadSales error:", err);
      wrap.innerHTML = `<div class="alert alert-danger mb-0">Failed to load sales list.</div>`;
    }
  };

  window.resetFilters = function resetFilters() {
    const from = document.getElementById("dateFrom");
    const to = document.getElementById("dateTo");
    const search = document.getElementById("search");

    if (from) from.value = "";
    if (to) to.value = "";
    if (search) search.value = "";

    loadSales();
  };

  // Export sales based on current filters
  window.exportSales = function exportSales() {
    const { from, to, search } = getFilters();
    const url = `../functions/export_sales.php?${qs({ from, to, search })}`;
    window.location.href = url;
  };

  // Open modal and load sale details (JSON)
  window.openEditSale = async function openEditSale(saleId) {
    try {
      if (!saleId) {
        alert("Invalid sale id.");
        return;
      }

      const data = await fetchJson(
        `../functions/get_sale.php?sale_id=${encodeURIComponent(saleId)}`
      );

      if (!data || data.ok !== true) {
        alert(data && data.msg ? data.msg : "Failed to load sale.");
        return;
      }

      if (!data.sale) {
        alert("Server response missing 'sale' object.");
        return;
      }

      const sale = data.sale;

      const saleIdEl = document.getElementById("sale_id");
      const receiptEl = document.getElementById("receipt_no");
      const cashierEl = document.getElementById("cashier_username");
      const createdEl = document.getElementById("created_at");
      const discountEl = document.getElementById("discount_amount");
      const itemsWrap = document.getElementById("saleItemsWrap");

      if (!saleIdEl || !receiptEl || !cashierEl || !createdEl || !discountEl || !itemsWrap) {
        alert("Modal fields not found. Check your sales.php IDs.");
        return;
      }

      // Ensure hidden sale_id is set (important for modal printing)
      saleIdEl.value = (sale.id !== undefined && sale.id !== null) ? sale.id : saleId;

      receiptEl.value = sale.receipt_no ?? "";
      cashierEl.value = sale.cashier_username ?? "";
      createdEl.value = sale.created_at ?? "";
      discountEl.value = Number(sale.discount_amount || 0).toFixed(2);

      itemsWrap.innerHTML = data.items_html || `<div class="text-muted">No items.</div>`;

      const modalEl = document.getElementById("editSaleModal");
      if (!modalEl) {
        alert("Edit modal not found.");
        return;
      }

      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();
    } catch (err) {
      console.error("openEditSale error:", err);
      alert(
        "Failed to load sale.\n\n" +
          "Open DevTools Console and check:\n" +
          "- fetchJson HTTP (status)\n" +
          "- fetchJson RAW (server response)\n\n" +
          "Most common causes:\n" +
          "1) Wrong path/filename (404)\n" +
          "2) PHP warning/fatal error output before JSON"
      );
    }
  };

  // ✅ Print receipt from MODAL ONLY
  window.printReceiptFromModal = function printReceiptFromModal() {
    const saleIdEl = document.getElementById("sale_id");
    const saleId = saleIdEl ? String(saleIdEl.value || "").trim() : "";

    if (!saleId) {
      alert("No sale loaded yet. Click View first.");
      return;
    }

    const url = `../views/receipt.php?sale_id=${encodeURIComponent(saleId)}`;
    window.open(url, "_blank");
  };

  // ✅ Void sale
  window.voidSale = async function voidSale(saleId) {
    try {
      if (!saleId) {
        alert("Invalid sale ID.");
        return;
      }

      if (
        !confirm(
          "VOID this sale?\n\n• Inventory will be restored\n• This action cannot be undone"
        )
      ) {
        return;
      }

      const payload = new URLSearchParams();
      payload.append("sale_id", saleId);

      const data = await fetchJson("../functions/void_sale.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: payload.toString(),
      });

      if (data.ok) {
        alert(data.msg || "Sale successfully voided.");
        loadSales();
      } else {
        alert(data.msg || "Failed to void sale.");
      }
    } catch (err) {
      console.error("voidSale error:", err);
      alert(
        "Void failed.\n\n" +
          "Open DevTools Console and check:\n" +
          "- fetchJson HTTP (status)\n" +
          "- fetchJson RAW (server response)\n\n" +
          "Common cause: void_sale.php missing / PHP error / not returning JSON."
      );
    }
  };

  // Delete disabled (safe-mode)
  window.deleteSale = async function deleteSale() {
    alert("Delete is currently disabled for safety. Use 'Void' instead.");
  };

  // Enter key triggers apply when typing in search box
  const searchEl = document.getElementById("search");
  if (searchEl) {
    searchEl.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
        loadSales();
      }
    });
  }

  // Initial load
  loadSales();
});
