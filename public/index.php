<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use DineFlow\Http\BillSplitController;
use DineFlow\Http\KitchenController;
use DineFlow\Http\SalesReportController;
use DineFlow\Repositories\SampleOrderRepository;
use DineFlow\Services\KitchenOrderService;

$page = $_GET['page'] ?? 'kitchen';

switch ($page) {
    case 'split-bill':
        (new BillSplitController())->index();
        break;

    case 'sales-report':
        (new SalesReportController())->index();
        break;

    case 'kitchen':
        $repository = new SampleOrderRepository();
        $service = new KitchenOrderService($repository);
        (new KitchenController($service))->index();
        break;

    default:
        http_response_code(404);
        echo 'Page not found.';
}
