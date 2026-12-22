<?php

declare(strict_types=1);

namespace DineFlow\Http;

use DineFlow\Repositories\SalesRepositoryInterface;
use DineFlow\Services\SalesReportService;

final class SalesReportController
{
    public function __construct(
        private readonly SalesRepositoryInterface $repository
    ) {
    }

    public function index(): void
    {
        $service = new SalesReportService($this->repository);
        $report = $service->generate();

        require dirname(__DIR__, 3) . '/views/reports/sales.php';
    }
}
