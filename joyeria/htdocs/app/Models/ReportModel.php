<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/** Proporciona consultas de resumen y detalle para los reportes administrativos. */
final class ReportModel
{
    /** Conserva la conexión PDO usada por las consultas de reportes. */
    public function __construct(private PDO $pdo)
    {
    }

    /** Devuelve un resumen de ventas agrupado por día en el periodo indicado. */
    public function dailySummary(string $start, string $end): array
    {
        return $this->summary($start, $end);
    }

    /** Devuelve un resumen de ventas agrupado por mes en el periodo indicado. */
    public function monthlySummary(string $start, string $end): array
    {
        return $this->summary($start, $end);
    }

    /** Devuelve el detalle de ventas del periodo agrupado por día. */
    public function dailyDetails(string $start, string $end): array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.id, s.total, pm.name AS payment_method, s.created_at, u.name AS customer_name,
                    GROUP_CONCAT(CONCAT(si.product_name, \' × \', si.quantity) ORDER BY si.id SEPARATOR \', \') AS items
             FROM sales s
             LEFT JOIN customers c ON c.id = s.customer_id
             LEFT JOIN users u ON u.id = c.user_id
             JOIN payment_methods pm ON pm.id = s.payment_method_id
             LEFT JOIN sale_items si ON si.sale_id = s.id
             WHERE s.status = \'completed\' AND s.created_at >= :start AND s.created_at < :end
             GROUP BY s.id, u.name, pm.name ORDER BY s.created_at DESC'
        );
        $statement->execute(['start' => $start, 'end' => $end]);

        return $statement->fetchAll();
    }

    /** Devuelve el total de ventas por día para elaborar un resumen mensual. */
    public function monthlyByDay(string $start, string $end): array
    {
        $statement = $this->pdo->prepare(
            'SELECT DATE(created_at) AS sale_day, COUNT(*) AS sale_count, SUM(total) AS total
             FROM sales WHERE status = \'completed\' AND created_at >= :start AND created_at < :end
             GROUP BY DATE(created_at) ORDER BY sale_day'
        );
        $statement->execute(['start' => $start, 'end' => $end]);

        return $statement->fetchAll();
    }

    /** Devuelve un resumen del inventario activo y su valor estimado. */
    public function inventorySummary(): array
    {
        return $this->pdo->query(
            'SELECT COUNT(*) AS product_count,
                    COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active_product_count,
                    COALESCE(SUM(CASE WHEN is_active = 1 THEN stock ELSE 0 END), 0) AS units_in_stock,
                    COALESCE(SUM(CASE WHEN is_active = 1 THEN stock * price ELSE 0 END), 0) AS inventory_value
             FROM products'
        )->fetch();
    }

    /** Resume cantidades y valor del inventario activo por categoría. */
    public function inventoryByCategory(): array
    {
        return $this->pdo->query(
            'SELECT c.name AS category, COUNT(p.id) AS product_count,
                    COALESCE(SUM(CASE WHEN p.is_active = 1 THEN p.stock ELSE 0 END), 0) AS units_in_stock,
                    COALESCE(SUM(CASE WHEN p.is_active = 1 THEN p.stock * p.price ELSE 0 END), 0) AS inventory_value
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id, c.name ORDER BY c.name'
        )->fetchAll();
    }

    /** Devuelve clientes y sus ventas completadas acumuladas. */
    public function customers(): array
    {
        return $this->pdo->query(
            'SELECT u.name, u.last_name, u.email, c.phone, COUNT(s.id) AS sale_count,
                    COALESCE(SUM(s.total), 0) AS sales_total
             FROM customers c
             JOIN users u ON u.id = c.user_id
             LEFT JOIN sales s ON s.customer_id = c.id AND s.status = \'completed\'
             WHERE u.`role` = \'customer\'
             GROUP BY c.id, u.name, u.last_name, u.email, c.phone
             ORDER BY sales_total DESC, u.name LIMIT 100'
        )->fetchAll();
    }

    /** Agrupa las ventas completadas por categoría dentro del intervalo indicado. */
    public function categorySales(string $start, string $end): array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.name AS category, SUM(si.quantity) AS units_sold,
                    COALESCE(SUM(si.subtotal), 0) AS sales_total
             FROM sales s
             JOIN sale_items si ON si.sale_id = s.id
             JOIN products p ON p.id = si.product_id
             JOIN categories c ON c.id = p.category_id
             WHERE s.status = \'completed\' AND s.created_at >= :start AND s.created_at < :end
             GROUP BY c.id, c.name ORDER BY sales_total DESC'
        );
        $statement->execute(['start' => $start, 'end' => $end]);

        return $statement->fetchAll();
    }

    /** Devuelve los diez productos con más unidades vendidas en el intervalo. */
    public function bestSellingProducts(string $start, string $end): array
    {
        $statement = $this->pdo->prepare(
            'SELECT si.product_name, SUM(si.quantity) AS units_sold,
                    COALESCE(SUM(si.subtotal), 0) AS sales_total
             FROM sales s
             JOIN sale_items si ON si.sale_id = s.id
             WHERE s.status = \'completed\' AND s.created_at >= :start AND s.created_at < :end
             GROUP BY si.product_id, si.product_name
             ORDER BY units_sold DESC, sales_total DESC, si.product_name LIMIT 10'
        );
        $statement->execute(['start' => $start, 'end' => $end]);

        return $statement->fetchAll();
    }

    /** Encuentra las fechas con más y menos ventas completadas en el intervalo. */
    public function dailySalesExtremes(string $start, string $end): array
    {
        $statement = $this->pdo->prepare(
            'SELECT DATE(created_at) AS sale_day, COUNT(*) AS sale_count, SUM(total) AS sales_total
             FROM sales
             WHERE status = \'completed\' AND created_at >= :start AND created_at < :end
             GROUP BY DATE(created_at) ORDER BY sale_day'
        );
        $statement->execute(['start' => $start, 'end' => $end]);
        $days = $statement->fetchAll();
        if ($days === []) {
            return ['highest' => null, 'lowest' => null];
        }

        $highest = $days[0];
        $lowest = $days[0];
        foreach ($days as $day) {
            if ((float) $day['sales_total'] > (float) $highest['sales_total']) {
                $highest = $day;
            }
            if ((float) $day['sales_total'] < (float) $lowest['sales_total']) {
                $lowest = $day;
            }
        }

        return ['highest' => $highest, 'lowest' => $lowest];
    }

    /** Ejecuta la consulta compartida de resumen para un intervalo de fechas. */
    private function summary(string $start, string $end): array
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) AS sale_count, COALESCE(SUM(total), 0) AS total
             FROM sales WHERE status = \'completed\' AND created_at >= :start AND created_at < :end'
        );
        $statement->execute(['start' => $start, 'end' => $end]);

        return $statement->fetch();
    }
}
