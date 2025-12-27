// js/analytics.js

let chart;

function peso(n) {
  return "₱" + Number(n || 0).toFixed(2);
}

function pct(n) {
  return Number(n || 0).toFixed(2) + "%";
}

function setText(id, text) {
  const el = document.getElementById(id);
  if (el) el.textContent = text;
}

function setRecentSales(rows) {
  const body = document.getElementById("recentSalesBody");
  if (!body) return;

  if (!rows || rows.length === 0) {
    body.innerHTML = `<tr><td colspan="7" class="text-center text-muted">No sales found.</td></tr>`;
    return;
  }

  body.innerHTML = rows
    .map(
      (r) => `
    <tr>
      <td>${r.receipt_no ?? ""}</td>
      <td>${r.created_at ? new Date(r.created_at).toLocaleString() : ""}</td>
      <td class="text-end">${peso(r.gross_total)}</td>
      <td class="text-end">${peso(r.discount_amount)}</td>
      <td class="text-end fw-bold">${peso(r.net_total)}</td>
      <td class="text-end text-success fw-bold">${peso(r.profit)}</td>
      <td class="text-end fw-bold">${pct(r.margin)}</td>
    </tr>
  `
    )
    .join("");
}

function renderChart(labels, netArr, grossArr, profitArr, marginArr) {
  const ctx = document.getElementById("salesChart");
  if (!ctx) return;

  if (chart) chart.destroy();

  chart = new Chart(ctx, {
    type: "line",
    data: {
      labels: labels || [],
      datasets: [
        { label: "Net Sales", data: netArr || [], tension: 0.3, yAxisID: "y" },
        { label: "Gross Sales", data: grossArr || [], tension: 0.3, yAxisID: "y" },
        {
          label: "Profit",
          data: profitArr || [],
          tension: 0.3,
          borderDash: [6, 6],
          yAxisID: "y",
        },
        {
          label: "Profit Margin (%)",
          data: marginArr || [],
          tension: 0.3,
          borderDash: [2, 4],
          yAxisID: "y1",
        },
      ],
    },
    options: {
      responsive: true,
      plugins: { legend: { position: "top" } },
      scales: {
        y: { beginAtZero: true, title: { display: true, text: "Amount (₱)" } },
        y1: {
          beginAtZero: true,
          position: "right",
          grid: { drawOnChartArea: false },
          title: { display: true, text: "Margin (%)" },
        },
      },
    },
  });
}

// safer json fetch
async function fetchJson(url) {
  const res = await fetch(url, { cache: "no-store" });
  const text = await res.text();

  if (!res.ok) {
    console.error("Analytics HTTP error:", res.status, res.statusText, text);
    throw new Error(`HTTP ${res.status} ${res.statusText}`);
  }

  try {
    return JSON.parse(text);
  } catch {
    console.error("Analytics RAW response (not JSON):", text);
    throw new Error("Server did not return valid JSON.");
  }
}

async function loadAnalytics() {
  const range = document.getElementById("range")?.value || "daily";
  const from = document.getElementById("fromDate")?.value || "";
  const to = document.getElementById("toDate")?.value || "";

  const params = new URLSearchParams({ range });
  if (from) params.append("from", from);
  if (to) params.append("to", to);

  const url = `../functions/analytics_api.php?${params.toString()}`;

  setText("kpiGross", "...");
  setText("kpiDiscount", "...");
  setText("kpiNet", "...");
  setText("kpiProfit", "...");
  setText("kpiMargin", "..."); // ✅ NEW
  setText("kpiTx", "...");

  const body = document.getElementById("recentSalesBody");
  if (body) {
    body.innerHTML = `<tr><td colspan="7" class="text-center text-muted">Loading...</td></tr>`;
  }

  try {
    const data = await fetchJson(url);

    if (!data.ok) {
      alert(data.msg || "Failed to load analytics.");
      return;
    }

    // KPIs
    setText("kpiGross", peso(data.kpi?.gross));
    setText("kpiDiscount", peso(data.kpi?.discount));
    setText("kpiNet", peso(data.kpi?.net));
    setText("kpiProfit", peso(data.kpi?.profit));
    setText("kpiMargin", pct(data.kpi?.margin)); // ✅ NEW
    setText("kpiTx", String(data.kpi?.tx ?? 0));

    // Chart
    renderChart(
      data.trend?.labels,
      data.trend?.net,
      data.trend?.gross,
      data.trend?.profit,
      data.trend?.margin // ✅ NEW
    );

    // Table
    setRecentSales(data.recent);
  } catch (err) {
    console.error("loadAnalytics error:", err);
    alert(err.message || "Failed to load analytics.");
  }
}

document.addEventListener("DOMContentLoaded", () => {
  document.getElementById("btnApply")?.addEventListener("click", loadAnalytics);
  loadAnalytics();
});
