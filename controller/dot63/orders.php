<?php
declare(strict_types=1);

require_once __DIR__ . '/../promoflow/admin_access.php';
require_once __DIR__ . '/promotion_database.php';
require_once __DIR__ . '/../../model/promoflow/dot63_orders.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new RuntimeException('Use POST.', 405);
    if (!PromoflowAdminAccess::current()) throw new RuntimeException('Administrator access required.', 403);
    $input = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($input)) throw new InvalidArgumentException('Invalid request.', 400);
    PromoflowAdminAccess::csrf($input);
    session_write_close();
    $root = promotionAppRoot();
    require_once $root . '/model/supplier_orders.php';
    if (($input['action'] ?? 'list') === 'proof') {
        if (!is_int($input['order_id'] ?? null) || $input['order_id'] < 1) {
            throw new InvalidArgumentException('Invalid order number.', 422);
        }
        // A partial Dot63 rollout must not hide the saved order and its artwork.
        if (is_file($root . '/model/delivery_options.php') && is_file($root . '/model/delivery_price.php')) {
            require_once $root . '/model/delivery_options.php';
        }
        $result = ['order' => Dot63Orders::proofDetails(promotionDatabase(), $input['order_id'])];
    } elseif (($input['action'] ?? 'list') === 'list' && is_string($input['stage'] ?? null) && is_int($input['page'] ?? null)) {
        $result = Dot63Orders::byStage(promotionDatabase(), $input['stage'], $input['page']);
    } else {
        throw new InvalidArgumentException('Invalid order filter.', 422);
    }
    echo json_encode(['success' => true] + $result, JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    $code = $error->getCode();
    if ($error instanceof PDOException || !in_array($code, [400, 403, 404, 405, 419, 422], true)) {
        error_log(sprintf('DOC 63 orders: %s (%s) at %s:%d', get_class($error), $code,
            basename($error->getFile()), $error->getLine()));
        $code = 503;
    }
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $code === 503 ? 'Orders are temporarily unavailable.' : $error->getMessage()]);
}
