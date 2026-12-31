class SideNavigation {
  constructor() {
    this.sidebar = document.getElementById("dashboard-sidebar");
    this.btnOpen = document.getElementById("sidebar-open");
    this.btnClose = document.getElementById("sidebar-close");

    if (!this.sidebar || !this.btnOpen || !this.btnClose) return;

    this.btnOpen.addEventListener("click", () => {
      this.open();
      this.btnClose.focus({ preventScroll: true });
    });
    this.btnClose.addEventListener("click", () => {
      this.close();
      this.btnOpen.focus({ preventScroll: true });
    });
    this.sidebar.addEventListener("keydown", event => {
      if (event.key === "Escape") this.btnClose.click();
    });

    const compact = matchMedia("(max-width: 900px)");
    if (compact.matches) this.close();
    compact.addEventListener("change", () => compact.matches ? this.close() : this.open());

    const notice = document.getElementById("sidebar-construction");
    this.sidebar.querySelectorAll("[data-sidebar-placeholder]").forEach((item) => {
      item.addEventListener("click", () => {
        notice.querySelector("h2").textContent = item.dataset.sidebarPlaceholder;
        notice.showModal();
      });
    });

    const overview = this.sidebar.querySelector("[data-overview]");
    const approvals = this.sidebar.querySelector("[data-approvals]");
    if (overview && approvals && document.getElementById("dot63-approval-count")) {
      const updateLocation = () => {
        const inApprovals = location.hash === approvals.hash;
        const current = inApprovals ? approvals : overview;
        const other = inApprovals ? overview : approvals;
        current.classList.add("is-active");
        current.setAttribute("aria-current", inApprovals ? "location" : "page");
        other.classList.remove("is-active");
        other.removeAttribute("aria-current");
        if (inApprovals) {
          approvals.closest("details").open = true;
          if (compact.matches) this.close();
        }
      };
      window.addEventListener("hashchange", updateLocation);
      approvals.addEventListener("click", () => {
        if (compact.matches && location.hash === approvals.hash) this.close();
      });
      updateLocation();
    }

    const active = this.sidebar.querySelector("[aria-current]");
    const nav = this.sidebar.querySelector(".sidebar-left-menu");
    if (active && nav) {
      const offset = active.getBoundingClientRect().bottom - nav.getBoundingClientRect().bottom;
      if (offset > 0) nav.scrollTop += offset;
    }
  }

  open() {
    this.sidebar.inert = false;
    this.sidebar.classList.add("side-open");
    this.sidebar.classList.remove("side-close");
    this.btnOpen.classList.add("is-hidden");
    this.btnOpen.setAttribute("aria-expanded", "true");
  }

  close() {
    this.sidebar.inert = true;
    this.sidebar.classList.add("side-close");
    this.sidebar.classList.remove("side-open");
    this.btnOpen.classList.remove("is-hidden");
    this.btnOpen.setAttribute("aria-expanded", "false");
  }
}

document.addEventListener("DOMContentLoaded", () => new SideNavigation());
