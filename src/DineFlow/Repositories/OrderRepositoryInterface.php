<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

interface OrderRepositoryInterface
{
    public function findAll(): array;
}
