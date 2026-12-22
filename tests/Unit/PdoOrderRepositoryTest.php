<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\OrderStatus;
use DineFlow\Repositories\PdoOrderRepository;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests the SQL of PdoOrderRepository on a small in-memory SQLite database
 * (same table and column names as database/schema.sql, without the MySQL-only parts).
 */
final class PdoOrderRepositoryTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is not installed.');
        }

        $this->db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        $this->db->exec('CREATE TABLE restaurant_tables (id INTEGER PRIMARY KEY, table_number INTEGER)');
        $this->db->exec('CREATE TABLE menu_items (id INTEGER PRIMARY KEY, name TEXT)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, table_id INTEGER, status TEXT, created_at TEXT)');
        $this->db->exec('CREATE TABLE order_items (id INTEGER PRIMARY KEY, order_id INTEGER, menu_item_id INTEGER, quantity INTEGER)');

        $this->db->exec("INSERT INTO restaurant_tables VALUES (1, 7), (2, 8)");
        $this->db->exec("INSERT INTO menu_items VALUES (1, 'Burger'), (2, 'Cola')");
        // Order 3 is the oldest; order 4 is served and must not be returned
        $this->db->exec("INSERT INTO orders VALUES
            (1, 1, 'pending',   '2026-01-01 12:10:00'),
            (2, 2, 'preparing', '2026-01-01 12:20:00'),
            (3, 2, 'ready',     '2026-01-01 12:00:00'),
            (4, 1, 'served',    '2026-01-01 11:00:00'),
            (5, 1, 'cancelled', '2026-01-01 11:30:00')");
        $this->db->exec("INSERT INTO order_items VALUES
            (1, 1, 1, 2), (2, 1, 2, 1), (3, 2, 1, 1), (4, 3, 2, 3), (5, 4, 1, 1), (6, 5, 1, 1)");
    }

    public function testReadsOnlyActiveOrdersOldestFirst(): void
    {
        $orders = (new PdoOrderRepository($this->db))->findAll();

        $this->assertSame([3, 1, 2], array_map(static fn ($o): int => $o->getNumber(), $orders));
    }

    public function testReadsTableNumberTimeStatusAndItems(): void
    {
        $order = (new PdoOrderRepository($this->db))->findAll()[1]; // order 1

        $this->assertSame(OrderStatus::PENDING, $order->getStatus());
        $this->assertSame(7, $order->getTableNumber());
        $this->assertSame('2026-01-01 12:10:00', $order->getCreatedAt());
        $this->assertCount(2, $order->getItems());
        $this->assertSame('Burger', $order->getItems()[0]->getName());
        $this->assertSame(2, $order->getItems()[0]->getQuantity());
    }

    public function testUpdatesStatusWhenTheCurrentStatusMatches(): void
    {
        $repository = new PdoOrderRepository($this->db);

        $this->assertTrue($repository->updateStatus(1, OrderStatus::PENDING, OrderStatus::PREPARING));
        $this->assertSame('preparing', $this->db->query('SELECT status FROM orders WHERE id = 1')->fetchColumn());
    }

    public function testDoesNotUpdateWhenTheScreenIsOutOfDate(): void
    {
        $repository = new PdoOrderRepository($this->db);

        // Order 2 is "preparing", not "pending"
        $this->assertFalse($repository->updateStatus(2, OrderStatus::PENDING, OrderStatus::PREPARING));
        $this->assertSame('preparing', $this->db->query('SELECT status FROM orders WHERE id = 2')->fetchColumn());
    }
}
