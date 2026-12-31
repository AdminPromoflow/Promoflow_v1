<?php
require_once __DIR__.'/../../controller/promoflow/admin_access.php';
header('Cache-Control: no-store');
try {
    if (!PromoflowAdminAccess::current()) {
        if (empty($_SESSION['is_logged'])) header('Location: ../login/index.php');
        else http_response_code(403);
        exit('Administrator access required.');
    }
    $csrf = PromoflowAdminAccess::token();
} catch (Throwable $error) {
    http_response_code(503);
    exit('Administration is unavailable.');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manufacturers | PromoFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../user_manager/style.css?v=<?= filemtime(__DIR__.'/../user_manager/style.css') ?>">
<link rel="stylesheet" href="manufacturers.css?v=<?= filemtime(__DIR__.'/manufacturers.css') ?>">
</head>
<body class="body-user-manager mf-admin">
<?php require __DIR__.'/../global/menu/menu.php'; ?>
<main class="user-manager-shell">
<?php require __DIR__.'/../global/section_sidebar_navigation/section_sidebar_navigation.php'; ?>
<section id="mf" class="user-manager-content" data-token="<?= htmlspecialchars($csrf, ENT_QUOTES) ?>">
    <header class="mf-heading">
        <div><small>PRODUCTION</small><h1>Manufacturers</h1></div>
        <button class="primary" id="new-maker">+ Add manufacturer</button>
    </header>
    <p role="status" id="mf-status">Loading manufacturers…</p>
    <section id="mf-list" class="mf-panel">
        <div class="mf-tools">
            <input type="search" id="mf-search" placeholder="Search name, country or email" aria-label="Search manufacturers">
            <select id="mf-filter" aria-label="Filter manufacturers"><option value="">All statuses</option><option value="1">Active</option><option value="0">Inactive</option></select>
            <span id="mf-count"></span>
        </div>
        <div id="mf-items"></div>
    </section>
    <form hidden id="mf-edit" class="mf-panel" autocomplete="off">
        <div class="mf-tools"><button type="button" id="mf-back">← Directory</button><h2 id="mf-title"></h2></div>
        <fieldset><legend>Company details</legend>
        <div class="mf-grid">
            <label>Manufacturer name<input name="name" required maxlength="150"></label>
            <label>Production email<input name="email" type="email" required maxlength="190"></label>
            <label>Contact name<input name="contact_name" maxlength="150"></label>
            <label>Phone<input name="phone" type="tel" maxlength="50"></label>
            <label>Country<input name="country" maxlength="100"></label>
            <label>City<input name="city" maxlength="100"></label>
            <label>Address<input name="address" maxlength="255"></label>
            <label>Status<select name="active"><option value="1">Active</option><option value="0">Inactive</option></select></label>
        </div></fieldset>
        <fieldset><legend>Manufacturer sign in</legend>
            <p id="login-note"></p>
            <div class="mf-grid"><label>New password (optional)<input autocomplete="new-password" name="password" type="password" minlength="12" maxlength="72" placeholder="At least 12 characters"></label>
            <label class="check"><input type="checkbox" name="disable_login"> Disable profile access</label></div>
        </fieldset>
        <fieldset><legend>Suppliers &amp; products</legend>
            <p>Link suppliers, then choose the products each one can send. Only administrators can change these permissions.</p>
            <div class="mf-tools"><input type="search" placeholder="Find a supplier" id="mf-supplier-search" aria-label="Find a supplier"><span id="mf-links"></span></div>
            <div id="mf-suppliers"></div>
        </fieldset>
        <footer><button id="remove-maker" type="button">Delete manufacturer</button><span role="alert" id="mf-error"></span><button class="primary" id="save-maker">Save manufacturer</button></footer>
    </form>
</section>
</main>
<script src="manufacturers.js?v=<?= filemtime(__DIR__.'/manufacturers.js') ?>" defer></script>
</body></html>
