<?php
declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\Bill;
use DineFlow\Domain\BillItem;
use DineFlow\Services\BillSplitService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BillSplitServiceTest extends TestCase
{
    private function createBill(): Bill
    {
        return new Bill('TEST-1', [
            new BillItem('burger', 'Burger', 1200, 2),
            new BillItem('fries', 'Fries', 500, 2),
            new BillItem('cola', 'Cola', 250, 2)
        ]);
    }

    public function testSplitsBillEqually(): void
    {
        $result = (new BillSplitService())->splitEqually(
            $this->createBill(),
            ['Customer 1', 'Customer 2']
        );

        $this->assertSame(3900, $result->getTotalCents());
        $this->assertSame(
            ['Customer 1' => 1950, 'Customer 2' => 1950],
            $result->getAllocations()
        );
    }

    public function testDistributesRemainingCentsWhenSplittingEqually(): void
    {
        $bill = new Bill('TEST-2', [
            new BillItem('item', 'Item', 100, 1)
        ]);

        $result = (new BillSplitService())->splitEqually(
            $bill,
            ['A', 'B', 'C']
        );

        $this->assertSame(
            ['A' => 34, 'B' => 33, 'C' => 33],
            $result->getAllocations()
        );
        $this->assertSame(100, array_sum($result->getAllocations()));
    }

    public function testSplitsBillBySelectedItems(): void
    {
        $result = (new BillSplitService())->splitByItems(
            $this->createBill(),
            [
                'Customer 1' => ['burger'],
                'Customer 2' => ['fries', 'cola']
            ]
        );

        $this->assertSame(
            ['Customer 1' => 2400, 'Customer 2' => 1500],
            $result->getAllocations()
        );
    }

    public function testRejectsUnassignedItems(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BillSplitService())->splitByItems(
            $this->createBill(),
            [
                'Customer 1' => ['burger'],
                'Customer 2' => ['fries']
            ]
        );
    }

    public function testRejectsDuplicateItemAssignments(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BillSplitService())->splitByItems(
            $this->createBill(),
            [
                'Customer 1' => ['burger'],
                'Customer 2' => ['burger', 'fries', 'cola']
            ]
        );
    }

    public function testSplitsBillByPercentages(): void
    {
        $result = (new BillSplitService())->splitByPercentages(
            $this->createBill(),
            ['Customer 1' => 60, 'Customer 2' => 40]
        );

        $this->assertSame(
            ['Customer 1' => 2340, 'Customer 2' => 1560],
            $result->getAllocations()
        );
    }

    public function testRejectsPercentagesThatDoNotTotalOneHundred(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BillSplitService())->splitByPercentages(
            $this->createBill(),
            ['Customer 1' => 60, 'Customer 2' => 30]
        );
    }

    public function testRejectsOnlyOneParticipant(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BillSplitService())->splitEqually(
            $this->createBill(),
            ['Customer 1']
        );
    }
}
