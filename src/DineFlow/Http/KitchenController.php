<?php

declare(strict_types=1);

namespace DineFlow\Http;

use DineFlow\Domain\OrderStatus;
use DineFlow\Services\KitchenOrderService;
use InvalidArgumentException;

final class KitchenController
{
    public function __construct(
        private readonly KitchenOrderService $service
    ) {
    }

    /**
     * Handles the "next status" button (POST). Call it BEFORE any HTML is printed,
     * because it ends with a redirect back to kitchen.php (Post/Redirect/Get).
     */
    public function handlePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        // CSRF check: the token in the form must be the one kept in the session
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!hash_equals($this->csrfToken(), $token)) {
            flash('The form has expired. Please try again.', 'danger');
            redirect('kitchen.php');
        }

        $orderId = (int) ($_POST['order_id'] ?? 0);
        $from = OrderStatus::tryFrom((string) ($_POST['current_status'] ?? ''));
        $to = $from?->next();

        if ($orderId < 1 || $from === null || $to === null) {
            flash('This order cannot be changed.', 'danger');
            redirect('kitchen.php');
        }

        try {
            if ($this->service->changeStatus($orderId, $from, $to)) {
                flash('Order #' . $orderId . ' is now ' . $to->value . '.');
            } else {
                // Another screen already changed the order
                flash('Order #' . $orderId . ' was already changed. The list is updated.', 'warning');
            }
        } catch (InvalidArgumentException $exception) {
            flash($exception->getMessage(), 'danger');
        }

        redirect('kitchen.php');
    }

    public function index(): void
    {
        $orders = $this->service->getActiveOrders();
        $csrfToken = $this->csrfToken();

        require dirname(__DIR__, 3) . '/views/kitchen/index.php';
    }

    /** One random token for the session; it is created the first time it is needed. */
    private function csrfToken(): string
    {
        if (empty($_SESSION['kitchen_csrf_token'])) {
            $_SESSION['kitchen_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['kitchen_csrf_token'];
    }
}
