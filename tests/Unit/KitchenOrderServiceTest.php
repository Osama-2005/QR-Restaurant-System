<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderItem;
use DineFlow\Domain\OrderStatus;
use DineFlow\Repositories\OrderRepositoryInterface;
use DineFlow\Repositories\SampleOrderRepository;
use DineFlow\Services\KitchenOrderService;
use PHPUnit\Framework\TestCase;

final class KitchenOrderServiceTest extends TestCase
{
    public function testReturnsOnlyActiveOrders(): void
    {
        $service = new KitchenOrderService(new SampleOrderRepository());

        $orders = $service->getActiveOrders();

        $this->assertCount(2, $orders);

        foreach ($orders as $order) {
            $this->assertNotSame(
                OrderStatus::COMPLETED,
                $order->getStatus()
            );
        }
    }

    public function testReturnsOrdersInNumberOrder(): void
    {
        $service = new KitchenOrderService(new SampleOrderRepository());

        $orders = $service->getActiveOrders();

        $this->assertSame(101, $orders[0]->getNumber());
        $this->assertSame(102, $orders[1]->getNumber());
    }

    public function testReturnsEmptyListWhenThereAreNoOrders(): void
    {
        $repository = new class implements OrderRepositoryInterface {
            public function findAll(): array
            {
                return [];
            }
        };

        $service = new KitchenOrderService($repository);

        $this->assertSame([], $service->getActiveOrders());
    }
}
