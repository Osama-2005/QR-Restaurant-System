<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\OrderStatus;
use DineFlow\Domain\SaleItem;
use DineFlow\Domain\SalesOrder;
use PDO;

/**
 * Reads the served orders for the sales report (US-07).
 * Tables used: orders, order_items, menu_items. Every query is a prepared statement.
 */
final class PdoSalesRepository implements SalesRepositoryInterface
{
    public function __construct(
        private readonly PDO $db
    ) {
    }

    /**
     * Only served orders count as sales (pending, preparing, ready and cancelled orders do not).
     * The order date is DATE(created_at): Jordan time, because bootstrap.php sets the MySQL
     * session time zone.
     */
    public function findAll(): array
    {
        $statement = $this->db->prepare(
            'SELECT o.id, DATE(o.created_at) AS order_date, m.name, oi.unit_price, oi.quantity
             FROM orders o
             JOIN order_items oi ON oi.order_id = o.id
             JOIN menu_items m ON m.id = oi.menu_item_id
             WHERE o.status = ?
             ORDER BY o.id ASC, oi.id ASC'
        );
        $statement->execute([OrderStatus::SERVED->value]);

        // One row for each item; group them into orders
        $grouped = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['id'];

            if (!isset($grouped[$id])) {
                $grouped[$id] = ['date' => (string) $row['order_date'], 'items' => []];
            }

            // DECIMAL(8,2) price -> whole cents
            $cents = (int) round((float) $row['unit_price'] * 100);
            $grouped[$id]['items'][] = new SaleItem($row['name'], $cents, (int) $row['quantity']);
        }

        $orders = [];
        foreach ($grouped as $id => $data) {
            $orders[] = new SalesOrder($id, $data['date'], $data['items']);
        }

        return $orders;
    }
}
