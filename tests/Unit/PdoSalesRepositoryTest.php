<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\SalesOrder;
use DineFlow\Repositories\PdoSalesRepository;
use DineFlow\Services\SalesReportService;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests the SQL of PdoSalesRepository on a small in-memory SQLite database
 * (same table and column names as database/schema.sql, without the MySQL-only parts).
 */
final class PdoSalesRepositoryTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is not installed.');
        }

        $this->db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->db->exec('CREATE TABLE menu_items (id INTEGER PRIMARY KEY, name TEXT)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, table_id INTEGER, status TEXT, created_at TEXT)');
        $this->db->exec('CREATE TABLE order_items (id INTEGER PRIMARY KEY, order_id INTEGER, menu_item_id INTEGER, quantity INTEGER, unit_price REAL)');

        $this->db->exec("INSERT INTO menu_items VALUES (1, 'Burger'), (2, 'Cola')");
        // Orders 1 and 2 are served; the others do not count as sales
        $this->db->exec("INSERT INTO orders VALUES
            (1, 1, 'served',    '2026-03-01 12:00:00'),
            (2, 2, 'served',    '2026-03-02 18:30:00'),
            (3, 1, 'pending',   '2026-03-02 19:00:00'),
            (4, 1, 'cancelled', '2026-03-02 19:10:00'),
            (5, 1, 'ready',     '2026-03-02 19:20:00')");
        $this->db->exec('INSERT INTO order_items VALUES
            (1, 1, 1, 2, 5.75), (2, 1, 2, 1, 1.10),
            (3, 2, 2, 3, 1.10),
            (4, 3, 1, 1, 5.75), (5, 4, 1, 1, 5.75), (6, 5, 1, 1, 5.75)');
    }

    public function testReturnsOnlyServedOrders(): void
    {
        $orders = (new PdoSalesRepository($this->db))->findAll();

        $this->assertContainsOnlyInstancesOf(SalesOrder::class, $orders);
        $this->assertSame([1, 2], array_map(static fn ($o): int => $o->getOrderNumber(), $orders));
    }

    public function testReadsDateItemsAndPricesInCents(): void
    {
        $order = (new PdoSalesRepository($this->db))->findAll()[0];

        $this->assertSame('2026-03-01', $order->getOrderDate());
        $this->assertCount(2, $order->getItems());
        $this->assertSame('Burger', $order->getItems()[0]->getName());
        $this->assertSame(2, $order->getItems()[0]->getQuantity());
        // 2 x 5.75 + 1 x 1.10 = 12.60 JOD
        $this->assertSame(1260, $order->getTotalCents());
    }

    public function testWorksTogetherWithTheReportService(): void
    {
        $report = (new SalesReportService(new PdoSalesRepository($this->db)))->generate();

        $this->assertSame(2, $report->getOrderCount());
        // 12.60 + 3 x 1.10 = 15.90 JOD
        $this->assertSame(1590, $report->getTotalSalesCents());
    }

    public function testReturnsAnEmptyListWhenThereAreNoServedOrders(): void
    {
        $this->db->exec("UPDATE orders SET status = 'pending'");

        $this->assertSame([], (new PdoSalesRepository($this->db))->findAll());
    }
}
