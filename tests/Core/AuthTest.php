<?php
declare(strict_types=1);

namespace Tests\Core;

use App\Core\Auth;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    public function test_check_password_with_unknown_user_is_false_but_still_hashes(): void
    {
        $start = hrtime(true);
        $this->assertFalse(Auth::checkPassword(null, 'Client@2026'));
        $elapsedMs = (hrtime(true) - $start) / 1e6;
        // password_verify (bcrypt) prend des dizaines de ms : sans lui, ~0 ms
        $this->assertGreaterThan(5, $elapsedMs);
    }

    public function test_check_password_with_user(): void
    {
        $user = ['mot_de_passe' => password_hash('Secret123', PASSWORD_DEFAULT)];
        $this->assertTrue(Auth::checkPassword($user, 'Secret123'));
        $this->assertFalse(Auth::checkPassword($user, 'faux'));
    }
}
