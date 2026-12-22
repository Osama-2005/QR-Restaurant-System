<?php
/*
 * Cart.php
 * The rules of the shopping cart. Used by US-02 (Place Order).
 * The cart is an array [menu_item_id => quantity]. There is no database and no session
 * here, so every method can be unit tested. The pages keep the cart in the session.
 */
class Cart
{
    // Most portions of one item in a single order
    public const MAX_QUANTITY = 20;

    // Put an item in the cart, or increase its quantity if it is already there
    public static function add(array $cart, int $itemId, int $quantity = 1): array
    {
        if ($itemId <= 0 || $quantity <= 0) {
            return $cart;
        }

        $newQuantity = ($cart[$itemId] ?? 0) + $quantity;
        $cart[$itemId] = min($newQuantity, self::MAX_QUANTITY);

        return $cart;
    }

    // Change the quantity of an item that is already in the cart
    public static function update(array $cart, int $itemId, int $quantity): array
    {
        if (!isset($cart[$itemId])) {
            return $cart;
        }

        // Zero or less means the customer does not want the item any more
        if ($quantity <= 0) {
            return self::remove($cart, $itemId);
        }

        $cart[$itemId] = min($quantity, self::MAX_QUANTITY);

        return $cart;
    }

    public static function remove(array $cart, int $itemId): array
    {
        unset($cart[$itemId]);

        return $cart;
    }

    // Total number of portions, for example 2 coffees + 1 cake = 3
    public static function countItems(array $cart): int
    {
        return array_sum($cart);
    }

    // Join the cart with the menu rows from the database (keyed by id).
    // Names and prices come only from those rows, never from the browser.
    public static function buildLines(array $cart, array $menuItems): array
    {
        $lines = [];

        foreach ($cart as $itemId => $quantity) {
            // An item that is not in $menuItems is no longer available
            if (!isset($menuItems[$itemId])) {
                continue;
            }

            // The database returns DECIMAL columns as text, so convert to a number
            $unitPrice = (float) $menuItems[$itemId]['price'];

            $lines[] = [
                'menu_item_id' => $itemId,
                'name' => $menuItems[$itemId]['name'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => round($unitPrice * $quantity, 2),
            ];
        }

        return $lines;
    }

    // Price of the whole order
    public static function total(array $lines): float
    {
        // Rounding removes the tiny errors of decimal numbers in PHP
        return round((float) array_sum(array_column($lines, 'subtotal')), 2);
    }
}
