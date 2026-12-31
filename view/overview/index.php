<?php if (session_status() !== PHP_SESSION_ACTIVE) session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
  <meta name="description" content="Review approvals, messages and orders in the PromoFlow dashboard." />
  <meta name="author" content="Promoflow" />
  <meta name="keywords" content="PromoFlow, orders, approvals, messages" />
  <title>Operations Dashboard | Promoflow</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

  <link rel="icon" type="image/png" href="/assets/img/favicon.png" />

  <link rel="stylesheet" href="../user_manager/style.css?v=<?= filemtime(__DIR__ . '/../user_manager/style.css') ?>">
</head>

<body class="body-user-manager">
  <?php require __DIR__ . '/../global/menu/menu.php'; ?>
  <div class="user-manager-shell">
    <?php require __DIR__ . '/../global/section_sidebar_navigation/section_sidebar_navigation.php'; ?>
    <main class="user-manager-content">
      <?php require __DIR__ . '/section_overview/section_overview.php'; ?>
    </main>
  </div>
</body>
</html>
