<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\Bill;
use DineFlow\Domain\BillItem;

/**
 * A fixed demo bill, used by the unit tests (the bill page uses PdoBillRepository).
 */
final class SampleBillRepository implements BillRepositoryInterface
{
    public function getCurrentBill(int $tableId): ?Bill
    {
        // Table ids start at 1, so anything else means "no table, nothing to pay"
        if ($tableId < 1) {
            return null;
        }

        return new Bill('BILL-101', [
            new BillItem('burger', 'Chicken Burger', 1200, 2),
            new BillItem('fries', 'French Fries', 500, 2),
            new BillItem('pizza', 'Margherita Pizza', 1500, 1),
            new BillItem('cola', 'Cola', 250, 2)
        ]);
    }
}
