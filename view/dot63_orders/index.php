<?php
declare(strict_types=1);

require_once __DIR__ . '/../../controller/promoflow/admin_access.php';
require_once __DIR__ . '/../../controller/dot63/promotion_database.php';
require_once __DIR__ . '/../../model/promoflow/dot63_orders.php';

header('Cache-Control: no-store');
try {
    PromoflowAdminAccess::requireAdmin();
    $csrf = PromoflowAdminAccess::token();
    $detailsFile = promotionAppRoot() . '/view/global/order_details/order_details.js';
    $detailsVersion = is_file($detailsFile) ? filemtime($detailsFile) : '1';
    $dotBase = rtrim(getenv('DOT63_ASSET_BASE') ?: (strpos(__DIR__, '/Applications/XAMPP/') === 0 ? '/Dot63_v1' : '/dot63'), '/');
} catch (Throwable $error) {
    if ($error->getCode() === 401) { header('Location: ../login/index.php'); exit; }
    if ($error->getCode() === 403) { http_response_code(403); exit('Administrator access required.'); }
    http_response_code(503);
    exit('Orders are temporarily unavailable.');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Orders | DOC 63 | Promoflow</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../user_manager/style.css?v=<?= filemtime(__DIR__ . '/../user_manager/style.css') ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($dotBase, ENT_QUOTES, 'UTF-8') ?>/view/global/order_details/order_details.css">
  <link rel="stylesheet" href="orders.css?v=<?= filemtime(__DIR__ . '/orders.css') ?>">
  <script src="orders.js?v=<?= filemtime(__DIR__ . '/orders.js') ?>" defer></script>
</head>
<body class="body-user-manager doc63-workspace">
<?php require __DIR__ . '/../global/menu/menu.php'; ?>
<div class="user-manager-shell">
  <?php require __DIR__ . '/../global/section_sidebar_navigation/section_sidebar_navigation.php'; ?>
  <main class="user-manager-content" id="doc63-orders" data-token="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"
        data-dot-base="<?= htmlspecialchars($dotBase, ENT_QUOTES, 'UTF-8') ?>" data-details-version="<?= $detailsVersion ?>">
    <header class="orders-heading">
      <div><small>DOC 63</small><h1>Orders</h1></div>
      <button type="button" id="orders-refresh">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 10a8.5 8.5 0 1 0-1 7M20 4v6h-6"/></svg>
        Refresh
      </button>
    </header>
    <div class="orders-card">
      <div role="tablist" aria-label="Order status">
        <?php foreach (Dot63Orders::STAGES as $stage => $label): ?>
        <button type="button" role="tab" id="tab-<?= $stage ?>" data-stage="<?= $stage ?>"
                aria-controls="orders-panel" aria-selected="<?= $stage === 'pending_proof' ? 'true' : 'false' ?>"
                tabindex="<?= $stage === 'pending_proof' ? 0 : -1 ?>">
          <?= $label ?><span aria-hidden="true">—</span>
        </button>
        <?php endforeach; ?>
      </div>
      <section role="tabpanel" id="orders-panel" aria-labelledby="tab-pending_proof" tabindex="0">
        <div id="orders-message" role="status">
          <svg aria-hidden="true" viewBox="0 0 24 24" hidden><path d="m12 2 9 5v10l-9 5-9-5V7zM3 7l9 5 9-5m-9 5v10M7.5 4.5l9 5"/></svg>
          <strong>Loading orders…</strong>
          <span></span>
        </div>
        <div id="orders-list"></div>
        <footer hidden>
          <button type="button" id="orders-prev">Previous</button>
          <span id="orders-page"></span>
          <button type="button" id="orders-next">Next</button>
        </footer>
      </section>
    </div>
  </main>
</div>
</body>
</html>
