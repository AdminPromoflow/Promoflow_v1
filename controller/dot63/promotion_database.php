<?php
/** The two portals share Dot63's promotion model and database, never duplicate records. */
function promotionAppRoot(): string
{
    $configured = trim((string)getenv('DOT63_APP_ROOT'));
    return promotionResolveAppRoot(dirname(__DIR__, 2), $configured);
}

function promotionResolveAppRoot(string $promoflowRoot, string $configured = ''): string
{
    $parent = dirname($promoflowRoot);
    // Hostinger serves Promo Flow from public_html and Dot63 from public_html/dot63.
    // Local XAMPP checkouts normally sit beside each other instead.
    $candidates = $configured !== '' ? [$configured] : [
        $promoflowRoot . '/dot63',
        $promoflowRoot . '/Dot63_v1',
        $parent . '/Dot63_v1',
        $parent . '/dot63',
    ];
    foreach ($candidates as $root) {
        if (!is_file($root . '/model/supplier_promotions.php')) continue;
        return $root;
    }
    throw new RuntimeException('Dot63 promotion service is not configured. Set DOT63_APP_ROOT on the server.', 503);
}

function promotionDatabase(): PDO
{
        $root = promotionAppRoot();
        require_once $root . '/controller/config/database_config.php';
        require_once $root . '/model/supplier_promotions.php';
        $config = DatabaseConfig::load($root . '/controller/config', strpos($root, '/Applications/XAMPP/') === 0);
        return new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['name']),
            $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
