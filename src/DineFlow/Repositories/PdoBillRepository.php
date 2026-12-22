<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\Bill;
use DineFlow\Domain\BillItem;
use DineFlow\Domain\OrderStatus;
use PDO;

/**
 * Builds the bill of a table from the database (US-05).
 * Tables used: orders, order_items, menu_items. Every query is a prepared statement.
 */
final class PdoBillRepository implements BillRepositoryInterface
{
    public function __construct(
        private readonly PDO $db
    ) {
    }

    /**
     * Today's orders of the table that are not cancelled, with the same dish and the same
     * price added together into one bill line.
     */
    public function getCurrentBill(int $tableId): ?Bill
    {
        // "Today" is Jordan time: bootstrap.php sets the PHP time zone, and the MySQL session
        // time zone, so DATE(created_at) is also Jordan time.
        $today = date('Y-m-d');

        $statement = $this->db->prepare(
            'SELECT m.id, m.name, oi.unit_price, SUM(oi.quantity) AS quantity
             FROM orders o
             JOIN order_items oi ON oi.order_id = o.id
             JOIN menu_items m ON m.id = oi.menu_item_id
             WHERE o.table_id = ? AND o.status <> ? AND DATE(o.created_at) = ?
             GROUP BY m.id, m.name, oi.unit_price
             ORDER BY m.name ASC, oi.unit_price ASC'
        );
        $statement->execute([$tableId, OrderStatus::CANCELLED->value, $today]);

        $items = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            // Prices are DECIMAL(8,2) in the database; the bill works in whole cents
            $cents = (int) round((float) $row['unit_price'] * 100);

            // Id = dish + price, so the same dish with two different prices stays two lines
            $items[] = new BillItem($row['id'] . '-' . $cents, $row['name'], $cents, (int) $row['quantity']);
        }

        if (empty($items)) {
            return null;
        }

        return new Bill('table-' . $tableId . '-' . $today, $items);
    }
}
