<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\OrderStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the kitchen status rules of DineFlow\Domain\OrderStatus (US-03).
 */
final class KitchenOrderStatusTest extends TestCase
{
    public function testHasTheContractValues(): void
    {
        $values = array_map(static fn (OrderStatus $s): string => $s->value, OrderStatus::cases());

        $this->assertSame(['pending', 'preparing', 'ready', 'served', 'cancelled'], $values);
    }

    #[DataProvider('nextStatusProvider')]
    public function testNextStatus(OrderStatus $current, ?OrderStatus $expected): void
    {
        $this->assertSame($expected, $current->next());
    }

    public static function nextStatusProvider(): array
    {
        return [
            'pending'   => [OrderStatus::PENDING, OrderStatus::PREPARING],
            'preparing' => [OrderStatus::PREPARING, OrderStatus::READY],
            'ready'     => [OrderStatus::READY, OrderStatus::SERVED],
            'served'    => [OrderStatus::SERVED, null],
            'cancelled' => [OrderStatus::CANCELLED, null],
        ];
    }

    #[DataProvider('activeProvider')]
    public function testIsActive(OrderStatus $status, bool $expected): void
    {
        $this->assertSame($expected, $status->isActive());
    }

    public static function activeProvider(): array
    {
        return [
            'pending'   => [OrderStatus::PENDING, true],
            'preparing' => [OrderStatus::PREPARING, true],
            'ready'     => [OrderStatus::READY, true],
            'served'    => [OrderStatus::SERVED, false],
            'cancelled' => [OrderStatus::CANCELLED, false],
        ];
    }

    public function testActionLabelExistsOnlyWhenThereIsANextStatus(): void
    {
        $this->assertSame('Start preparing', OrderStatus::PENDING->actionLabel());
        $this->assertSame('Mark ready', OrderStatus::PREPARING->actionLabel());
        $this->assertSame('Mark served', OrderStatus::READY->actionLabel());
        $this->assertNull(OrderStatus::SERVED->actionLabel());
        $this->assertNull(OrderStatus::CANCELLED->actionLabel());
    }
}
