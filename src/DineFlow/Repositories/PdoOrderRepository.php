<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderItem;
use DineFlow\Domain\OrderStatus;
use PDO;

/**
 * Reads the kitchen orders from the database and changes their status (US-03).
 * Tables used: orders, order_items, menu_items, restaurant_tables (see database/schema.sql).
 * Every query is a prepared statement.
 */
final class PdoOrderRepository implements OrderRepositoryInterface
{
    public function __construct(
        private readonly PDO $db
    ) {
    }

    /**
     * Returns the active orders (pending, preparing, ready), oldest first.
     * The kitchen does not need finished orders, so served and cancelled ones are not read.
     */
    public function findAll(): array
    {
        // One placeholder for each active status, so the list comes from OrderStatus::isActive()
        $statuses = array_values(array_filter(
            OrderStatus::cases(),
            static fn (OrderStatus $status): bool => $status->isActive()
        ));
        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));

        // One row for each item of each order; the rows are grouped into orders below
        $statement = $this->db->prepare(
            'SELECT o.id, o.status, o.created_at, t.table_number, m.name, oi.quantity
             FROM orders o
             JOIN restaurant_tables t ON t.id = o.table_id
             JOIN order_items oi ON oi.order_id = o.id
             JOIN menu_items m ON m.id = oi.menu_item_id
             WHERE o.status IN (' . $placeholders . ')
             ORDER BY o.created_at ASC, o.id ASC, oi.id ASC'
        );
        $statement->execute(array_map(
            static fn (OrderStatus $status): string => $status->value,
            $statuses
        ));

        $grouped = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['id'];

            if (!isset($grouped[$id])) {
                $grouped[$id] = [
                    'status' => OrderStatus::from($row['status']),
                    'table' => (int) $row['table_number'],
                    'createdAt' => (string) $row['created_at'],
                    'items' => [],
                ];
            }

            $grouped[$id]['items'][] = new OrderItem($row['name'], (int) $row['quantity']);
        }

        $orders = [];
        foreach ($grouped as $id => $data) {
            $orders[] = new Order($id, $data['items'], $data['status'], $data['table'], $data['createdAt']);
        }

        return $orders;
    }

    /**
     * The "AND status = ?" part makes the change safe: if another screen already moved the order,
     * no row matches and false is returned, so a stale screen cannot skip a step.
     */
    public function updateStatus(int $orderId, OrderStatus $from, OrderStatus $to): bool
    {
        $statement = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
        $statement->execute([$to->value, $orderId, $from->value]);

        return $statement->rowCount() === 1;
    }
}
