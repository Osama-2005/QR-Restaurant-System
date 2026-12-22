<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderItem;
use DineFlow\Domain\OrderStatus;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    public function testCreatesOrderWithItemsAndStatus(): void
    {
        $item = new OrderItem('Pizza', 2);
        $order = new Order(101, [$item], OrderStatus::PENDING);

        $this->assertSame(101, $order->getNumber());
        $this->assertCount(1, $order->getItems());
        $this->assertSame(OrderStatus::PENDING, $order->getStatus());
    }

    public function testTableNumberAndCreatedTimeAreOptional(): void
    {
        $plain = new Order(101, [new OrderItem('Pizza', 1)]);
        $full = new Order(102, [new OrderItem('Pizza', 1)], OrderStatus::READY, 4, '2026-01-01 12:30:00');

        $this->assertSame(OrderStatus::PENDING, $plain->getStatus());
        $this->assertNull($plain->getTableNumber());
        $this->assertNull($plain->getCreatedAt());
        $this->assertSame(4, $full->getTableNumber());
        $this->assertSame('2026-01-01 12:30:00', $full->getCreatedAt());
    }

    public function testRejectsInvalidOrderNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Order(0, [new OrderItem('Pizza', 1)]);
    }

    public function testRejectsEmptyOrder(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Order(101, []);
    }

    public function testRejectsInvalidOrderItem(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Order(101, ['Invalid item']);
    }
}
