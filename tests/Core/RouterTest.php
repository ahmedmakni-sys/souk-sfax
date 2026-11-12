<?php
declare(strict_types=1);

namespace Tests\Core;

use App\Core\HttpException;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/', ['HomeController', 'index']);
        $this->router->get('/produits/{id}', ['CatalogueController', 'show']);
        $this->router->post('/connexion', ['AuthController', 'login']);
        $this->router->get('/connexion', ['AuthController', 'showLogin']);
        $this->router->get('/api/categories/{id:\\d+}', ['CategorieApi', 'show']);
    }

    public function test_matches_static_route(): void
    {
        [$handler, $params] = $this->router->match('GET', '/');
        $this->assertSame(['HomeController', 'index'], $handler);
        $this->assertSame([], $params);
    }

    public function test_extracts_named_params(): void
    {
        [$handler, $params] = $this->router->match('GET', '/produits/12');
        $this->assertSame(['CatalogueController', 'show'], $handler);
        $this->assertSame(['id' => '12'], $params);
    }

    public function test_same_path_different_methods(): void
    {
        [$handler] = $this->router->match('POST', '/connexion');
        $this->assertSame(['AuthController', 'login'], $handler);
    }

    public function test_unknown_path_throws_404(): void
    {
        try {
            $this->router->match('GET', '/nexiste-pas');
            $this->fail('HttpException attendue');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatus());
        }
    }

    public function test_wrong_method_throws_405(): void
    {
        try {
            $this->router->match('DELETE', '/connexion');
            $this->fail('HttpException attendue');
        } catch (HttpException $e) {
            $this->assertSame(405, $e->getStatus());
            $this->assertSame(['GET', 'POST'], $e->getDetails()['allowed']);
        }
    }

    public function test_param_does_not_match_slashes(): void
    {
        $this->expectException(HttpException::class);
        $this->router->match('GET', '/produits/12/extra');
    }

    public function test_constrained_param_only_matches_digits(): void
    {
        [, $params] = $this->router->match('GET', '/api/categories/7');
        $this->assertSame(['id' => '7'], $params);
        try {
            $this->router->match('GET', '/api/categories/abc');
            $this->fail('HttpException attendue');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatus());
        }
    }

    public function test_unexpected_error_on_api_becomes_json_500(): void
    {
        $router = new Router();
        $router->get('/api/boom', [ExplodingController::class, 'boom']);
        $request = new \App\Core\Request('GET', '/api/boom', [], [], [], [], '', '');
        ob_start();
        @$router->dispatch($request);
        $out = ob_get_clean();
        $this->assertSame(['error' => 'Une erreur interne est survenue.'], json_decode($out, true));
    }
    public function test_empty_csrf_header_falls_back_to_form_field(): void
    {
        $_SESSION = [];
        $token = \App\Core\Csrf::token();
        $router = new Router();
        $router->post('/ok', [OkController::class, 'ok']);
        $request = new \App\Core\Request('POST', '/ok', [], ['_csrf' => $token], [], ['X-CSRF-Token' => ''], '', '');
        ob_start();
        $router->dispatch($request);
        $this->assertSame('ok', ob_get_clean());
    }

}

final class ExplodingController
{
    public function __construct(\App\Core\Request $r) {}
    public function boom(): void
    {
        echo 'partiel';
        throw new \RuntimeException('SQLSTATE secret details');
    }
}

final class OkController
{
    public function __construct(\App\Core\Request $r) {}
    public function ok(): void { echo 'ok'; }
}
