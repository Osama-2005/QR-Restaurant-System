<?php
/*
 * WaitTimeCalculatorTest.php
 * Unit tests of the WaitTimeCalculator service (US-06 Estimate Waiting Time).
 */
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WaitTimeCalculatorTest extends TestCase
{
    public function testOrderTakesAsLongAsItsSlowestItem(): void
    {
        $this->assertSame(18, WaitTimeCalculator::orderPrepTime([5, 18, 10]));
    }

    public function testEmptyOrderTakesNoTime(): void
    {
        $this->assertSame(0, WaitTimeCalculator::orderPrepTime([]));
    }

    public function testEmptyKitchenGivesOnlyTheOwnTime(): void
    {
        $this->assertSame(10, WaitTimeCalculator::estimate(10, []));
    }

    public function testQueueIsSharedBetweenTheChefs(): void
    {
        // 10 + ceil((15 + 5 + 18) / 2)
        $this->assertSame(29, WaitTimeCalculator::estimate(10, [15, 5, 18]));
    }

    public function testQueueTimeIsRoundedUp(): void
    {
        // 4 + ceil(5 / 2)
        $this->assertSame(7, WaitTimeCalculator::estimate(4, [5]));
    }

    // Acceptance criterion 3: the estimate changes when the workload changes
    public function testBusierKitchenGivesALongerEstimate(): void
    {
        $quiet = WaitTimeCalculator::estimate(10, [15]);
        $busy = WaitTimeCalculator::estimate(10, [15, 18]);

        $this->assertGreaterThan($quiet, $busy);
    }

    public function testLessThanOneChefCountsAsOne(): void
    {
        $this->assertSame(30, WaitTimeCalculator::estimate(10, [15, 5], 0));
        $this->assertSame(30, WaitTimeCalculator::estimate(10, [15, 5], -3));
    }

    public function testRemainingGoesDownAsTimePasses(): void
    {
        $this->assertSame(20, WaitTimeCalculator::remaining(20, 0, 'pending'));
        $this->assertSame(12, WaitTimeCalculator::remaining(20, 8, 'preparing'));
    }

    public function testLateOrderStillShowsOneMinute(): void
    {
        $this->assertSame(1, WaitTimeCalculator::remaining(20, 20, 'preparing'));
        $this->assertSame(1, WaitTimeCalculator::remaining(20, 45, 'pending'));
    }

    public static function finishedStatuses(): array
    {
        return [['ready'], ['served'], ['cancelled']];
    }

    #[DataProvider('finishedStatuses')]
    public function testFinishedOrderHasNoRemainingTime(string $status): void
    {
        $this->assertSame(0, WaitTimeCalculator::remaining(20, 5, $status));
    }
}
