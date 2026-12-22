<?php

declare(strict_types=1);

namespace DineFlow\Http;

use DineFlow\Repositories\SampleBillRepository;
use DineFlow\Services\BillSplitService;

final class BillSplitController
{
    public function index(): void
    {
        $bill = (new SampleBillRepository())->getCurrentBill();
        $service = new BillSplitService();

        $equalResult = $service->splitEqually(
            $bill,
            ['Customer 1', 'Customer 2']
        );

        $itemResult = $service->splitByItems($bill, [
            'Customer 1' => ['burger', 'fries'],
            'Customer 2' => ['pizza', 'cola']
        ]);

        $percentageResult = $service->splitByPercentages($bill, [
            'Customer 1' => 60,
            'Customer 2' => 40
        ]);

        $items = $bill->getItems();
        $totalCents = $bill->getTotalCents();

        require dirname(__DIR__, 3) . '/views/billing/split.php';
    }
}
