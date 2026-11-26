<?php
require_once __DIR__ . '/../../controller/promoflow/admin_access.php';
require_once __DIR__ . '/../../controller/dot63/promotion_database.php';
try {
    PromoflowAdminAccess::requireAdmin();
    $promotionCsrf = PromoflowAdminAccess::token();
    $promotionRoot = promotionAppRoot();
} catch (Throwable $e) {
    if ($e->getCode() === 401) { header('Location: ../login/index.php'); exit; }
    http_response_code($e->getCode() === 403 ? 403 : 503);
    echo '<!doctype html><html lang="en"><meta charset="UTF-8"><title>Supplier promotions</title><body><h1>Supplier promotions</h1><p>'
        . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p><a href="../overview/index.php">Back to overview</a></body></html>';
    exit;
}
header('Cache-Control: no-store');
$promotionAdmin = true;
$promotionAssets = rtrim(getenv('DOT63_ASSET_BASE') ?: (strpos(__DIR__, '/Applications/XAMPP/') === 0 ? '/Dot63_v1' : '/dot63'), '/');
$promotionAssets = htmlspecialchars($promotionAssets . '/view/promotions_supplier', ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Supplier promotions | Promo Flow</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../user_manager/style.css?v=<?= filemtime(__DIR__ . '/../user_manager/style.css') ?>">
  <link rel="stylesheet" href="<?= $promotionAssets ?>/promotions.css?v=<?= filemtime($promotionRoot . '/view/promotions_supplier/promotions.css') ?>">
</head>
<body class="body-user-manager body-supplier-promotions">
  <?php require __DIR__ . '/../global/menu/menu.php'; ?>
  <main class="user-manager-shell">
    <?php require __DIR__ . '/../global/section_sidebar_navigation/section_sidebar_navigation.php'; ?>
    <div class="user-manager-content">
      <?php require $promotionRoot . '/view/promotions_supplier/workspace.php'; ?>
    </div>
  </main>
  <script src="<?= $promotionAssets ?>/promotions.js?v=<?= filemtime($promotionRoot . '/view/promotions_supplier/promotions.js') ?>" defer></script>
</body>
</html>
