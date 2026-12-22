<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Repositories\PdoBillRepository;
use DineFlow\Repositories\SampleBillRepository;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests the SQL of PdoBillRepository on a small in-memory SQLite database
 * (same table and column names as database/schema.sql, without the MySQL-only parts).
 */
final class PdoBillRepositoryTest extends TestCase
{
    private PDO $db;
    private string $today;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is not installed.');
        }

        $this->today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $this->db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->db->exec('CREATE TABLE menu_items (id INTEGER PRIMARY KEY, name TEXT)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, table_id INTEGER, status TEXT, created_at TEXT)');
        $this->db->exec('CREATE TABLE order_items (id INTEGER PRIMARY KEY, order_id INTEGER, menu_item_id INTEGER, quantity INTEGER, unit_price REAL)');

        $this->db->exec("INSERT INTO menu_items VALUES (1, 'Burger'), (2, 'Cola')");
        // Table 1 today: orders 1 and 2 (served and pending), order 3 cancelled, order 4 is yesterday.
        // Table 2 today: order 5.
        $this->db->exec("INSERT INTO orders VALUES
            (1, 1, 'served',    '{$this->today} 12:00:00'),
            (2, 1, 'pending',   '{$this->today} 12:30:00'),
            (3, 1, 'cancelled', '{$this->today} 12:40:00'),
            (4, 1, 'served',    '$yesterday 12:00:00'),
            (5, 2, 'pending',   '{$this->today} 13:00:00')");
        $this->db->exec('INSERT INTO order_items VALUES
            (1, 1, 1, 2, 5.75), (2, 1, 2, 1, 1.10),
            (3, 2, 1, 1, 5.75), (4, 2, 1, 1, 6.00),
            (5, 3, 2, 9, 1.10),
            (6, 4, 2, 9, 1.10),
            (7, 5, 2, 1, 1.10)');
    }

    public function testGroupsTheSameDishAndPriceIntoOneLine(): void
    {
        $bill = (new PdoBillRepository($this->db))->getCurrentBill(1);

        $this->assertNotNull($bill);
        $lines = [];
        foreach ($bill->getItems() as $item) {
            $lines[$item->getId()] = [$item->getName(), $item->getQuantity(), $item->getLineTotalCents()];
        }

        // Burger 5.75: 2 + 1 = 3 pieces; Burger 6.00 stays its own line; Cola 1.10 only from order 1
        $this->assertSame([
            '1-575' => ['Burger', 3, 1725],
            '1-600' => ['Burger', 1, 600],
            '2-110' => ['Cola', 1, 110],
        ], $lines);
        $this->assertSame(2435, $bill->getTotalCents());
    }

    public function testIgnoresCancelledOrdersAndOtherDays(): void
    {
        // 9 colas on a cancelled order and 9 on yesterday's order must not be on the bill
        $bill = (new PdoBillRepository($this->db))->getCurrentBill(1);

        $this->assertSame(110, $bill->getItems()[2]->getLineTotalCents());
    }

    public function testBillsOnlyTheGivenTable(): void
    {
        $bill = (new PdoBillRepository($this->db))->getCurrentBill(2);

        $this->assertSame(110, $bill->getTotalCents());
    }

    public function testReturnsNullWhenThereIsNothingToPay(): void
    {
        $this->assertNull((new PdoBillRepository($this->db))->getCurrentBill(3));
    }

    public function testConvertsPricesToWholeCentsWithoutFloatErrors(): void
    {
        // 1.10 * 100 is 110.00000000000001 in floating point; round() must give 110
        $bill = (new PdoBillRepository($this->db))->getCurrentBill(2);

        $this->assertSame(110, $bill->getItems()[0]->getLineTotalCents());
    }

    public function testSampleRepositoryReturnsNullWithoutATable(): void
    {
        $repository = new SampleBillRepository();

        $this->assertNull($repository->getCurrentBill(0));
        $this->assertSame(5400, $repository->getCurrentBill(1)->getTotalCents());
    }
}
