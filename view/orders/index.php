<?php
declare(strict_types=1);

require_once __DIR__.'/../../controller/promoflow/admin_access.php';
require_once __DIR__.'/../../controller/dot63/promotion_database.php';
require_once __DIR__.'/../../model/promoflow/order_suppliers.php';

header('Cache-Control: no-store');
try {
    PromoflowAdminAccess::requireAdmin();
    $dotRoot = promotionAppRoot();
    $dotBase = rtrim(getenv('DOT63_ASSET_BASE') ?: (strpos(__DIR__, '/Applications/XAMPP/') === 0 ? '/Dot63_v1' : '/dot63'), '/');
    $dotAssets = htmlspecialchars($dotBase, ENT_QUOTES, 'UTF-8');
    $supplier = $_GET['supplier'] ?? '';
    $supplierId = filter_var($supplier, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 0;
    $directory = !$supplierId && $supplier !== 'all';
    if ($directory) {
        require_once $dotRoot.'/model/supplier_orders.php';
        $suppliers = OrderSuppliers::withOrders(promotionDatabase());
    }
} catch (Throwable $e) {
    if ($e->getCode() === 401) { header('Location: ../login/index.php'); exit; }
    if ($e->getCode() === 403) { http_response_code(403); exit('Administrator access required.'); }
    error_log('Orders: '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine());
    http_response_code(503);
    exit('Orders are temporarily unavailable.');
}
?>
<!doctype html>
<html lang="en">
<head>
    <?php if (!$directory): ?>
    <script src="<?= $dotAssets ?>/view/global/security/request_security.js"></script>
    <?php endif; ?>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Orders | PromoFlow</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../user_manager/style.css?v=<?= filemtime(__DIR__.'/../user_manager/style.css') ?>">
    <link rel="stylesheet" href="<?= $dotAssets ?>/view/manufacturer_orders/production.css?v=<?= filemtime($dotRoot.'/view/manufacturer_orders/production.css') ?>">
    <link rel="stylesheet" href="orders.css?v=<?= filemtime(__DIR__.'/orders.css') ?>">
    <script src="orders.js?v=<?= filemtime(__DIR__.'/orders.js') ?>" defer></script>
</head>
<body class="body-user-manager doc63-workspace">
<?php require __DIR__.'/../global/menu/menu.php'; ?>
<div class="user-manager-shell">
  <?php require __DIR__.'/../global/section_sidebar_navigation/section_sidebar_navigation.php'; ?>
  <main id="production" class="user-manager-content" data-supplier="<?= $supplierId ?>" data-endpoint="<?= $dotAssets ?>/controller/order/manufacturers.php">
    <header>
        <div>
            <small>DOC 63 / PRODUCTION</small>
            <h1>Orders</h1>
        </div>
        <button id="refresh-production">Refresh</button>
    </header>
    <?php if ($directory): ?>
    <p>Select a supplier to view their orders.</p>
    <section class="order-list" aria-label="Orders by supplier">
        <div class="filters">
            <h2>Suppliers</h2>
            <input type="search" id="supplier-search" placeholder="Search by supplier name" aria-label="Search by supplier name">
            <a href="?supplier=all" class="order-link">All orders →</a>
        </div>
        <div id="supplier-list">
            <?php foreach ($suppliers as $item): ?>
            <a class="supplier-row" href="?supplier=<?= (int)$item['supplier_id'] ?>">
                <span class="supplier-initial" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($item['name'],0,1,'UTF-8'),'UTF-8'),ENT_QUOTES,'UTF-8') ?></span>
                <div class="supplier-info">
                    <strong><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <small>Supplier #<?= (int)$item['supplier_id'] ?></small>
                </div>
                <div class="supplier-date">
                    <small>Last order</small>
                    <time><?= htmlspecialchars(substr($item['last_order'] ?? '',0,10) ?: '—',ENT_QUOTES,'UTF-8') ?></time>
                </div>
                <div class="supplier-totals">
                    <strong><?= (int)$item['order_count'] ?> <?= $item['order_count']==1 ? 'order' : 'orders' ?></strong>
                    <small><?= (int)$item['job_count'] ?> <?= $item['job_count']==1 ? 'job' : 'jobs' ?></small>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <div id="supplier-count" role="status"><?= $suppliers ? count($suppliers).' '.(count($suppliers)===1 ? 'supplier' : 'suppliers') : 'No suppliers with orders yet.' ?></div>
    </section>
    <?php else: ?>
    <nav class="order-path" aria-label="Order navigation">
        <a href="index.php">← Suppliers</a>
        <strong id="selected-supplier" aria-current="page"><?= $supplierId ? '' : 'All orders' ?></strong>
    </nav>
    <section class="order-list" aria-label="Orders">
        <div class="filters">
            <input type="search" inputmode="numeric" id="production-search" placeholder="Order number" aria-label="Order number" maxlength="12">
            <span id="production-count" role="status"></span>
        </div>
        <div id="production-rows"></div>
        <footer><button id="production-prev">Previous</button><span id="production-page"></span><button id="production-next">Next</button></footer>
    </section>
    <?php endif; ?>
  </main>
</div>
<?php if (!$directory): ?>
<dialog id="dispatch" aria-labelledby="dispatch-title">
  <header>
    <div><small id="dispatch-order"></small><h2 id="dispatch-title">Email manufacturer</h2></div>
    <button id="dispatch-close" type="button" aria-label="Close email">×</button>
  </header>
  <div id="dispatch-scroll">
    <section id="dispatch-select" hidden>
      <h3>1. Choose jobs</h3>
      <div id="dispatch-jobs"></div>
      <h3><label for="dispatch-maker">2. Manufacturer</label></h3>
      <select id="dispatch-maker"></select>
      <p id="dispatch-hint"></p>
      <h3>3. Information to include</h3>
      <p>Order reference, supplier, job names and quantities are included. Prices and payment details are excluded.</p>
      <div id="dispatch-fields">
        <label><input type="checkbox" value="date" checked> Order date</label>
        <label><input type="checkbox" value="sku" checked> SKU</label>
        <label><input type="checkbox" value="specifications" checked> Specifications</label>
        <label><input type="checkbox" value="artwork"> Artwork PDFs</label>
        <label><input type="checkbox" value="delivery"> Delivery address</label>
      </div>
    </section>
    <section id="dispatch-preview" hidden>
      <h3 id="dispatch-to"></h3>
      <p id="dispatch-subject"></p>
      <pre id="dispatch-body"></pre>
    </section>
    <details id="dispatch-history" hidden><summary>Send history</summary><div></div></details>
  </div>
  <footer>
    <p id="dispatch-status" role="status"></p>
    <button type="button" id="dispatch-edit" hidden>Back</button>
    <button type="button" id="dispatch-primary" disabled>Preview email</button>
  </footer>
</dialog>
<?php endif; ?>
</body></html>
