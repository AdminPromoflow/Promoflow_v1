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
    if (!is_string($input['stage'] ?? null) || !is_int($input['page'] ?? null)) {
        throw new InvalidArgumentException('Invalid order filter.', 422);
    }
    require_once promotionAppRoot() . '/model/supplier_orders.php';
    $result = Dot63Orders::byStage(promotionDatabase(), $input['stage'], $input['page']);
    echo json_encode(['success' => true] + $result, JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    $code = $error->getCode();
    if ($error instanceof PDOException || !in_array($code, [400, 403, 405, 419, 422], true)) {
        error_log('DOC 63 orders: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
        $code = 503;
    }
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $code === 503 ? 'Orders are temporarily unavailable.' : $error->getMessage()]);
}
