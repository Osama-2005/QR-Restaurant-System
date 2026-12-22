<?php

declare(strict_types=1);

namespace DineFlow\Http;

use DineFlow\Repositories\SampleSalesRepository;
use DineFlow\Services\SalesReportService;

final class SalesReportController
{
    public function index(): void
    {
        $repository = new SampleSalesRepository();
        $service = new SalesReportService($repository);
        $report = $service->generate();

        require dirname(__DIR__, 2) . '/views/reports/sales.php';
    }
}
