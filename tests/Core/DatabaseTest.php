<?php
declare(strict_types=1);

namespace Tests\Core;

use App\Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseTest extends TestCase
{
    public function test_get_returns_same_pdo_instance(): void
    {
        $this->assertSame(Database::get(), Database::get());
    }

    public function test_emulated_prepares_are_disabled(): void
    {
        $this->assertFalse((bool) Database::get()->getAttribute(PDO::ATTR_EMULATE_PREPARES));
    }

    public function test_connected_to_test_database(): void
    {
        $name = Database::get()->query('SELECT DATABASE()')->fetchColumn();
        $this->assertSame('souk_sfax_test', $name);
    }
}
