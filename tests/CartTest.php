<?php
/*
 * CartTest.php
 * Unit tests for src/services/Cart.php (US-02 Place Order).
 */
use PHPUnit\Framework\TestCase;

class CartTest extends TestCase
{
    // Menu rows as the database returns them: keyed by id, price as text
    private const MENU = [
        6 => ['id' => 6, 'name' => 'Chicken Shawarma', 'price' => '5.50'],
        1 => ['id' => 1, 'name' => 'Turkish Coffee', 'price' => '1.50'],
    ];

    public function testAddPutsANewItemInTheCart(): void
    {
        $this->assertSame([6 => 2], Cart::add([], 6, 2));
    }

    public function testAddUsesQuantityOneByDefault(): void
    {
        $this->assertSame([6 => 1], Cart::add([], 6));
    }

    public function testAddIncreasesAnExistingQuantity(): void
    {
        $this->assertSame([6 => 5], Cart::add([6 => 2], 6, 3));
    }

    public function testAddNeverGoesAboveTheMaximum(): void
    {
        $this->assertSame([6 => Cart::MAX_QUANTITY], Cart::add([], 6, 100));
        $this->assertSame([6 => Cart::MAX_QUANTITY], Cart::add([6 => 19], 6, 5));
    }

    public function testAddIgnoresInvalidInput(): void
    {
        $cart = [6 => 2];

        $this->assertSame($cart, Cart::add($cart, 0, 1));
        $this->assertSame($cart, Cart::add($cart, -3, 1));
        $this->assertSame($cart, Cart::add($cart, 1, 0));
        $this->assertSame($cart, Cart::add($cart, 6, -1));
    }

    public function testUpdateChangesTheQuantity(): void
    {
        $this->assertSame([6 => 4], Cart::update([6 => 2], 6, 4));
    }

    public function testUpdateNeverGoesAboveTheMaximum(): void
    {
        $this->assertSame([6 => Cart::MAX_QUANTITY], Cart::update([6 => 2], 6, 21));
    }

    public function testUpdateWithZeroOrLessRemovesTheItem(): void
    {
        $this->assertSame([1 => 3], Cart::update([6 => 2, 1 => 3], 6, 0));
        $this->assertSame([], Cart::update([6 => 2], 6, -5));
    }

    public function testUpdateIgnoresAnItemThatIsNotInTheCart(): void
    {
        $this->assertSame([6 => 2], Cart::update([6 => 2], 1, 3));
    }

    public function testRemoveTakesTheItemOut(): void
    {
        $this->assertSame([1 => 3], Cart::remove([6 => 2, 1 => 3], 6));
    }

    public function testRemoveOfAMissingItemChangesNothing(): void
    {
        $this->assertSame([6 => 2], Cart::remove([6 => 2], 99));
    }

    public function testCountItemsAddsAllQuantities(): void
    {
        $this->assertSame(5, Cart::countItems([6 => 2, 1 => 3]));
        $this->assertSame(0, Cart::countItems([]));
    }

    public function testBuildLinesTakesNameAndPriceFromTheMenu(): void
    {
        $this->assertSame(
            [[
                'menu_item_id' => 6,
                'name' => 'Chicken Shawarma',
                'quantity' => 2,
                'unit_price' => 5.5,
                'subtotal' => 11.0,
            ]],
            Cart::buildLines([6 => 2], self::MENU)
        );
    }

    public function testBuildLinesSkipsUnavailableItems(): void
    {
        // Item 8 is not in the menu rows, like an item that is not available
        $lines = Cart::buildLines([8 => 1, 1 => 3], self::MENU);

        $this->assertCount(1, $lines);
        $this->assertSame(1, $lines[0]['menu_item_id']);
    }

    public function testTotalAddsTheSubtotals(): void
    {
        // 2 x 5.50 + 3 x 1.50
        $lines = Cart::buildLines([6 => 2, 1 => 3], self::MENU);

        $this->assertSame(15.5, Cart::total($lines));
    }

    public function testTotalIsRoundedToTwoDecimals(): void
    {
        // Without rounding, 0.1 + 0.2 gives 0.30000000000000004
        $this->assertSame(0.3, Cart::total([['subtotal' => 0.1], ['subtotal' => 0.2]]));
    }

    public function testTotalOfNoLinesIsZero(): void
    {
        $this->assertSame(0.0, Cart::total([]));
    }
}
