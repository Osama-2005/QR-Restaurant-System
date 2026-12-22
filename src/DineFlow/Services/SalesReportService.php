<?php

declare(strict_types=1);

namespace DineFlow\Services;

use DineFlow\Domain\SalesOrder;
use DineFlow\Domain\SalesReport;
use DineFlow\Repositories\SalesRepositoryInterface;
use InvalidArgumentException;

final class SalesReportService
{
    public function __construct(
        private readonly SalesRepositoryInterface $repository
    ) {
    }

    public function generate(): SalesReport
    {
        $orders = $this->repository->findAll();

        $totalSales = 0;
        $itemSummary = [];
        $dailySales = [];

        foreach ($orders as $order) {
            if (!$order instanceof SalesOrder) {
                throw new InvalidArgumentException('Invalid sales order in repository.');
            }

            $orderTotal = $order->getTotalCents();
            $totalSales += $orderTotal;

            $date = $order->getOrderDate();

            if (!isset($dailySales[$date])) {
                $dailySales[$date] = [
                    'date' => $date,
                    'orderCount' => 0,
                    'totalCents' => 0
                ];
            }

            $dailySales[$date]['orderCount']++;
            $dailySales[$date]['totalCents'] += $orderTotal;

            foreach ($order->getItems() as $item) {
                $key = strtolower($item->getName());

                if (!isset($itemSummary[$key])) {
                    $itemSummary[$key] = [
                        'name' => $item->getName(),
                        'quantity' => 0,
                        'salesCents' => 0
                    ];
                }

                $itemSummary[$key]['quantity'] += $item->getQuantity();
                $itemSummary[$key]['salesCents'] += $item->getSubtotalCents();
            }
        }

        uasort(
            $itemSummary,
            static fn(array $first, array $second): int =>
                ($second['quantity'] <=> $first['quantity'])
                ?: strcmp($first['name'], $second['name'])
        );

        ksort($dailySales);

        $orderCount = count($orders);

        $average = $orderCount > 0
            ? $totalSales / $orderCount
            : 0.0;

        return new SalesReport(
            $totalSales,
            $orderCount,
            $average,
            array_values($itemSummary),
            array_values($dailySales)
        );
    }
}
