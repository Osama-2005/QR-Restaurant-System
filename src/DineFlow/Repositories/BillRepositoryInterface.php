<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\Bill;

interface BillRepositoryInterface
{
    /** The bill of one table for today, or null when there is nothing to pay. */
    public function getCurrentBill(int $tableId): ?Bill;
}
