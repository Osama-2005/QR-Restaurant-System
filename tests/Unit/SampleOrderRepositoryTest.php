<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\Order;
use DineFlow\Repositories\SampleOrderRepository;
use PHPUnit\Framework\TestCase;

final class SampleOrderRepositoryTest extends TestCase
{
    public function testReturnsSampleOrders(): void
    {
        $repository = new SampleOrderRepository();

        $orders = $repository->findAll();

        $this->assertCount(3, $orders);
        $this->assertContainsOnlyInstancesOf(Order::class, $orders);
        $this->assertSame(101, $orders[0]->getNumber());
    }
}
