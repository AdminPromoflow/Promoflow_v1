<?php
$menuViewBase = htmlspecialchars(($promoflowBase ?? '../..') . '/view', ENT_QUOTES, 'UTF-8');
$menuCssVersion = substr(hash_file('sha256', __DIR__ . '/menu.css'), 0, 12);
$menuJsVersion = substr(hash_file('sha256', __DIR__ . '/menu.js'), 0, 12);
?>

<link rel="stylesheet" href="<?= $menuViewBase ?>/global/menu/menu.css?v=<?= $menuCssVersion ?>">

<!-- ===== HEADER PRINCIPAL DE LA PÁGINA ===== -->
<header class="header_menu">
  <div class="title_menu">
    <h1>Promoflow</h1>
    <div class="logo_img">
      <a href="<?= $menuViewBase ?>/overview/index.php"><img src="<?= $menuViewBase ?>/global/menu/img/logo.png" alt="Promoflow logo" loading="lazy" decoding="async"></a>

    </div>
  </div>
</header>

<!-- ===== MENÚ MÓVIL ===== -->
<nav class="movil_menu" aria-label="Main menu">
  <input type="checkbox" id="toggle-menu" hidden>

  <label for="toggle-menu" class="menu_img" aria-label="Open menu">
    <img src="<?= $menuViewBase ?>/global/menu/img/menu.png" alt="Menu icon" loading="lazy" decoding="async">
  </label>

  <h2>Menu</h2>

  <ul>
    <li><a href="<?= $menuViewBase ?>/user_manager/index.php">User manager</a></li>
    <li><button type="button" class="menu-cache-button" data-clear-cache title="Actualiza los archivos y datos de esta página sin cerrar sesión.">Limpiar caché</button></li>
    <li id="logout"><a href="#" role="button">Logout</a></li>
  </ul>
</nav>

<p id="cache-refresh-status" class="cache-refresh-status" role="status" aria-live="polite" hidden></p>

<!-- load menu.js with cache busting -->
<script src="<?= $menuViewBase ?>/global/menu/menu.js?v=<?= $menuJsVersion ?>" defer></script>
