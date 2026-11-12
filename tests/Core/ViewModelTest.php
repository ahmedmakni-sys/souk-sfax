<?php
declare(strict_types=1);

namespace Tests\Core;

use App\Core\View;
use App\Models\Categorie;
use PHPUnit\Framework\TestCase;

final class ViewModelTest extends TestCase
{
    public function test_view_variables_named_like_internals_are_kept(): void
    {
        // une variable "file" ou "template" passée par un contrôleur ne doit pas être écrasée
        $html = View::render('errors/error', ['status' => 404, 'message' => 'Absent', 'file' => 'x', 'template' => 'y'], null);
        $this->assertStringContainsString('Absent', $html);
    }

    public function test_reserved_content_variable_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        View::render('errors/error', ['status' => 404, 'message' => 'x', 'content' => '<script>'], 'layouts/front');
    }

    public function test_all_rejects_unsafe_order_by(): void
    {
        $this->assertNotEmpty(Categorie::all('nom DESC'));
        $this->expectException(\InvalidArgumentException::class);
        Categorie::all('nom; DROP TABLE categories');
    }
}
