<?php
require_once __DIR__ . '/../../../controller/promoflow/admin_access.php';
try { $sidebarIsAdmin = PromoflowAdminAccess::current() !== null; } catch (Throwable $e) { $sidebarIsAdmin = false; }
$sidebarViewBase = htmlspecialchars(($promoflowBase ?? '../..') . '/view', ENT_QUOTES, 'UTF-8');
// Deployments may preserve file timestamps. Version the assets by their contents.
$sidebarCssVersion = substr(hash_file('sha256', __DIR__ . '/section_sidebar_navigation.css'), 0, 16);
$sidebarJsVersion = substr(hash_file('sha256', __DIR__ . '/section_sidebar_navigation.js'), 0, 16);
$sidebarCurrentPage = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
if ($sidebarCurrentPage === 'manufacturer_orders') $sidebarCurrentPage = 'orders';
if ($sidebarCurrentPage === 'preview_porduct') $sidebarCurrentPage = 'approvals';
$sidebarOtherPlatform = in_array($sidebarCurrentPage, ['order_W3P', 'order_lanyards4you'], true);
$sidebarClass = static function (string $page) use ($sidebarCurrentPage): string {
    return 'sidebar-left-menu-item' . ($sidebarCurrentPage === $page ? ' is-active' : '');
};
?>

<link rel="stylesheet" href="<?= $sidebarViewBase ?>/global/section_sidebar_navigation/section_sidebar_navigation.css?v=<?= $sidebarCssVersion ?>">

<button id="sidebar-open" class="sidebar-open is-hidden" type="button" aria-label="Open navigation" aria-controls="dashboard-sidebar" aria-expanded="true">
  <img src="<?= $sidebarViewBase ?>/global/section_sidebar_navigation/img/menu.png" alt="">
  Menu
</button>

<aside id="dashboard-sidebar" class="section-sidebar-navigation side-open" aria-label="Dashboard navigation">
  <button id="sidebar-close" class="sidebar-close" type="button" aria-label="Close navigation">
    <img src="<?= $sidebarViewBase ?>/global/section_sidebar_navigation/img/close_icon.png" alt="">
  </button>

  <a class="sidebar-header" href="<?= $sidebarViewBase ?>/overview/index.php" aria-label="Promoflow Operations dashboard">
    <img class="sidebar-brand-icon" src="<?= $sidebarViewBase ?>/global/section_sidebar_navigation/img/logo_promoflow.png" alt="Promoflow logo">
    <span class="sidebar-title">
      <strong>Promoflow</strong>
      <small>Operations</small>
    </span>
  </a>

  <nav class="sidebar-left-menu" aria-label="Operations">
    <a class="<?= $sidebarClass('overview') ?>" href="<?= $sidebarViewBase ?>/overview/index.php" data-overview <?= $sidebarCurrentPage === 'overview' ? 'aria-current="page"' : '' ?>>
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>
      Overview
    </a>

    <details class="sidebar-platform" open>
      <summary class="sidebar-left-menu-item">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 2 3 7v10l9 5 9-5V7zM3 7l9 5 9-5m-9 5v10M7.5 4.5l9 5"/></svg>
        DOC 63
        <svg class="sidebar-arrow" aria-hidden="true" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
      </summary>
      <div class="sidebar-submenu">
        <?php if ($sidebarIsAdmin): ?>
        <a class="<?= $sidebarClass('supplier_promotions') ?>" href="<?= $sidebarViewBase ?>/supplier_promotions/index.php" <?= $sidebarCurrentPage === 'supplier_promotions' ? 'aria-current="page"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/><path d="m5 19 14-14"/></svg>
          Supplier Promotions
        </a>
        <a class="<?= $sidebarClass('manufacturers') ?>" href="<?= $sidebarViewBase ?>/manufacturers/index.php" <?= $sidebarCurrentPage === 'manufacturers' ? 'aria-current="page"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 21V4h4l1 9 6-5v5l7-5v13H3Z M7 17h2m3 0h2m3 0h1"/></svg>
          Manufacturers
        </a>
        <a class="<?= $sidebarClass('dot63_orders') ?>" href="<?= $sidebarViewBase ?>/dot63_orders/index.php" <?= $sidebarCurrentPage === 'dot63_orders' ? 'aria-current="page"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 8l3-5h12l3 5v13H3zM3 8h18M9 12h6M12 3v5"/></svg>
          Orders
        </a>
        <?php endif; ?>
        <a class="<?= $sidebarClass('approvals') ?>" href="<?= $sidebarViewBase ?>/overview/index.php#dot63-approval-count" data-approvals <?= $sidebarCurrentPage === 'approvals' ? 'aria-current="location"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
          Approve Products for Publication
        </a>
      </div>
    </details>

    <details class="sidebar-platform" open>
      <summary class="sidebar-left-menu-item">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 7V5a2 2 0 0 1 2-2h5l3 4h6a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7zM3 10h18"/></svg>
        General
        <svg class="sidebar-arrow" aria-hidden="true" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
      </summary>
      <div class="sidebar-submenu">
        <?php if ($sidebarIsAdmin): ?>
        <a class="<?= $sidebarClass('orders') ?>" href="<?= $sidebarViewBase ?>/orders/index.php" <?= $sidebarCurrentPage === 'orders' ? 'aria-current="page"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M8 5H5v16h14V5h-3M8 3h8v4H8zM9 12h6m-6 4h4"/></svg>
          Orders
        </a>
        <?php endif; ?>
        <a class="<?= $sidebarClass('messages') ?>" href="<?= $sidebarViewBase ?>/messages/index.php" <?= $sidebarCurrentPage === 'messages' ? 'aria-current="page"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
          Messages
        </a>
        <a class="<?= $sidebarClass('user_manager') ?>" id="open_user_manager" href="<?= $sidebarViewBase ?>/user_manager/index.php" <?= $sidebarCurrentPage === 'user_manager' ? 'aria-current="page"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M16 4a4 4 0 0 1 0 8m2 3a5 5 0 0 1 4 5v1"/></svg>
          User Manager
        </a>
      </div>
    </details>

    <details class="sidebar-platform" <?= $sidebarOtherPlatform ? 'open' : '' ?>>
      <summary class="sidebar-left-menu-item">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m12 3 10 5-10 5L2 8zM2 12l10 5 10-5M2 16l10 5 10-5"/></svg>
        Other platforms
        <svg class="sidebar-arrow" aria-hidden="true" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
      </summary>
      <div class="sidebar-submenu">
        <a class="<?= $sidebarClass('order_W3P') ?>" href="<?= $sidebarViewBase ?>/order_W3P/index.php" <?= $sidebarCurrentPage === 'order_W3P' ? 'aria-current="page"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M6 8V3h12v5M6 17H3V8h18v9h-3M6 13h12v8H6zm11-2h1"/></svg>
          W3P
        </a>
        <?php if ($sidebarIsAdmin): ?>
        <a class="<?= $sidebarClass('order_lanyards4you') ?>" href="<?= $sidebarViewBase ?>/order_lanyards4you/index.php" <?= $sidebarCurrentPage === 'order_lanyards4you' ? 'aria-current="page"' : '' ?>>
          <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3l5 11h4l5-11M9 3l3 7 3-7M12 14v3M8 17h8v5H8z"/></svg>
          Lanyards4You
        </a>
        <?php endif; ?>
        <?php foreach (['Amazon', 'eBay', 'Hello Print', 'Ullman Sails'] as $platform): ?>
        <button class="sidebar-left-menu-item" type="button" data-sidebar-placeholder="<?= $platform ?>" aria-haspopup="dialog">
          <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          <?= $platform ?>
        </button>
        <?php endforeach; ?>
      </div>
    </details>

    <div class="sidebar-tools">
      <button class="sidebar-left-menu-item" type="button" data-clear-cache title="Refresh this page and its files without signing out.">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 10a8 8 0 1 0-1 7M20 4v6h-6"/></svg>
        Clean cache
      </button>
      <button class="sidebar-left-menu-item" type="button" data-logout>
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M10 4H4v16h6m4-13 5 5-5 5M8 12h11"/></svg>
        Logout
      </button>
    </div>
  </nav>
</aside>

<dialog id="sidebar-construction" aria-labelledby="sidebar-construction-title" aria-describedby="sidebar-construction-message">
  <h2 id="sidebar-construction-title"></h2>
  <p id="sidebar-construction-message">Under construction</p>
  <form method="dialog"><button type="submit" autofocus>OK</button></form>
</dialog>

<script src="<?= $sidebarViewBase ?>/global/section_sidebar_navigation/section_sidebar_navigation.js?v=<?= $sidebarJsVersion ?>" defer></script>
