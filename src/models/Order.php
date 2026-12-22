<?php
/*
 * Order.php
 * Saves and reads the orders of the customers.
 * Used by US-02 (Place Order). US-04 and US-06 read the orders through it too.
 */
class Order
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Save a new order with its items and return the order id.
    // $lines come from Cart::buildLines().
    public function create(int $tableId, array $lines, float $total, string $notes = ''): int
    {
        // Transaction: the order and all its items are saved together, or nothing is saved
        $this->db->beginTransaction();

        try {
            // INTEGRATION: the kitchen screen (US-03) picks up new orders with status 'pending'
            $stmt = $this->db->prepare(
                "INSERT INTO orders (table_id, status, total_amount, notes)
                 VALUES (?, 'pending', ?, ?)"
            );
            $stmt->execute([$tableId, $total, $notes]);
            $orderId = (int) $this->db->lastInsertId();

            // unit_price is copied, so a later price change does not change old orders
            $stmt = $this->db->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($lines as $line) {
                $stmt->execute([$orderId, $line['menu_item_id'], $line['quantity'], $line['unit_price']]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $orderId;
    }

    // The order, only if it belongs to this table (so nobody can read another table's order)
    public function findForTable(int $orderId, int $tableId): ?array
    {
        // minutes_elapsed is calculated by MySQL, so PHP and MySQL clocks cannot disagree (US-06)
        $stmt = $this->db->prepare(
            'SELECT o.id, o.table_id, o.status, o.total_amount, o.notes, o.created_at, o.updated_at,
                    t.table_number,
                    TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) AS minutes_elapsed
             FROM orders o
             JOIN restaurant_tables t ON t.id = o.table_id
             WHERE o.id = ? AND o.table_id = ?'
        );
        $stmt->execute([$orderId, $tableId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        // fetch() returns false when there is no row
        return $order ?: null;
    }

    // The items of an order. No is_available filter: an old order keeps all its items.
    public function getItems(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT i.quantity, i.unit_price, m.name, m.prep_time_minutes
             FROM order_items i
             JOIN menu_items m ON m.id = i.menu_item_id
             WHERE i.order_id = ?
             ORDER BY i.id'
        );
        $stmt->execute([$orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // US-06: the kitchen workload before this order. One number per order that is still
    // waiting or being cooked: the preparation time of its slowest item.
    public function getPrepTimesOfOrdersAhead(int $orderId): array
    {
        // Ids are given in the order the orders arrive, so a smaller id was placed earlier
        // INTEGRATION: the kitchen screen (US-03) removes an order from the queue
        // by changing its status to 'ready'
        $stmt = $this->db->prepare(
            "SELECT MAX(m.prep_time_minutes)
             FROM orders o
             JOIN order_items i ON i.order_id = o.id
             JOIN menu_items m ON m.id = i.menu_item_id
             WHERE o.status IN ('pending', 'preparing') AND o.id < ?
             GROUP BY o.id"
        );
        $stmt->execute([$orderId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
