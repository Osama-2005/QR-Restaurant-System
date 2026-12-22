<?php
/*
 * WaitTimeCalculator.php
 * US-06 Estimate Waiting Time. No database and no session here, so it can be unit tested.
 */

/*
 * The rule:
 *   1. My order's own time = its slowest item (items of one order are prepared together).
 *   2. Queue time = sum of the own times of all ACTIVE orders (pending or preparing) placed
 *      BEFORE mine, divided by the number of chefs, rounded up.
 *   3. Estimate = queue time + my own time.
 *   4. Remaining = estimate - minutes already passed, at least 1 while the order is not
 *      finished; 0 when the order is ready, served or cancelled.
 */
class WaitTimeCalculator
{
    public const DEFAULT_CHEFS = 2;

    // Rule 1: $itemPrepTimes are the preparation times of the items of one order
    public static function orderPrepTime(array $itemPrepTimes): int
    {
        // max() does not accept an empty array
        return $itemPrepTimes ? (int) max($itemPrepTimes) : 0;
    }

    // Rules 2 and 3: $ordersAheadPrepTimes has one own time for each order ahead
    public static function estimate(int $ownPrepTime, array $ordersAheadPrepTimes, int $chefs = self::DEFAULT_CHEFS): int
    {
        // Never divide by zero
        $chefs = max(1, $chefs);
        $queueTime = (int) ceil(array_sum($ordersAheadPrepTimes) / $chefs);

        return $queueTime + $ownPrepTime;
    }

    // Rule 4
    public static function remaining(int $estimate, int $minutesElapsed, string $status): int
    {
        if (OrderStatus::isFinished($status)) {
            return 0;
        }

        // A late order shows 1 minute, never 0 or a negative number
        return max(1, $estimate - $minutesElapsed);
    }
}
