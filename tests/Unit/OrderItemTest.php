<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\OrderItem;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OrderItemTest extends TestCase
{
    public function testCreatesValidOrderItem(): void
    {
        $item = new OrderItem('Burger', 2);

        $this->assertSame('Burger', $item->getName());
        $this->assertSame(2, $item->getQuantity());
    }

    public function testRejectsEmptyItemName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OrderItem('  ', 1);
    }

    public function testRejectsInvalidQuantity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OrderItem('Burger', 0);
    }
}
