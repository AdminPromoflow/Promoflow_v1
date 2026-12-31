<?php
declare(strict_types=1);

final class Dot63Orders
{
    public const STAGES = [
        'pending_proof' => 'Pending Proof',
        'in_production' => 'In Production',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'returns' => 'Returns',
    ];
    private const PAGE_SIZE = 15;
    private const PROOF_SCOPE = "o.order_id = ? AND o.status = 'paid' AND EXISTS (
        SELECT 1 FROM jobs pending WHERE pending.order_id = o.order_id
        AND pending.status IN ('ordered', 'pending_proof'))";

    // Checkout sets paid jobs to "ordered" before a supplier reviews the proof.
    // As in the supplier dashboard, a mixed order can have several active
    // stages, but is delivered only when every job has been delivered.
    private const SUMMARY = "
        SELECT o.order_id, o.created_at,
            MAX(j.status IN ('ordered', 'pending_proof')) AS pending_proof,
            MAX(j.status = 'in_production') AS in_production,
            MAX(j.status = 'shipped') AS shipped,
            MIN(CASE WHEN j.status = 'delivered' THEN 1 ELSE 0 END) AS delivered,
            MAX(j.status IN ('returned', 'returns', 'return')) AS returns
        FROM orders o JOIN jobs j ON j.order_id = o.order_id
        WHERE o.status = 'paid'
        GROUP BY o.order_id, o.created_at";

    public static function byStage(PDO $db, string $stage, int $page): array
    {
        if (!isset(self::STAGES[$stage]) || $page < 1) {
            throw new InvalidArgumentException('Invalid order filter.', 422);
        }

        $summary = self::SUMMARY;
        $counts = $db->query("SELECT SUM(pending_proof) AS pending_proof,
                SUM(in_production) AS in_production, SUM(shipped) AS shipped,
                SUM(delivered) AS delivered, SUM(returns) AS returns
            FROM ($summary) AS stages")->fetch(PDO::FETCH_ASSOC);
        $counts = array_map('intval', $counts);
        $pages = max(1, (int)ceil($counts[$stage] / self::PAGE_SIZE));
        $page = min($page, $pages);
        $orders = [];
        if ($counts[$stage]) {
            // Paginate orders before joining their jobs so a large order isn't split.
            $offset = ($page - 1) * self::PAGE_SIZE;
            $limit = self::PAGE_SIZE;
            $product = SupplierOrders::JOB_PRODUCT;
            $rows = $db->query("SELECT selected.order_id, selected.created_at, j.job_id, j.status, j.quantity,
                    p.name AS product, COALESCE(NULLIF(TRIM(s.company_name), ''), s.contact_name) AS supplier
                FROM (
                    SELECT order_id, created_at FROM ($summary) AS stages
                    WHERE $stage = 1 ORDER BY created_at DESC, order_id DESC LIMIT $limit OFFSET $offset
                ) AS selected
                JOIN jobs j ON j.order_id = selected.order_id
                LEFT JOIN products p ON $product
                LEFT JOIN suppliers s ON s.supplier_id = p.supplier_id
                ORDER BY selected.created_at DESC, selected.order_id DESC, j.job_id");
            while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                $id = (int)$row['order_id'];
                $orders[$id] ??= ['id' => $id, 'created_at' => $row['created_at'], 'jobs' => []];
                unset($row['order_id'], $row['created_at']);
                $orders[$id]['jobs'][] = $row;
            }
        }
        return ['counts' => $counts, 'orders' => array_values($orders), 'page' => $page, 'pages' => $pages];
    }

    public static function proofDetails(PDO $db, int $orderId): array
    {
        $scope = self::PROOF_SCOPE;
        $product = SupplierOrders::JOB_PRODUCT;
        $query = $db->prepare("SELECT o.currency, o.shipping_total, o.shipping_address_json,
                j.job_id, j.id_order, j.created_at, j.status, j.notes, j.quantity, j.price_per_unit, j.subtotal,
                j.pdf_artwork_link IS NOT NULL AND TRIM(j.pdf_artwork_link) <> '' AS has_artwork,
                p.product_id, p.name AS product, p.SKU AS sku,
                COALESCE(NULLIF(TRIM(s.company_name), ''), s.contact_name) AS supplier,
                d.variation_id, COALESCE(NULLIF(TRIM(d.name), ''), v.name) AS option_name,
                tv.type_name, v.SKU AS option_sku, d.quantity AS option_quantity, d.price AS option_price,
                d.image AS saved_image, v.image AS variation_image
            FROM orders o JOIN jobs j ON j.order_id = o.order_id
            LEFT JOIN products p ON $product
            LEFT JOIN suppliers s ON s.supplier_id = p.supplier_id
            LEFT JOIN job_details d ON d.job_id = j.job_id
            LEFT JOIN variations v ON v.variation_id = d.variation_id
            LEFT JOIN type_variations tv ON tv.type_id = v.type_id
            WHERE $scope ORDER BY j.job_id, d.variation_id");
        $query->execute([$orderId]);
        $jobs = [];
        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            if (!$jobs) {
                $address = json_decode((string)$row['shipping_address_json'], true);
                $order = [
                    'id' => $orderId, 'currency' => $row['currency'], 'shipping_total' => $row['shipping_total'],
                    'shipping' => is_array($address) ? array_intersect_key($address, array_flip([
                        'first_name', 'last_name', 'company_name', 'street_address_1', 'street_address_2',
                        'town_city', 'postcode', 'country', 'phone', 'email',
                    ])) : [],
                ];
            }
            $id = (int)$row['job_id'];
            if (!isset($jobs[$id])) {
                $jobs[$id] = array_intersect_key($row, array_flip([
                    'job_id', 'id_order', 'created_at', 'status', 'notes', 'quantity', 'price_per_unit',
                    'subtotal', 'product_id', 'product', 'sku', 'supplier',
                ]));
                $jobs[$id]['job_id'] = $id;
                $jobs[$id]['has_artwork'] = (bool)$row['has_artwork'];
                $jobs[$id]['options'] = [];
            }
            if ($row['variation_id'] === null) continue;
            // A saved job image can be truncated by the legacy 50-character column.
            $image = null;
            foreach ([$row['saved_image'], $row['variation_image']] as $candidate) {
                $path = ltrim(trim((string)$candidate), '/');
                if (preg_match('~^(?:controller/)?((?:views/)?uploads/[a-zA-Z0-9_ ./-]+\.(?:png|jpe?g|webp|gif))$~iD', $path, $match)
                    && !str_contains($path, '..')) {
                    $image = 'controller/' . $match[1];
                    break;
                }
            }
            $jobs[$id]['options'][] = [
                'id' => (int)$row['variation_id'], 'name' => $row['option_name'], 'type' => $row['type_name'],
                'sku' => $row['option_sku'], 'quantity' => $row['option_quantity'], 'price' => $row['option_price'],
                'image' => $image,
            ];
        }
        if (!$jobs) throw new RuntimeException('This order is no longer pending proof. Refresh the list.', 404);

        // Checkout stores the address and charge, not a selected delivery time.
        // Limit today's catalog to this order's options and matching quantity tiers.
        $catalogs = [];
        foreach ($jobs as $job) {
            $productId = (int)$job['product_id'];
            $job['delivery'] = null;
            if ($productId) {
                if (!array_key_exists($productId, $catalogs)) {
                    try {
                        $catalogs[$productId] = DeliveryOptions::catalog($db, $productId);
                    } catch (InvalidArgumentException $error) {
                        $catalogs[$productId] = null;
                    }
                }
                $catalog = $catalogs[$productId];
                if ($catalog) {
                    $ids = array_column($job['options'], 'id');
                    $job['delivery'] = [
                        'variations' => array_values(array_filter($catalog['variations'], static fn($v) => in_array($v['id'], $ids, true))),
                        'prices' => array_values(array_filter($catalog['prices'], static fn($p) =>
                            in_array($p['variationId'], $ids, true) && $job['quantity'] >= $p['min']
                            && (!$p['max'] || $job['quantity'] <= $p['max']))),
                    ];
                }
            }
            $order['jobs'][] = $job;
        }
        return $order;
    }

    public static function artworkPath(PDO $db, string $root, int $orderId, int $jobId): ?string
    {
        $scope = self::PROOF_SCOPE;
        $query = $db->prepare("SELECT j.pdf_artwork_link FROM orders o JOIN jobs j ON j.order_id = o.order_id
            WHERE $scope AND j.job_id = ?");
        $query->execute([$orderId, $jobId]);
        $relative = trim((string)$query->fetchColumn());
        if (!preg_match("~^controller/uploads/job-artworks/$jobId/[a-zA-Z0-9 _.\-]+\\.pdf$~D", $relative)) return null;
        $directory = realpath($root . '/controller/uploads/job-artworks');
        $path = realpath($root . '/' . $relative);
        if (!$directory || !$path || $path !== $directory . '/' . $jobId . '/' . basename($relative)
            || !is_file($path) || !is_readable($path) || filesize($path) > 8 * 1024 * 1024
            || (new finfo(FILEINFO_MIME_TYPE))->file($path) !== 'application/pdf') return null;
        return $path;
    }
}
