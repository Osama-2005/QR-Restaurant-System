<?php

declare(strict_types=1);

namespace DineFlow\Services;

use DineFlow\Domain\Bill;
use DineFlow\Domain\BillSplitResult;
use InvalidArgumentException;

final class BillSplitService
{
    // Splits the total equally and distributes remaining cents fairly.
    public function splitEqually(Bill $bill, array $participants): BillSplitResult
    {
        $this->validateParticipants($participants);

        $total = $bill->getTotalCents();
        $base = intdiv($total, count($participants));
        $remainder = $total % count($participants);

        $allocations = [];

        foreach (array_values($participants) as $index => $name) {
            $allocations[$name] = $base + ($index < $remainder ? 1 : 0);
        }

        return new BillSplitResult($allocations, $total);
    }

    // Assigns each complete bill item to exactly one participant.
    public function splitByItems(Bill $bill, array $assignments): BillSplitResult
    {
        $this->validateParticipants(array_keys($assignments));

        $items = [];
        foreach ($bill->getItems() as $item) {
            $items[$item->getId()] = $item;
        }

        $allocations = array_fill_keys(array_keys($assignments), 0);
        $assignedItems = [];

        foreach ($assignments as $participant => $itemIds) {
            if (!is_array($itemIds)) {
                throw new InvalidArgumentException('Item assignments must be arrays.');
            }

            foreach ($itemIds as $itemId) {
                if (!isset($items[$itemId])) {
                    throw new InvalidArgumentException('Unknown bill item.');
                }

                if (isset($assignedItems[$itemId])) {
                    throw new InvalidArgumentException('An item cannot be assigned twice.');
                }

                $allocations[$participant] += $items[$itemId]->getLineTotalCents();
                $assignedItems[$itemId] = true;
            }
        }

        if (count($assignedItems) !== count($items)) {
            throw new InvalidArgumentException('Every bill item must be assigned.');
        }

        return new BillSplitResult($allocations, $bill->getTotalCents());
    }

    // Allocates shares by percentage and distributes rounding cents.
    public function splitByPercentages(Bill $bill, array $percentages): BillSplitResult
    {
        $this->validateParticipants(array_keys($percentages));

        foreach ($percentages as $percentage) {
            if (!is_numeric($percentage) || !is_finite((float) $percentage)
                || $percentage <= 0 || $percentage > 100) {
                throw new InvalidArgumentException('Invalid split percentage.');
            }
        }

        if (abs(array_sum($percentages) - 100) > 0.000001) {
            throw new InvalidArgumentException('Percentages must total 100%.');
        }

        $total = $bill->getTotalCents();
        $allocations = [];
        $remainders = [];

        foreach ($percentages as $participant => $percentage) {
            $exact = $total * ((float) $percentage / 100);
            $allocations[$participant] = (int) floor($exact);
            $remainders[$participant] = $exact - floor($exact);
        }

        $remaining = $total - array_sum($allocations);

        $ranked = array_keys($remainders);
        usort(
            $ranked,
            static fn(string $a, string $b): int =>
                $remainders[$b] <=> $remainders[$a]
        );

        for ($i = 0; $i < $remaining; $i++) {
            $allocations[$ranked[$i % count($ranked)]]++;
        }

        return new BillSplitResult($allocations, $total);
    }

    // Ensures that at least two different participants are provided.
    private function validateParticipants(array $participants): void
    {
        if (count($participants) < 2) {
            throw new InvalidArgumentException('At least two participants are required.');
        }

        foreach ($participants as $name) {
            if (!is_string($name) || trim($name) === '') {
                throw new InvalidArgumentException('Participant names cannot be empty.');
            }
        }

        if (count(array_unique($participants)) !== count($participants)) {
            throw new InvalidArgumentException('Participant names must be unique.');
        }
    }
}
