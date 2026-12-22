<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderItem;
use DineFlow\Domain\OrderStatus;
use DineFlow\Repositories\OrderRepositoryInterface;
use DineFlow\Repositories\SampleOrderRepository;
use DineFlow\Services\KitchenOrderService;
use InvalidArgumentException;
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
                OrderStatus::SERVED,
                $order->getStatus()
            );
        }
    }

    public function testChangesStatusToTheNextStatus(): void
    {
        $repository = new SampleOrderRepository();
        $service = new KitchenOrderService($repository);

        $changed = $service->changeStatus(101, OrderStatus::PENDING, OrderStatus::PREPARING);

        $this->assertTrue($changed);
        $this->assertSame(OrderStatus::PREPARING, $repository->findAll()[0]->getStatus());
    }

    public function testServedOrderLeavesTheActiveList(): void
    {
        $service = new KitchenOrderService(new SampleOrderRepository());

        $service->changeStatus(102, OrderStatus::PREPARING, OrderStatus::READY);
        $service->changeStatus(102, OrderStatus::READY, OrderStatus::SERVED);

        $this->assertCount(1, $service->getActiveOrders());
    }

    public function testReturnsFalseWhenTheOrderWasChangedByAnotherScreen(): void
    {
        $service = new KitchenOrderService(new SampleOrderRepository());

        // Order 102 is already "preparing", so this screen is out of date
        $changed = $service->changeStatus(102, OrderStatus::PENDING, OrderStatus::PREPARING);

        $this->assertFalse($changed);
    }

    public function testRefusesToSkipAStep(): void
    {
        $service = new KitchenOrderService(new SampleOrderRepository());

        $this->expectException(InvalidArgumentException::class);

        $service->changeStatus(101, OrderStatus::PENDING, OrderStatus::READY);
    }

    public function testRefusesToGoBack(): void
    {
        $service = new KitchenOrderService(new SampleOrderRepository());

        $this->expectException(InvalidArgumentException::class);

        $service->changeStatus(102, OrderStatus::PREPARING, OrderStatus::PENDING);
    }

    public function testRefusesToChangeAFinishedOrder(): void
    {
        $service = new KitchenOrderService(new SampleOrderRepository());

        $this->expectException(InvalidArgumentException::class);

        $service->changeStatus(103, OrderStatus::SERVED, OrderStatus::CANCELLED);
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

            public function updateStatus(int $orderId, OrderStatus $from, OrderStatus $to): bool
            {
                return false;
            }
        };

        $service = new KitchenOrderService($repository);

        $this->assertSame([], $service->getActiveOrders());
    }
}
