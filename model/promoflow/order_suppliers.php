<?php
declare(strict_types=1);

final class OrderSuppliers
{
    // Use the same job ownership rule as Dot63. One order may count once
    // under each participating supplier, regardless of the number of jobs.
    public static function withOrders(PDO $db): array
    {
        $product = SupplierOrders::JOB_PRODUCT;
        return $db->query("SELECT s.supplier_id,
                COALESCE(NULLIF(TRIM(s.company_name),''),NULLIF(TRIM(s.contact_name),''),
                    NULLIF(TRIM(s.email),''),CONCAT('Supplier #',s.supplier_id)) AS name,
                COUNT(DISTINCT o.order_id) AS order_count, COUNT(*) AS job_count, MAX(o.created_at) AS last_order
            FROM jobs j JOIN orders o ON o.order_id=j.order_id
            JOIN products p ON $product
            JOIN suppliers s ON s.supplier_id=p.supplier_id
            GROUP BY s.supplier_id, s.company_name, s.contact_name, s.email
            ORDER BY name, s.supplier_id")->fetchAll(PDO::FETCH_ASSOC);
    }
}
