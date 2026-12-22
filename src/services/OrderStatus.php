<?php
/*
 * OrderStatus.php
 * The order statuses and how they are shown to the customer. Used by US-04 (Track Order
 * Status) and US-06. No database and no session here, so it can be unit tested.
 */
class OrderStatus
{
    // The normal life of an order, in this order: status in the database => text for the customer
    public const STEPS = [
        'pending' => 'Received',
        'preparing' => 'Preparing',
        'ready' => 'Ready',
        'served' => 'Served',
    ];

    // Not one of the steps: a cancelled order left the normal flow
    public const CANCELLED = 'cancelled';

    public static function isValid(string $status): bool
    {
        return isset(self::STEPS[$status]) || $status === self::CANCELLED;
    }

    public static function label(string $status): string
    {
        if ($status === self::CANCELLED) {
            return 'Cancelled';
        }

        return self::STEPS[$status] ?? 'Unknown';
    }

    // Bootstrap classes of the status badge
    public static function badgeClass(string $status): string
    {
        $classes = [
            'pending' => 'bg-secondary',
            'preparing' => 'bg-warning text-dark',
            'ready' => 'bg-success',
            'served' => 'bg-primary',
        ];

        // Cancelled and unknown statuses are red
        return $classes[$status] ?? 'bg-danger';
    }

    // Position of the status in STEPS (0 to 3), or -1 if it is not a step
    public static function stepIndex(string $status): int
    {
        $index = array_search($status, array_keys(self::STEPS), true);

        return $index === false ? -1 : $index;
    }

    // True when the kitchen has nothing more to cook for this order (used by US-06)
    public static function isFinished(string $status): bool
    {
        return in_array($status, ['ready', 'served', self::CANCELLED], true);
    }
}
