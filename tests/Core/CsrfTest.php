<?php
declare(strict_types=1);

namespace Tests\Core;

use App\Core\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function test_token_is_stable_within_session(): void
    {
        $token = Csrf::token();
        $this->assertSame(64, strlen($token));
        $this->assertSame($token, Csrf::token());
        $this->assertTrue(Csrf::verify($token));
    }

    public function test_verify_rejects_null_and_wrong_token(): void
    {
        Csrf::token();
        $this->assertFalse(Csrf::verify(null));
        $this->assertFalse(Csrf::verify(''));
        $this->assertFalse(Csrf::verify(str_repeat('a', 64)));
    }

    public function test_verify_fails_when_no_token_in_session(): void
    {
        $this->assertFalse(Csrf::verify('anything'));
    }
}
