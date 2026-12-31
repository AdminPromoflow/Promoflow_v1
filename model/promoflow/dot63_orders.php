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
}
