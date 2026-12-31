<link rel="stylesheet" href="../../view/overview/section_overview/section_overview.css?v=<?= substr(hash_file('sha256', __DIR__ . '/section_overview.css'), 0, 12) ?>">

<section class="section-overview">

  <div class="section-overview-responsive">
    <header class="section-overview-header">
      <h1>Operations Dashboard</h1>
      <ul class="overview-platforms" aria-label="Platforms">
        <li>
          <a class="overview-platform is-active" href="#dot63-sections" aria-current="true" aria-controls="dot63-sections">
            <strong>DOC 63</strong>
            <span>Active</span>
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
          </a>
        </li>
        <?php foreach (['W3P', 'Lanyards4You', 'Amazon', 'eBay', 'HelloPrint', 'Walmart Sellers', 'Ullman Sails'] as $platform): ?>
          <li class="overview-platform">
            <strong><?= htmlspecialchars($platform, ENT_QUOTES, 'UTF-8') ?></strong>
            <span>Under construction</span>
          </li>
        <?php endforeach; ?>
      </ul>
    </header>

    <nav class="overview-sections" id="dot63-sections" aria-label="DOC 63" tabindex="-1">
      <?php if ($sidebarIsAdmin): ?>
        <a class="overview-section" href="../supplier_promotions/index.php" aria-labelledby="doc63-promotions-title">
          <svg class="overview-section-icon" aria-hidden="true" viewBox="0 0 24 24">
            <circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/><path d="m5 19 14-14"/>
          </svg>
          <span>
            <strong id="doc63-promotions-title">Supplier Promotions</strong>
            <small>Manage supplier offers and discounts.</small>
          </span>
        </a>
        <a class="overview-section" href="../manufacturers/index.php" aria-labelledby="doc63-manufacturers-title">
          <svg class="overview-section-icon" aria-hidden="true" viewBox="0 0 24 24">
            <path d="M3 21V4h4l1 9 6-5v5l7-5v13H3Z M7 17h2m3 0h2m3 0h1"/>
          </svg>
          <span>
            <strong id="doc63-manufacturers-title">Manufacturers</strong>
            <small>Manage manufacturers and their suppliers.</small>
          </span>
        </a>
        <a class="overview-section" href="../dot63_orders/index.php" aria-labelledby="doc63-orders-title">
          <svg class="overview-section-icon" aria-hidden="true" viewBox="0 0 24 24">
            <path d="M3 8l3-5h12l3 5v13H3zM3 8h18M9 12h6M12 3v5"/>
          </svg>
          <span>
            <strong id="doc63-orders-title">Orders</strong>
            <small>Track orders from proof to delivery and returns.</small>
          </span>
        </a>
      <?php endif; ?>
      <a class="overview-section" href="#dot63-approval-count" aria-labelledby="doc63-approvals-title" aria-controls="dot63-approvals">
        <svg class="overview-section-icon" aria-hidden="true" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
        </svg>
        <span>
          <strong id="doc63-approvals-title">Approvals</strong>
          <small>Review products for publication.</small>
        </span>
      </a>
    </nav>

    <div class="approvals-details-container" id="dot63-approvals" hidden>
      <h2 class="details-header" tabindex="-1">
        Approve Products for Publication on DOC 63
        <span id="dot63-approval-count" aria-live="polite">—</span>
      </h2>

      <div class="details-table-scroll">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Date</th>
              <th>Approval type</th>
              <th>Submitted by</th>
              <th>Product name</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>

          <tbody id="table_overview_details"></tbody>
        </table>
      </div>

    </div>
  </div>

</section>

<script src="../../view/overview/section_overview/section_overview.js?v=<?= substr(hash_file('sha256', __DIR__ . '/section_overview.js'), 0, 12) ?>" defer></script>
