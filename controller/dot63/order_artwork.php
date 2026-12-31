<?php
declare(strict_types=1);

require_once __DIR__ . '/../promoflow/admin_access.php';
require_once __DIR__ . '/promotion_database.php';
require_once __DIR__ . '/../../model/promoflow/dot63_orders.php';

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Content-Security-Policy: frame-ancestors \'self\'');
try {
    if (!PromoflowAdminAccess::current()) { http_response_code(403); exit; }
    session_write_close();
    $options = ['options' => ['min_range' => 1]];
    $order = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT, $options);
    $job = filter_input(INPUT_GET, 'job_id', FILTER_VALIDATE_INT, $options);
    if (!$order || !$job) { http_response_code(400); exit; }
    $path = Dot63Orders::artworkPath(promotionDatabase(), promotionAppRoot(), $order, $job);
    if (!$path) { http_response_code(404); exit; }
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="order-' . $order . '-job-' . $job . '.pdf"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
} catch (Throwable $error) {
    error_log('DOC 63 artwork: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
    http_response_code(503);
}
