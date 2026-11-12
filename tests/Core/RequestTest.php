<?php
declare(strict_types=1);

namespace Tests\Core;

use App\Core\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    private function make(string $uri, string $method = 'GET', array $headers = [], string $body = '', array $post = []): Request
    {
        return new Request($method, $uri, [], $post, [], $headers, $body, '/souk-sfax');
    }

    public function test_strips_base_url_and_trailing_slash(): void
    {
        $this->assertSame('/connexion', $this->make('/souk-sfax/connexion/')->path());
        $this->assertSame('/', $this->make('/souk-sfax')->path());
        $this->assertSame('/', $this->make('/souk-sfax/')->path());
        $this->assertSame('/produits', $this->make('/souk-sfax/produits?q=tajine')->path());
    }

    public function test_input_reads_json_body(): void
    {
        $r = $this->make('/souk-sfax/api/panier/items', 'POST', ['Content-Type' => 'application/json'], '{"produit_id":3,"quantite":2}');
        $this->assertSame(3, $r->input('produit_id'));
        $this->assertSame(2, $r->input('quantite'));
        $this->assertNull($r->input('absent'));
    }

    public function test_input_reads_form_fields(): void
    {
        $r = $this->make('/souk-sfax/connexion', 'POST', [], '', ['email' => 'a@b.tn']);
        $this->assertSame('a@b.tn', $r->input('email'));
    }

    public function test_headers_are_case_insensitive_and_is_api(): void
    {
        $r = $this->make('/souk-sfax/api/produits', 'GET', ['X-CSRF-Token' => 'abc']);
        $this->assertSame('abc', $r->header('x-csrf-token'));
        $this->assertTrue($r->isApi());
        $this->assertFalse($this->make('/souk-sfax/apiculture')->isApi());
    }

    public function test_string_returns_empty_for_arrays(): void
    {
        $r = new Request('POST', '/connexion', ['redirect' => ['x']], ['email' => ['a'], 'nom' => ' Sami '], [], [], '', '');
        $this->assertSame('', $r->string('email'));
        $this->assertSame(' Sami ', $r->string('nom'));
        $this->assertSame('', $r->queryString('redirect'));
    }

    public function test_double_slash_and_base_prefix_edge_cases(): void
    {
        $this->assertSame('/connexion', $this->make('//connexion')->path());
        $this->assertSame('/souk-sfax-x/connexion', $this->make('/souk-sfax-x/connexion')->path());
        $this->assertSame('/produits', $this->make('/souk-sfax//produits')->path());
    }
}
