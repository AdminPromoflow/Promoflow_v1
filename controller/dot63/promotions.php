<?php
require_once __DIR__ . '/../promoflow/admin_access.php';
require_once __DIR__ . '/promotion_database.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') throw new RuntimeException('Use POST for this request.', 405);
    $admin = PromoflowAdminAccess::requireAdmin();
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) throw new InvalidArgumentException('A JSON request is required.', 400);
    $pdo = promotionDatabase();
    $model = new SupplierPromotions($pdo);
    $action = $input['action'] ?? '';
    if ($action === 'suppliers') {
        echo json_encode(['success' => true, 'suppliers' => $pdo->query('SELECT supplier_id, company_name, contact_name, email FROM suppliers ORDER BY company_name, contact_name, supplier_id')->fetchAll()]);
        exit;
    }
    $id = SupplierPromotions::id($input['supplier_id'] ?? null);
    if ($action === 'set_access') {
        PromoflowAdminAccess::csrf($input);
        if (!is_bool($input['approved'] ?? null)) throw new InvalidArgumentException('Choose an approval status.', 422);
        $model->setAccess($id, SupplierPromotions::id($input['customer_id'] ?? null), $input['approved'], $admin['email']);
    } elseif ($action === 'save_promotion') {
        PromoflowAdminAccess::csrf($input);
        $model->save($id, $input);
    } elseif ($action !== 'list') {
        throw new InvalidArgumentException('Unsupported action.', 400);
    }
    echo json_encode(['success' => true, 'customers' => $model->accessList($id), 'promotions' => $model->dashboard($id)]);
} catch (Throwable $e) {
    $code = in_array($e->getCode(), [400, 401, 403, 404, 405, 409, 419, 422, 503], true) ? $e->getCode() : 500;
    http_response_code($code);
    if ($code === 500) error_log('Promotion administration: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $code === 500 ? 'The promotion workspace could not be loaded. Please try again.' : $e->getMessage()]);
}
