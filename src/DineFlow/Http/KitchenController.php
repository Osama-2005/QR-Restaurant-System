<?php

declare(strict_types=1);

namespace DineFlow\Http;

use DineFlow\Services\KitchenOrderService;

final class KitchenController
{
    public function __construct(
        private readonly KitchenOrderService $service
    ) {
    }

    public function index(): void
    {
        $orders = $this->service->getActiveOrders();

        require dirname(__DIR__, 3) . '/views/kitchen/index.php';
    }
}
