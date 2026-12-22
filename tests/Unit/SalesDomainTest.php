<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\SaleItem;
use DineFlow\Domain\SalesOrder;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SalesDomainTest extends TestCase
{
    public function testCalculatesSaleItemSubtotal(): void
    {
        $item = new SaleItem('Burger', 1200, 2);

        $this->assertSame('Burger', $item->getName());
        $this->assertSame(2, $item->getQuantity());
        $this->assertSame(2400, $item->getSubtotalCents());
    }

    public function testRejectsInvalidSaleItemQuantity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SaleItem('Burger', 1200, 0);
    }

    public function testRejectsEmptySaleItemName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SaleItem(' ', 1200, 1);
    }

    public function testCalculatesSalesOrderTotal(): void
    {
        $order = new SalesOrder(301, '2026-12-18', [
            new SaleItem('Burger', 1200, 2),
            new SaleItem('Cola', 250, 2)
        ]);

        $this->assertSame(2900, $order->getTotalCents());
        $this->assertSame(301, $order->getOrderNumber());
        $this->assertSame('2026-12-18', $order->getOrderDate());
        $this->assertCount(2, $order->getItems());
    }

    public function testRejectsSalesOrderWithoutItems(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SalesOrder(301, '2026-12-18', []);
    }
}
