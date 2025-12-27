// js/inventory.js

document.addEventListener("DOMContentLoaded", () => {
  // Delete
  window.submitDelete = function (id) {
    if (!confirm("Are you sure you want to delete this product?\nThis action cannot be undone.")) return;
    const form = document.getElementById("deleteForm" + id);
    if (form) form.submit();
  };

  // Search filter
  const searchEl = document.getElementById("invSearch");
  const items = document.querySelectorAll(".inventory-item");
  const catCards = document.querySelectorAll(".inventory-category");

  function applyFilter() {
    const q = (searchEl?.value || "").trim().toLowerCase();

    items.forEach((el) => {
      const name = el.dataset.name || "";
      const barcode = el.dataset.barcode || "";
      const cat = el.dataset.category || "";
      const show = !q || name.includes(q) || barcode.includes(q) || cat.includes(q);
      el.style.display = show ? "" : "none";
    });

    catCards.forEach((card) => {
      const visibleItems = card.querySelectorAll(".inventory-item:not([style*='display: none'])").length;
      card.style.display = visibleItems > 0 ? "" : "none";
    });
  }

  if (searchEl) searchEl.addEventListener("input", applyFilter);

  // Category dropdown -> fill category input
  const sel = document.getElementById("categorySelect");
  const input = document.getElementById("categoryInput");
  if (sel && input) {
    sel.addEventListener("change", () => {
      if (sel.value) input.value = sel.value;
    });
  }
});
