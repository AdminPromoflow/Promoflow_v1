<?php
declare(strict_types=1);
require_once __DIR__.'/../../controller/dot63/promotion_database.php';
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
session_name('PROMOFLOW_FACTORY');
session_start(['use_strict_mode'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Lax',
    'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$profile = null;
$error = '';
try {
    require_once __DIR__.'/../../model/promoflow/manufacturers.php';
    $directory = new Manufacturers(promotionDatabase());
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) {
            throw new RuntimeException('Refresh this page and try again.',419);
        }
        if (isset($_POST['logout'])) {
            $_SESSION = [];
            session_destroy();
        } else {
            $login = $directory->authenticate((string)($_POST['email'] ?? ''),(string)($_POST['password'] ?? ''),$_SERVER['REMOTE_ADDR']);
            if (!$login) throw new RuntimeException('Invalid email or password.',401);
            session_regenerate_id(true);
            $_SESSION = ['account'=>$login];
        }
        header('Location: index.php',true,303);
        exit;
    }
    if (isset($_SESSION['account'])) {
        $account = $_SESSION['account'];
        $record = $directory->profile($account['id']);
        if ($record['active'] && $record['has_login'] && (int)$record['revision']===$account['revision']) $profile = $record;
        else unset($_SESSION['account']);
    }
} catch (Throwable $e) {
    if ($e->getCode()===404) unset($_SESSION['account']);
    else {
        $status = in_array($e->getCode(),[401,419,429],true) ? $e->getCode() : 503;
        http_response_code($status);
        $error = $status===503 ? 'Profile unavailable. Please try again later.' : $e->getMessage();
    }
}
function esc($text): string { return htmlspecialchars((string)$text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manufacturer | PromoFlow</title><link rel="stylesheet" href="../manufacturers/manufacturers.css"></head>
<body class="mf-profile"><main>
<small>PROMOFLOW / MANUFACTURER</small>
<section class="mf-panel">
<?php if ($profile): ?>
<h1><?= esc($profile['name']) ?></h1>
<dl>
<?php foreach (['email'=>'Production email','contact_name'=>'Contact','phone'=>'Phone','country'=>'Country','city'=>'City','address'=>'Address'] as $key=>$label): ?>
<div><dt><?= $label ?></dt><dd><?= esc($profile[$key] ?: '—') ?></dd></div>
<?php endforeach; ?>
</dl>
<form method="post"><input type="hidden" name="csrf" value="<?= esc($_SESSION['csrf']) ?>"><button name="logout">Sign out</button></form>
<?php else: ?>
<h1>Manufacturer sign in</h1>
<?php if ($error): ?><p role="alert"><?= esc($error) ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= esc($_SESSION['csrf']) ?>">
<label>Production email<input type="email" required name="email" autocomplete="username"></label>
<label>Password<input type="password" required name="password" autocomplete="current-password"></label>
<button>Sign in</button>
</form><a href="../login/index.php">Back to PromoFlow</a>
<?php endif; ?>
</section></main></body></html>
