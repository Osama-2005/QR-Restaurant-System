<?php
/*
 * FunctionsTest.php
 * Unit tests for the helpers in includes/functions.php (used by all user stories).
 * redirect() is not tested because it calls exit, which would stop PHPUnit.
 */
require_once __DIR__ . '/../includes/functions.php';

use PHPUnit\Framework\TestCase;

class FunctionsTest extends TestCase
{
    // There is no real session in the tests, so start each test with an empty one
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testEscapesScriptTags(): void
    {
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', e('<script>alert(1)</script>'));
    }

    public function testEscapesQuotesAndAmpersand(): void
    {
        $this->assertSame('&quot;Fish&quot; &amp; &#039;Chips&#039;', e('"Fish" & \'Chips\''));
    }

    public function testFormatsMoneyWithTwoDecimals(): void
    {
        $this->assertSame('2.50 JOD', money(2.5));
        $this->assertSame('0.00 JOD', money(0));
    }

    public function testFlashMessageIsReturnedOnlyOnce(): void
    {
        flash('Order sent', 'danger');

        $this->assertSame(['msg' => 'Order sent', 'type' => 'danger'], getFlash());
        // The first call removed the message
        $this->assertNull(getFlash());
        $this->assertArrayNotHasKey('flash', $_SESSION);
    }

    public function testCurrentTableIdIsNullWithoutATable(): void
    {
        $this->assertNull(currentTableId());
    }

    public function testCurrentTableIdReturnsTheTableOfTheSession(): void
    {
        $_SESSION['table_id'] = 3;

        $this->assertSame(3, currentTableId());
    }
}
