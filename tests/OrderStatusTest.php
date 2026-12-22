<?php
/*
 * OrderStatusTest.php
 * Unit tests of the OrderStatus service (US-04 Track Order Status).
 */
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    // status, valid, label, badge classes, step index, finished
    public static function statuses(): array
    {
        return [
            'pending' => ['pending', true, 'Received', 'bg-secondary', 0, false],
            'preparing' => ['preparing', true, 'Preparing', 'bg-warning text-dark', 1, false],
            'ready' => ['ready', true, 'Ready', 'bg-success', 2, true],
            'served' => ['served', true, 'Served', 'bg-primary', 3, true],
            'cancelled' => ['cancelled', true, 'Cancelled', 'bg-danger', -1, true],
            'unknown' => ['delivered', false, 'Unknown', 'bg-danger', -1, false],
            'empty' => ['', false, 'Unknown', 'bg-danger', -1, false],
        ];
    }

    #[DataProvider('statuses')]
    public function testEveryMethodForEveryStatus(
        string $status,
        bool $valid,
        string $label,
        string $badgeClass,
        int $stepIndex,
        bool $finished
    ): void {
        $this->assertSame($valid, OrderStatus::isValid($status));
        $this->assertSame($label, OrderStatus::label($status));
        $this->assertSame($badgeClass, OrderStatus::badgeClass($status));
        $this->assertSame($stepIndex, OrderStatus::stepIndex($status));
        $this->assertSame($finished, OrderStatus::isFinished($status));
    }

    // The progress bar on the page depends on this order
    public function testStepsAreInTheOrderOfTheStatusFlow(): void
    {
        $this->assertSame(['pending', 'preparing', 'ready', 'served'], array_keys(OrderStatus::STEPS));
        $this->assertSame(['Received', 'Preparing', 'Ready', 'Served'], array_values(OrderStatus::STEPS));
        $this->assertSame('cancelled', OrderStatus::CANCELLED);
    }
}
