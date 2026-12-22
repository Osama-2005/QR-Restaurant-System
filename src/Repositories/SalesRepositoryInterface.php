<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

interface SalesRepositoryInterface
{
    public function findAll(): array;
}
