<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../controller/dot63/promotion_database.php';

$temporary = sys_get_temp_dir() . '/promoflow_paths_' . bin2hex(random_bytes(6));
$files = [];
$directories = [];
function promotionPathCheck(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$fixture = static function (string $path) use (&$files, &$directories): void {
    $model = $path . '/model';
    $pending = [];
    for ($dir = $model; !is_dir($dir); $dir = dirname($dir)) $pending[] = $dir;
    foreach (array_reverse($pending) as $dir) { mkdir($dir, 0700); $directories[] = $dir; }
    file_put_contents($model . '/supplier_promotions.php', '<?php');
    $files[] = $model . '/supplier_promotions.php';
};
try {
    $fixture($temporary . '/hosting/public_html/dot63');
    promotionPathCheck(promotionResolveAppRoot($temporary . '/hosting/public_html') === $temporary . '/hosting/public_html/dot63', 'Hostinger nested layout failed.');
    $fixture($temporary . '/local/Dot63_v1');
    promotionPathCheck(promotionResolveAppRoot($temporary . '/local/Promoflow_v1') === $temporary . '/local/Dot63_v1', 'XAMPP sibling layout failed.');
    $fixture($temporary . '/sibling/dot63');
    promotionPathCheck(promotionResolveAppRoot($temporary . '/sibling/promoflow') === $temporary . '/sibling/dot63', 'Lowercase sibling layout failed.');
    $fixture($temporary . '/custom');
    promotionPathCheck(promotionResolveAppRoot($temporary . '/hosting/public_html', $temporary . '/custom') === $temporary . '/custom', 'Explicit configuration lost priority.');
    foreach ([[$temporary . '/missing', ''], [$temporary . '/hosting/public_html', $temporary . '/invalid']] as [$root, $configured]) {
        try { promotionResolveAppRoot($root, $configured); throw new LogicException('Invalid configuration was silently accepted.'); }
        catch (RuntimeException $e) { promotionPathCheck($e->getCode() === 503, 'Wrong configuration error status.'); }
    }
    echo "PASS promotion paths: Hostinger nested, XAMPP sibling, lowercase sibling, explicit configuration and missing paths.\n";
} finally {
    foreach ($files as $file) unlink($file);
    foreach (array_reverse($directories) as $dir) rmdir($dir);
}
