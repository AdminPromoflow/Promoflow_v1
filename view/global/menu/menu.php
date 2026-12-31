<?php
$menuViewBase = htmlspecialchars(($promoflowBase ?? '../..') . '/view', ENT_QUOTES, 'UTF-8');
$cssFile = __DIR__ . '/menu.css';
$jsFile  = __DIR__ . '/menu.js';

$cssTime = file_exists($cssFile) ? filemtime($cssFile) : time();
$jsTime  = file_exists($jsFile)  ? filemtime($jsFile)  : time();
?>

<link rel="stylesheet" href="<?= $menuViewBase ?>/global/menu/menu.css?v=<?= $cssTime ?>">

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
<script src="<?= $menuViewBase ?>/global/menu/menu.js?v=<?= $jsTime ?>" defer></script>
