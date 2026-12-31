<link rel="stylesheet" href="../../view/overview/section_overview/section_overview.css?v=<?= substr(hash_file('sha256', __DIR__ . '/section_overview.css'), 0, 12) ?>">

<section class="section-overview">

  <div class="section-overview-responsive">
    <header class="section-overview-header">
      <h1>Operations Dashboard</h1>
      <ul class="overview-platforms" aria-label="Platforms">
        <li>
          <a class="overview-platform is-active" href="#dot63-approval-count" aria-label="DOC 63, active. Approve Products for Publication">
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

    <div class="approvals-details-container">
      <h2 class="details-header">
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
