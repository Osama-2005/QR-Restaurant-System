<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

interface SalesRepositoryInterface
{
    /** All sales orders (SalesOrder objects) that count as sales. */
    public function findAll(): array;
}
