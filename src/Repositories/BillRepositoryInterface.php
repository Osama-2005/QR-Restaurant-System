<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\Bill;

interface BillRepositoryInterface
{
    public function getCurrentBill(): Bill;
}
