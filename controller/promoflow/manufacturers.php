<?php
declare(strict_types=1);
require_once __DIR__.'/admin_access.php';
require_once __DIR__.'/../dot63/promotion_database.php';
require_once __DIR__.'/../../model/promoflow/manufacturers.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') throw new RuntimeException('Use POST.',405);
    if (!PromoflowAdminAccess::current()) throw new RuntimeException('Administrator access required.',403);
    $input = json_decode((string)file_get_contents('php://input'),true);
    if (!is_array($input)) throw new InvalidArgumentException('Invalid request.',400);
    PromoflowAdminAccess::csrf($input);
    session_write_close();
    $model = new Manufacturers(promotionDatabase());
    $action = $input['action'] ?? '';
    switch ($action) {
        case 'directory': $result = ['items'=>$model->directory()]; break;
        case 'editor': $result = $model->editor(isset($input['id']) ? Manufacturers::id($input['id']) : null); break;
        case 'products': $result = ['products'=>$model->products(Manufacturers::id($input['supplier_id'] ?? null))]; break;
        case 'save': $result = ['id'=>$model->save($input)]; break;
        case 'delete':
            $model->delete(Manufacturers::id($input['id'] ?? null),Manufacturers::id($input['revision'] ?? null));
            $result = [];
            break;
        default: throw new InvalidArgumentException('Unsupported manufacturer request.',400);
    }
    echo json_encode(['success'=>true]+$result,JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    $code = in_array($e->getCode(),[400,401,403,404,405,409,419,422,503],true) && !($e instanceof PDOException) ? $e->getCode() : 500;
    if ($code===500) error_log('Manufacturer administration: '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine());
    http_response_code($code);
    echo json_encode(['success'=>false,'error'=>$code===500?'Unable to load manufacturers. Check the shared catalog connection.':$e->getMessage()]);
}
