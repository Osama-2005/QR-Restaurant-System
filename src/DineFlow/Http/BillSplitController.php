<?php

declare(strict_types=1);

namespace DineFlow\Http;

use DineFlow\Domain\Bill;
use DineFlow\Repositories\BillRepositoryInterface;
use DineFlow\Services\BillSplitService;
use InvalidArgumentException;

/**
 * Split bill page (US-05).
 *
 * Known limitations (kept on purpose, to be solved later):
 *  - One bill line goes to ONE person. A line with quantity 2 is not split between two people.
 *  - There is no "paid" flag yet: the bill is every order of the table today that is not cancelled.
 *
 * Flow: the form is sent by POST -> handlePost() checks it, calculates the split, saves the
 * result in the session and redirects (Post/Redirect/Get) -> index() shows the form and the result.
 */
final class BillSplitController
{
    // The form has 6 name fields; a split needs 2 to 6 people
    public const MAX_PEOPLE = 6;
    private const METHODS = ['equal', 'items', 'percent'];

    public function __construct(
        private readonly BillRepositoryInterface $repository,
        private readonly BillSplitService $service
    ) {
    }

    /** Handles the split form (POST). Call it BEFORE any HTML is printed, it ends with a redirect. */
    public function handlePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        // CSRF check: the token in the form must be the one kept in the session
        if (!hash_equals($this->csrfToken(), (string) ($_POST['csrf_token'] ?? ''))) {
            flash('The form has expired. Please try again.', 'danger');
            redirect('bill.php');
        }

        $tableId = currentTableId();
        $bill = $tableId === null ? null : $this->repository->getCurrentBill((int) $tableId);
        if ($bill === null) {
            redirect('bill.php');
        }

        // Keep what the customer typed, so the form is filled again after the redirect
        $method = in_array($_POST['method'] ?? '', self::METHODS, true) ? $_POST['method'] : 'equal';
        $form = [
            'method' => $method,
            'names' => array_map(static fn ($n): string => trim((string) $n), (array) ($_POST['names'] ?? [])),
            'assign' => (array) ($_POST['assign'] ?? []),
            'percent' => (array) ($_POST['percent'] ?? []),
            'result' => null,
        ];

        try {
            $form['result'] = $this->calculate($bill, $form);
            $form['billTotal'] = $bill->getTotalCents();
        } catch (InvalidArgumentException $exception) {
            // Messages of the service are written for people, so they can be shown as they are
            flash($exception->getMessage(), 'danger');
        }

        $_SESSION['bill_split'] = $form;
        redirect('bill.php');
    }

    public function index(): void
    {
        $tableId = currentTableId();
        $tableNumber = $_SESSION['table_number'] ?? null;
        $bill = $tableId === null ? null : $this->repository->getCurrentBill((int) $tableId);
        $csrfToken = $this->csrfToken();
        $maxPeople = self::MAX_PEOPLE;

        // Values for the form (empty the first time) and the last result
        $form = $_SESSION['bill_split'] ?? ['method' => 'equal', 'names' => [], 'assign' => [], 'percent' => [], 'result' => null];
        $result = $form['result'];

        // A result of an old bill must not be shown if the bill changed in the meantime
        if ($bill !== null && ($form['billTotal'] ?? null) !== $bill->getTotalCents()) {
            $result = null;
        }

        require dirname(__DIR__, 3) . '/views/billing/split.php';
    }

    /** Runs the chosen method of BillSplitService; returns [name => cents]. */
    private function calculate(Bill $bill, array $form): array
    {
        // Slots (0..5) with a name; empty slots are ignored
        $people = [];
        foreach (array_slice($form['names'], 0, self::MAX_PEOPLE, true) as $slot => $name) {
            if ($name === '') {
                continue;
            }
            if (mb_strlen($name) > 30) {
                throw new InvalidArgumentException('Names can have at most 30 characters.');
            }
            if (ctype_digit($name)) {
                // PHP turns a name like "123" into a number key, which the service would refuse
                throw new InvalidArgumentException('A name cannot be only digits.');
            }
            $people[(int) $slot] = $name;
        }

        if (count($people) < 2 || count($people) > self::MAX_PEOPLE) {
            throw new InvalidArgumentException('Enter between 2 and ' . self::MAX_PEOPLE . ' names.');
        }
        if (count(array_unique(array_map('mb_strtolower', $people))) !== count($people)) {
            throw new InvalidArgumentException('Participant names must be unique.');
        }

        if ($form['method'] === 'items') {
            // Start with an empty list for everybody, then give each bill line to the chosen person
            $assignments = array_fill_keys($people, []);
            foreach ($form['assign'] as $itemId => $slot) {
                // An empty choice must not be read as person 0
                if ($slot === '' || !isset($people[(int) $slot])) {
                    throw new InvalidArgumentException('Every bill item must be assigned to one of the people.');
                }
                $assignments[$people[(int) $slot]][] = (string) $itemId;
            }

            return $this->service->splitByItems($bill, $assignments)->getAllocations();
        }

        if ($form['method'] === 'percent') {
            $percentages = [];
            foreach ($people as $slot => $name) {
                $value = trim((string) ($form['percent'][$slot] ?? ''));
                $percentages[$name] = is_numeric($value) ? (float) $value : $value;
            }

            return $this->service->splitByPercentages($bill, $percentages)->getAllocations();
        }

        return $this->service->splitEqually($bill, array_values($people))->getAllocations();
    }

    /** One random token for the session; it is created the first time it is needed. */
    private function csrfToken(): string
    {
        if (empty($_SESSION['bill_csrf_token'])) {
            $_SESSION['bill_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['bill_csrf_token'];
    }
}
