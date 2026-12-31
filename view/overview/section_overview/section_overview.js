class SectionOverview {
  constructor() {
    this.tableOverviewDetails = document.getElementById("table_overview_details");

    if (this.tableOverviewDetails) {
      // Event delegation: un solo listener para todos los "Review"
      this.tableOverviewDetails.addEventListener("click", (e) => {
        const cell = e.target.closest(".link_review");
        if (!cell) return;

        const sku = cell.dataset.sku || "";
        const skuVariation = cell.dataset.skuVariation || "";

        this.reviewProduct(sku, skuVariation);
      });
    }

    const sections = document.getElementById("dot63-sections");
    const approvals = document.getElementById("dot63-approvals");
    const link = sections?.querySelector('[aria-controls="dot63-approvals"]');
    if (!link || !approvals) return;

    // The dashboard and the sidebar share the same approvals deep link.
    const updateView = () => {
      const selected = location.hash === link.hash;
      sections.classList.toggle("has-approvals", selected);
      approvals.hidden = !selected;
      if (selected) {
        link.setAttribute("aria-current", "location");
        this.getOverviewData();
        approvals.querySelector("h2").focus({ preventScroll: true });
        approvals.scrollIntoView({ block: "nearest" });
      } else {
        link.removeAttribute("aria-current");
      }
    };
    window.addEventListener("hashchange", updateView);
    updateView();
  }

  getOverviewData() {
    this.showOverviewMessage('Loading pending approvals…');
    const url = "../../controller/dot63/requests_63_api.php";
    const payload = { action: "get_API_overview_data" };

    return fetch(url, {
      method: "POST",
      credentials: "same-origin",
      cache: "no-store",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    })
      .then(async (result) => {
        const data = await result.json();
        if (!result.ok || !data.success) throw new Error(data.message || data.error || 'Could not load pending approvals. Please try again.');
        return data;
      })
      .then((data) => {
         // alert(JSON.stringify(data));
        if (data["success"]) {
          this.renderOverviewDetailsTable(data["result"]);
        }
      })
      .catch((err) => {
        const count = document.getElementById('dot63-approval-count');
        if (count) count.textContent = '—';
        this.showOverviewMessage(err.message || 'Could not load pending approvals. Please reload this page.');
      });
  }

  showOverviewMessage(message) {
    if (!this.tableOverviewDetails) return;
    this.tableOverviewDetails.innerHTML = '<tr><td colspan="7" role="status"></td></tr>';
    this.tableOverviewDetails.querySelector('td').textContent = message;
  }

  renderOverviewDetailsTable(data) {
    if (!this.tableOverviewDetails) return;

    this.tableOverviewDetails.innerHTML = "";

    const products = Array.isArray(data)
      ? data
      : Array.isArray(data?.result)
        ? data.result
        : [];

    const pendingProducts = products.filter((product) => {
      return product?.pending_status !== null && product?.pending_status !== undefined;
    });
    const count = document.getElementById('dot63-approval-count');
    if (count) count.textContent = String(pendingProducts.length);

    if (pendingProducts.length === 0) {
      this.tableOverviewDetails.innerHTML = `
        <tr>
          <td colspan="7">No pending products found.</td>
        </tr>
      `;
      return;
    }

    pendingProducts.forEach((product, i) => {
      const index = i + 1;

      const dateRaw = product?.status_requested_at ?? product?.date_status;
      const date = dateRaw === null || dateRaw === undefined || dateRaw === ""
        ? "-"
        : dateRaw;

      const supplier = product?.supplier?.company_name ?? "-";
      const name = product?.name ?? "";
      const status = `${product?.status_label || "Draft"} → ${product?.pending_status_label || "Requested status"}`;
      const approvalType = Number(product?.is_approved) === 1 ? "Status change" : "Product approval";

      const sku = product?.SKU ?? "";
      const skuVariation = product?.sku_variations ?? "";

      const escape = value => String(value ?? "").replace(/[&<>"']/g, character => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[character]));
      const safeSku = escape(sku);
      const safeSkuVar = escape(skuVariation);

      this.tableOverviewDetails.innerHTML += `
        <tr>
          <td>${index}</td>
          <td>${escape(date)}</td>
          <td>${approvalType}</td>
          <td>${escape(supplier)}</td>
          <td>${escape(name)}</td>
          <td>${escape(status)}</td>
          <td class="link_review"
              data-sku="${safeSku}"
              data-sku-variation="${safeSkuVar}">
            Review
          </td>
        </tr>
      `;
    });
  }

  reviewProduct(sku, skuVariation) {
    const url =
      `../../view/preview_porduct/index.php` +
      `?sku=${encodeURIComponent(sku)}` +
      `&sku_variation=${encodeURIComponent(skuVariation)}`;

    window.open(url, "_blank", "noopener,noreferrer");
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", () => new SectionOverview(), { once: true });
} else {
  new SectionOverview();
}
