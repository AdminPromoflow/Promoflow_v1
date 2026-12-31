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

    private static function destinations(PDO $db, array $order): array
    {
        $snapshot = json_decode((string)($order['shipping_address_json'] ?? ''), true);
        $rows = $snapshot['addresses'] ?? $snapshot['delivery_addresses'] ?? $snapshot['shipping_addresses'] ?? $snapshot;
        if (is_array($rows) && !isset($rows[0])) $rows = [$rows];
        // Older orders sometimes only have the selected address ID. Never return
        // the rest of the customer's address book as destinations for this order.
        if (!$snapshot && !empty($order['address_id']) && !empty($order['customer_id'])) {
            $query = $db->prepare('SELECT * FROM addresses WHERE address_id = ? AND customer_id = ?');
            $query->execute([$order['address_id'], $order['customer_id']]);
            $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        }
        $fields = array_flip([
            'first_name', 'last_name', 'company_name', 'street_address_1', 'street_address_2',
            'town_city', 'postcode', 'country', 'phone', 'email',
        ]);
        $addresses = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row)) continue;
            $address = array_filter(array_intersect_key($row, $fields), 'is_scalar');
            if ($address) $addresses[] = $address;
        }
        return $addresses;
    }

    private static function optionImage(?string ...$candidates): ?string
    {
        // The legacy snapshot is limited to 50 characters and can be truncated.
        foreach ($candidates as $candidate) {
            $path = ltrim(trim((string)$candidate), '/');
            if (preg_match('~^(?:controller/)?((?:views/)?uploads/[a-zA-Z0-9_ ./-]+\.(?:png|jpe?g|webp|gif))$~iD', $path, $match)
                && strpos($path, '..') === false) return 'controller/' . $match[1];
        }
        return null;
    }

    public static function proofDetails(PDO $db, int $orderId): array
    {
        $scope = self::PROOF_SCOPE;
        $query = $db->prepare("SELECT o.* FROM orders o WHERE $scope");
        $query->execute([$orderId]);
        $saved = $query->fetch(PDO::FETCH_ASSOC);
        if (!$saved) throw new RuntimeException('This order is no longer pending proof. Refresh the list.', 404);

        // Whitelist the checkout snapshot. Payment credentials and internal IDs
        // must never be included in the browser response.
        $order = array_intersect_key($saved, array_flip([
            'currency', 'subtotal', 'shipping_total', 'promotion_code', 'discount_total', 'total_amount',
        ]));
        $order['id'] = $orderId;
        $order['addresses'] = self::destinations($db, $saved);
        $order['shipping'] = $order['addresses'][0] ?? [];

        // Read all jobs including those already in production. Legacy references
        // and newer delivery fields can be absent on older Dot63 installations.
        $product = SupplierOrders::JOB_PRODUCT;
        $query = $db->prepare("SELECT j.*, p.product_id, p.name AS product, p.SKU AS sku,
                COALESCE(NULLIF(TRIM(s.company_name), ''), s.contact_name) AS supplier
            FROM jobs j
            LEFT JOIN products p ON $product
            LEFT JOIN suppliers s ON s.supplier_id = p.supplier_id
            WHERE j.order_id = ? ORDER BY j.job_id");
        $query->execute([$orderId]);
        $jobs = [];
        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            $id = (int)$row['job_id'];
            $jobs[$id] = array_intersect_key($row, array_flip([
                'id_order', 'created_at', 'status', 'quantity', 'price_per_unit', 'discount_percentage',
                'subtotal', 'product_id', 'product', 'sku', 'supplier',
            ]));
            $jobs[$id]['job_id'] = $id;
            $jobs[$id]['notes'] = trim(explode('Customer session:', (string)($row['notes'] ?? ''), 2)[0]);
            $jobs[$id]['has_artwork'] = trim((string)($row['pdf_artwork_link'] ?? '')) !== '';
            $days = $row['delivery_time_days'] ?? $saved['delivery_time_days'] ?? null;
            $jobs[$id]['delivery_time_days'] = $days !== null && ctype_digit((string)$days) ? (int)$days : null;
            $jobs[$id]['options'] = [];
        }
        if (!$jobs) throw new RuntimeException('This order is no longer pending proof. Refresh the list.', 404);

        // Keep every saved line, even if its variation has since been removed.
        // Choose the name in PHP to avoid mixing legacy and current SQL collations.
        $lines = 'FROM job_details d JOIN jobs j ON j.job_id = d.job_id';
        $filter = 'WHERE j.order_id = ? ORDER BY d.job_id, d.variation_id';
        try {
            $query = $db->prepare("SELECT d.*, v.name AS variation_name, v.image AS variation_image,
                    v.SKU AS option_sku, tv.type_name
                $lines
                LEFT JOIN variations v ON v.variation_id = d.variation_id
                LEFT JOIN type_variations tv ON tv.type_id = v.type_id
                $filter");
            $query->execute([$orderId]);
        } catch (PDOException $error) {
            // Older catalogues may lack the variation type table or descriptive columns.
            if (!in_array($error->getCode(), ['42S02', '42S22'], true)) throw $error;
            $query = $db->prepare("SELECT d.* $lines $filter");
            $query->execute([$orderId]);
        }
        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            $id = (int)$row['job_id'];
            if (!isset($jobs[$id])) continue;
            $name = trim((string)($row['name'] ?? ''));
            $jobs[$id]['options'][] = [
                'id' => (int)$row['variation_id'], 'name' => $name !== '' ? $name : ($row['variation_name'] ?? null),
                'type' => $row['type_name'] ?? null, 'sku' => $row['option_sku'] ?? null,
                'quantity' => $row['quantity'] ?? null, 'price' => $row['price'] ?? null,
                'image' => self::optionImage($row['image'] ?? null, $row['variation_image'] ?? null),
            ];
        }

        $order['jobs'] = array_values($jobs);
        if (is_callable(['DeliveryOptions', 'forJobs'])) {
            try {
                $order['jobs'] = DeliveryOptions::forJobs($db, $jobs);
            } catch (Throwable $error) {
                error_log('DOC 63 delivery catalogue unavailable: ' . get_class($error) . ' (' . $error->getCode() . ')');
            }
        }
        return $order;
    }

    public static function artworkPath(PDO $db, string $root, int $orderId, int $jobId): ?string
    {
        $scope = self::PROOF_SCOPE;
        $query = $db->prepare("SELECT j.pdf_artwork_link FROM orders o JOIN jobs j ON j.order_id = o.order_id
            WHERE $scope AND j.job_id = ?");
        $query->execute([$orderId, $jobId]);
        $relative = ltrim(trim((string)$query->fetchColumn()), '/');
        if (!preg_match("~^controller/uploads/job-artworks/$jobId/[a-zA-Z0-9 _.\-]+\\.pdf$~D", $relative)) return null;
        $directory = realpath($root . '/controller/uploads/job-artworks');
        $path = realpath($root . '/' . $relative);
        if (!$directory || !$path || $path !== $directory . '/' . $jobId . '/' . basename($relative)
            || !is_file($path) || !is_readable($path) || filesize($path) > 8 * 1024 * 1024
            || (new finfo(FILEINFO_MIME_TYPE))->file($path) !== 'application/pdf') return null;
        return $path;
    }
}
