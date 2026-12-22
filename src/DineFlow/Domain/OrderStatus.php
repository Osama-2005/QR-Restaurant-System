<?php

declare(strict_types=1);

namespace DineFlow\Domain;

/**
 * Order status values of the database contract (orders.status), US-03.
 * Flow: pending -> preparing -> ready -> served (or cancelled).
 */
enum OrderStatus: string
{
    case PENDING = 'pending';
    case PREPARING = 'preparing';
    case READY = 'ready';
    case SERVED = 'served';
    case CANCELLED = 'cancelled';

    /** The status the kitchen sets next, or null when the order is finished. */
    public function next(): ?self
    {
        return match ($this) {
            self::PENDING => self::PREPARING,
            self::PREPARING => self::READY,
            self::READY => self::SERVED,
            self::SERVED, self::CANCELLED => null,
        };
    }

    /** The kitchen screen shows only orders that are not finished yet. */
    public function isActive(): bool
    {
        return in_array($this, [self::PENDING, self::PREPARING, self::READY], true);
    }

    /** Text of the button that moves the order to the next status, or null if there is none. */
    public function actionLabel(): ?string
    {
        return match ($this) {
            self::PENDING => 'Start preparing',
            self::PREPARING => 'Mark ready',
            self::READY => 'Mark served',
            self::SERVED, self::CANCELLED => null,
        };
    }
}
