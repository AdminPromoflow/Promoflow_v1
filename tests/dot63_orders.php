<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../controller/dot63/promotion_database.php';
require_once promotionAppRoot() . '/model/supplier_orders.php';
require_once __DIR__ . '/../model/promoflow/dot63_orders.php';

function checkOrders(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

// Connection-local fixtures shadow the real tables and disappear on disconnect.
$db = new PDO('mysql:host=127.0.0.1;dbname=dot63;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TEMPORARY TABLE orders (order_id INTEGER PRIMARY KEY, status TEXT, created_at TEXT);
    CREATE TEMPORARY TABLE jobs (job_id INTEGER PRIMARY KEY, order_id INTEGER, status TEXT, quantity INTEGER);
    CREATE TEMPORARY TABLE job_details (job_id INTEGER, variation_id INTEGER);
    CREATE TEMPORARY TABLE variations (variation_id INTEGER PRIMARY KEY, product_id INTEGER);
    CREATE TEMPORARY TABLE products (product_id INTEGER PRIMARY KEY, supplier_id INTEGER, name TEXT);
    CREATE TEMPORARY TABLE suppliers (supplier_id INTEGER PRIMARY KEY, company_name TEXT, contact_name TEXT)");
$empty = Dot63Orders::byStage($db, 'pending_proof', 1);
checkOrders($empty['counts'] === array_fill_keys(array_keys(Dot63Orders::STAGES), 0) && !$empty['orders'], 'Empty dashboard');

$db->exec("INSERT INTO orders VALUES (1,'paid','2026-01-01'), (2,'paid','2026-01-02'),
        (3,'paid','2026-01-03'), (4,'paid','2026-01-04'), (5,'payment_pending','2026-01-05');
    INSERT INTO jobs VALUES (10,1,'ordered',30), (11,1,'pending_proof',10), (12,1,'in_production',20),
        (20,2,'shipped',5), (21,2,'delivered',5), (30,3,'delivered',1), (31,3,'delivered',2),
        (40,4,'returned',2), (50,5,'pending_proof',10);
    INSERT INTO suppliers VALUES (1,'Print Shop','Alex');
    INSERT INTO products VALUES (1,1,'Lanyard');
    INSERT INTO variations VALUES (1,1), (2,1);
    INSERT INTO job_details VALUES (10,1), (10,2)");

foreach (['pending_proof'=>1, 'in_production'=>1, 'shipped'=>2, 'delivered'=>3, 'returns'=>4] as $stage => $id) {
    $result = Dot63Orders::byStage($db, $stage, 1);
    checkOrders($result['counts'] === array_fill_keys(array_keys(Dot63Orders::STAGES), 1), 'Wrong order counts');
    checkOrders(array_column($result['orders'], 'id') === [$id], 'Wrong orders for ' . $stage);
}
$jobs = Dot63Orders::byStage($db, 'pending_proof', 1)['orders'][0]['jobs'];
checkOrders(count($jobs) === 3 && $jobs[0]['product'] === 'Lanyard' && $jobs[0]['supplier'] === 'Print Shop', 'Missing or duplicate jobs');
for ($i = 6; $i <= 20; ++$i) {
    $db->exec("INSERT INTO orders VALUES ($i, 'paid', '2026-01-06');
               INSERT INTO jobs VALUES (100 + $i, $i, 'ordered', 1)");
}
$last = Dot63Orders::byStage($db, 'pending_proof', 99);
checkOrders($last['page'] === 2 && $last['pages'] === 2 && array_column($last['orders'], 'id') === [1], 'Incorrect pagination');
foreach ([['all', 1], ['shipped', 0]] as [$stage, $page]) {
    try {
        Dot63Orders::byStage($db, $stage, $page);
        throw new RuntimeException('Invalid filter accepted');
    } catch (InvalidArgumentException $e) {
        checkOrders($e->getCode() === 422, 'Wrong error for invalid filters');
    }
}
echo "PASS DOC 63 order stages, totals, mixed orders, payment, pagination and validation\n";
