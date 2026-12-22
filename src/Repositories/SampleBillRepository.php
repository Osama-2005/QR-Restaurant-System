<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\Bill;
use DineFlow\Domain\BillItem;

final class SampleBillRepository implements BillRepositoryInterface
{
    public function getCurrentBill(): Bill
    {
        return new Bill('BILL-101', [
            new BillItem('burger', 'Chicken Burger', 1200, 2),
            new BillItem('fries', 'French Fries', 500, 2),
            new BillItem('pizza', 'Margherita Pizza', 1500, 1),
            new BillItem('cola', 'Cola', 250, 2)
        ]);
    }
}
