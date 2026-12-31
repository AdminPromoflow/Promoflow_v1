<?php
require_once __DIR__ . '/../../../controller/promoflow/admin_access.php';
try { $sidebarIsAdmin = PromoflowAdminAccess::current() !== null; } catch (Throwable $e) { $sidebarIsAdmin = false; }
$sidebarCssFile = __DIR__ . '/section_sidebar_navigation.css';
$sidebarJsFile = __DIR__ . '/section_sidebar_navigation.js';
$sidebarCurrentPage = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
$sidebarClass = static function (string $page) use ($sidebarCurrentPage): string {
    return 'sidebar-left-menu-item' . ($sidebarCurrentPage === $page ? ' is-active' : '');
};
?>

<link rel="stylesheet" href="../../view/global/section_sidebar_navigation/section_sidebar_navigation.css?v=<?= file_exists($sidebarCssFile) ? filemtime($sidebarCssFile) : time() ?>">

<button id="sidebar-open" class="sidebar-open is-hidden" type="button" aria-label="Open navigation" aria-controls="dashboard-sidebar" aria-expanded="true">
  <img src="../../view/global/section_sidebar_navigation/img/menu.png" alt="">
</button>

<aside id="dashboard-sidebar" class="section-sidebar-navigation side-open" aria-label="Dashboard navigation">
  <button id="sidebar-close" class="sidebar-close" type="button" aria-label="Close navigation">
    <img src="../../view/global/section_sidebar_navigation/img/close_icon.png" alt="">
  </button>

  <a class="sidebar-header" href="../../view/overview/index.php" aria-label="Promoflow Operations dashboard">
    <img class="sidebar-brand-icon" src="../../view/global/section_sidebar_navigation/img/logo_promoflow.png" alt="Promoflow logo">
    <span class="sidebar-title">
      <strong>Promoflow</strong>
      <small>Operations</small>
    </span>
  </a>

  <nav class="sidebar-left-menu">
    <?php if ($sidebarIsAdmin): ?>
    <a class="<?= $sidebarClass('manufacturers') ?>" href="../../view/manufacturers/index.php" <?= $sidebarCurrentPage === 'manufacturers' ? 'aria-current="page"' : '' ?>>
      <span class="sidebar-item-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="M3 21V4h4l1 9 6-5v5l7-5v13H3Z M7 17h2m3 0h2m3 0h1"/></svg></span>
      <span>Manufacturers</span>
    </a>
    <a class="<?= $sidebarClass('supplier_promotions') ?>" href="../../view/supplier_promotions/index.php" <?= $sidebarCurrentPage === 'supplier_promotions' ? 'aria-current="page"' : '' ?>>
      <span class="sidebar-item-icon" aria-hidden="true">%</span>
      <span>Supplier Promotions</span>
    </a>
    <?php endif; ?>
    <a class="<?= $sidebarClass('overview') ?>" href="../../view/overview/index.php" <?= $sidebarCurrentPage === 'overview' ? 'aria-current="page"' : '' ?>>
      <span class="sidebar-item-icon" aria-hidden="true">⌂</span>
      <span>Overview</span>
    </a>

    <a class="<?= $sidebarClass('messages') ?>" href="../../view/messages/index.php" <?= $sidebarCurrentPage === 'messages' ? 'aria-current="page"' : '' ?>>
      <span class="sidebar-item-icon" aria-hidden="true">✉</span>
      <span>Messages</span>
    </a>

    <button class="sidebar-left-menu-item" type="button" data-sidebar-placeholder="Approvals">
      <span class="sidebar-item-icon" aria-hidden="true">✓</span>
      <span>Approvals</span>
    </button>

    <?php if ($sidebarIsAdmin):
      $dot63Base = rtrim(getenv('DOT63_ASSET_BASE') ?: (strpos(__DIR__, '/Applications/XAMPP/') === 0 ? '/Dot63_v1' : '/dot63'), '/');
    ?>
    <a class="sidebar-left-menu-item" href="<?= htmlspecialchars($dot63Base, ENT_QUOTES, 'UTF-8') ?>/view/manufacturer_orders/index.php">
      <span class="sidebar-item-icon" aria-hidden="true">▣</span>
      <span>Orders</span>
    </a>
    <?php endif; ?>

    <a class="<?= $sidebarClass('user_manager') ?>" id="open_user_manager" href="../../view/user_manager/index.php" <?= $sidebarCurrentPage === 'user_manager' ? 'aria-current="page"' : '' ?>>
      <span class="sidebar-item-icon" aria-hidden="true">♙</span>
      <span>User Manager</span>
    </a>
    <button class="sidebar-left-menu-item" type="button" data-clear-cache title="Actualiza los archivos y datos de esta página sin cerrar sesión.">
      <span class="sidebar-item-icon" aria-hidden="true">↻</span>
      <span>Limpiar caché</span>
    </button>
  </nav>
</aside>

<script src="../../view/global/section_sidebar_navigation/section_sidebar_navigation.js?v=<?= file_exists($sidebarJsFile) ? filemtime($sidebarJsFile) : time() ?>" defer></script>
