<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\SaleItem;
use DineFlow\Domain\SalesOrder;
use DineFlow\Repositories\SampleSalesRepository;
use DineFlow\Repositories\SalesRepositoryInterface;
use DineFlow\Services\SalesReportService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SalesReportServiceTest extends TestCase
{
    public function testCalculatesTotalSalesAndOrderCount(): void
    {
        $service = new SalesReportService(new SampleSalesRepository());
        $report = $service->generate();

        $this->assertSame(12750, $report->getTotalSalesCents());
        $this->assertSame(4, $report->getOrderCount());
    }

    public function testCalculatesAverageOrderValue(): void
    {
        $service = new SalesReportService(new SampleSalesRepository());
        $report = $service->generate();

        $this->assertSame(3187.5, $report->getAverageOrderValueCents());
    }

    public function testRanksMostOrderedItemsFirst(): void
    {
        $service = new SalesReportService(new SampleSalesRepository());
        $report = $service->generate();

        $items = $report->getTopItems();

        $this->assertSame('Cola', $items[0]['name']);
        $this->assertSame(5, $items[0]['quantity']);
    }

    public function testCalculatesDailySales(): void
    {
        $service = new SalesReportService(new SampleSalesRepository());
        $report = $service->generate();

        $daily = $report->getDailySales();

        $this->assertCount(3, $daily);
        $this->assertSame('2026-12-15', $daily[0]['date']);
        $this->assertSame(6300, $daily[0]['totalCents']);
        $this->assertSame(2, $daily[0]['orderCount']);
    }

    public function testReturnsEmptySummaryWhenThereAreNoOrders(): void
    {
        $repository = new class implements SalesRepositoryInterface {
            public function findAll(): array
            {
                return [];
            }
        };

        $report = (new SalesReportService($repository))->generate();

        $this->assertSame(0, $report->getTotalSalesCents());
        $this->assertSame(0, $report->getOrderCount());
        $this->assertSame(0.0, $report->getAverageOrderValueCents());
        $this->assertSame([], $report->getTopItems());
        $this->assertSame([], $report->getDailySales());
    }

    public function testRejectsInvalidRepositoryRecords(): void
    {
        $repository = new class implements SalesRepositoryInterface {
            public function findAll(): array
            {
                return ['invalid record'];
            }
        };

        $this->expectException(InvalidArgumentException::class);

        (new SalesReportService($repository))->generate();
    }
}

