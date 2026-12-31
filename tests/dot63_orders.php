<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
// Also run on PHP 8 with -d disable_functions=str_contains to cover the PHP 7.4 host.
require_once __DIR__ . '/../controller/dot63/promotion_database.php';
require_once promotionAppRoot() . '/model/supplier_orders.php';
require_once promotionAppRoot() . '/model/delivery_options.php';
require_once __DIR__ . '/../model/promoflow/dot63_orders.php';

function checkOrders(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

// Connection-local fixtures shadow the real tables and disappear on disconnect.
$db = new PDO('mysql:host=127.0.0.1;dbname=dot63;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach (['orders','jobs','job_details','variations','products','suppliers','type_variations','prices','addresses'] as $table) {
    $db->exec("CREATE TEMPORARY TABLE $table AS SELECT * FROM dot63.$table AS original WHERE 1=0");
}
$empty = Dot63Orders::byStage($db, 'pending_proof', 1);
checkOrders($empty['counts'] === array_fill_keys(array_keys(Dot63Orders::STAGES), 0) && !$empty['orders'], 'Empty dashboard');

$db->exec("INSERT INTO orders (order_id,status,created_at) VALUES (1,'paid','2026-01-01'), (2,'paid','2026-01-02'),
        (3,'paid','2026-01-03'), (4,'paid','2026-01-04'), (5,'payment_pending','2026-01-05');
    INSERT INTO jobs (job_id,order_id,status,quantity) VALUES (10,1,'ordered',30), (11,1,'pending_proof',10), (12,1,'in_production',20),
        (20,2,'shipped',5), (21,2,'delivered',5), (30,3,'delivered',1), (31,3,'delivered',2),
        (40,4,'returned',2), (50,5,'pending_proof',10);
    INSERT INTO suppliers (supplier_id,company_name,contact_name,email) VALUES (1,'Print Shop','Alex','alex@example.test');
    INSERT INTO products (product_id,supplier_id,name,SKU) VALUES (1,1,'Lanyard','LY-1');
    INSERT INTO variations (variation_id,product_id,name,SKU) VALUES (1,1,'Blue','B-1'), (2,1,'XL','S-1');
    INSERT INTO job_details (job_id,variation_id,name,quantity,price) VALUES (10,1,'Original blue',30,1.2), (10,2,NULL,30,0);
    UPDATE orders SET currency='GBP', shipping_total='2.50', shipping_address_json=JSON_OBJECT('town_city','Bath','customer_id',99) WHERE order_id=1;
    UPDATE jobs SET notes='Proof required',pdf_artwork_link='controller/uploads/job-artworks/11/other.pdf' WHERE job_id=10");

foreach (['pending_proof'=>1, 'in_production'=>1, 'shipped'=>2, 'delivered'=>3, 'returns'=>4] as $stage => $id) {
    $result = Dot63Orders::byStage($db, $stage, 1);
    checkOrders($result['counts'] === array_fill_keys(array_keys(Dot63Orders::STAGES), 1), 'Wrong order counts');
    checkOrders(array_column($result['orders'], 'id') === [$id], 'Wrong orders for ' . $stage);
}
$jobs = Dot63Orders::byStage($db, 'pending_proof', 1)['orders'][0]['jobs'];
checkOrders(count($jobs) === 3 && $jobs[0]['product'] === 'Lanyard' && $jobs[0]['supplier'] === 'Print Shop', 'Missing or duplicate jobs');
$proof = Dot63Orders::proofDetails($db, 1);
checkOrders($proof['shipping'] === ['town_city'=>'Bath'] && $proof['addresses'] === [$proof['shipping']]
    && (float)$proof['shipping_total'] === 2.50, 'Delivery snapshot');
checkOrders($proof['jobs'][0]['delivery_time_days'] === null && !$proof['promotion_code'], 'Historical selections invented');
checkOrders(array_column($proof['jobs'], 'job_id') === [10,11,12], 'Mixed order is missing jobs');
checkOrders(array_column($proof['jobs'][0]['options'], 'name') === ['Original blue','XL'], 'Option snapshot or fallback');
checkOrders($proof['jobs'][0]['notes'] === 'Proof required' && $proof['jobs'][1]['options'] === [], 'Notes or empty job');
checkOrders(strpos(json_encode($proof),'other.pdf') === false && !Dot63Orders::artworkPath($db, promotionAppRoot(), 1, 10), 'Cross-job file exposed');
foreach ([2, 5, 999] as $id) {
    try {
        Dot63Orders::proofDetails($db, $id);
        throw new RuntimeException('Non-pending, unpaid or missing order accepted');
    } catch (RuntimeException $e) {
        checkOrders($e->getCode() === 404, 'Wrong proof scope');
    }
}
for ($i = 6; $i <= 20; ++$i) {
    $db->exec("INSERT INTO orders (order_id,status,created_at) VALUES ($i, 'paid', '2026-01-06');
               INSERT INTO jobs (job_id,order_id,status,quantity) VALUES (100 + $i, $i, 'ordered', 1)");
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

// Simulate historical jobs without the optional id_order field and a new
// order containing three jobs, three destinations and multiple variations.
$columns = $db->query('SHOW COLUMNS FROM jobs')->fetchAll(PDO::FETCH_COLUMN);
if (in_array('id_order', $columns, true)) $db->exec('ALTER TABLE jobs DROP COLUMN id_order');
if (!in_array('delivery_time_days', $columns, true)) {
    $db->exec(file_get_contents(promotionAppRoot() . '/controller/config/migrations/20261231_add_job_delivery_time.sql'));
}
$db->exec("UPDATE orders SET currency='GBP', subtotal=80, shipping_total=5, discount_total=8, total_amount=77,
    promotion_code='TEST10', stripe_payment_intent_id='private-reference',
    shipping_address_json=JSON_ARRAY(JSON_OBJECT('town_city','Bath','customer_id',99),
        JSON_OBJECT('town_city','York','email','parcel@example.test'), JSON_OBJECT('town_city','Leeds'))
    WHERE order_id=16;
    UPDATE jobs SET notes='Review artwork. Customer session: private@example.test.', delivery_time_days=0,
        pdf_artwork_link='controller/uploads/job-artworks/116/sample.pdf' WHERE job_id=116;
    INSERT INTO jobs (job_id,order_id,status,quantity,delivery_time_days)
        VALUES (201,16,'in_production',2,3), (202,16,'pending_proof',5,NULL);
    INSERT INTO job_details (job_id,variation_id,name,quantity,price,image) VALUES
        (116,1,'Navy',1,60,'uploads/navy.jpg'),(116,2,'XL',1,0,'uploads/../private.jpg'),
        (201,1,'Sky',2,10,NULL), (202,999,'Discontinued option',1,0,NULL);
    UPDATE variations SET delivery_time_days=7 WHERE variation_id=1");
$detail = Dot63Orders::proofDetails($db, 16);
checkOrders(array_column($detail['jobs'], 'job_id') === [116,201,202], 'Order 16 job list');
checkOrders(array_column($detail['addresses'], 'town_city') === ['Bath','York','Leeds'], 'Multiple destinations');
checkOrders($detail['promotion_code'] === 'TEST10' && (float)$detail['discount_total'] === 8.0
    && (float)$detail['total_amount'] === 77.0, 'Order promotion');
checkOrders(array_column($detail['jobs'], 'delivery_time_days') === [0,3,null], 'Chosen delivery days replaced by current catalogue');
checkOrders($detail['jobs'][0]['has_artwork'] && $detail['jobs'][0]['notes'] === 'Review artwork.', 'Artwork flag or notes');
checkOrders(!preg_match('/private|customer_id|sample\.pdf/', json_encode($detail)), 'Internal data leaked');
checkOrders(array_column($detail['jobs'][0]['options'], 'image') === ['controller/uploads/navy.jpg',null], 'Option image scope');
checkOrders($detail['jobs'][2]['options'][0]['name'] === 'Discontinued option', 'Lost historical order line');
checkOrders(count($detail['jobs'][0]['delivery']['variations']) === 2, 'Delivery catalogue missing');
$db->exec("INSERT INTO addresses (address_id,customer_id,town_city) VALUES (1,10,'Exeter'),(2,10,'London'),(3,20,'Glasgow');
    UPDATE orders SET shipping_address_json=NULL, customer_id=10, address_id=1 WHERE order_id=16");
checkOrders(array_column(Dot63Orders::proofDetails($db, 16)['addresses'], 'town_city') === ['Exeter'], 'Other addresses exposed');
$db->exec('UPDATE orders SET address_id=3 WHERE order_id=16');
checkOrders(!Dot63Orders::proofDetails($db, 16)['addresses'], 'Address belongs to another customer');
// A missing catalogue column previously caused the entire action to return 503.
$db->exec('ALTER TABLE type_variations DROP COLUMN type_name; ALTER TABLE prices DROP COLUMN min_quantity');
$legacy = Dot63Orders::proofDetails($db, 16);
checkOrders(count($legacy['jobs']) === 3 && $legacy['jobs'][0]['options'][0]['name'] === 'Navy', 'Missing catalogue blocked order details');
echo "PASS DOC 63 order stages, payment, pagination, proof items, addresses, promotion and delivery time\n";
