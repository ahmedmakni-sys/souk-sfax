<?php
declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function test_safe_redirect_keeps_local_paths(): void
    {
        $this->assertSame('/panier', safe_redirect('/panier'));
        $this->assertSame('/produits?q=tajine', safe_redirect('/produits?q=tajine'));
    }

    public function test_safe_redirect_rejects_external(): void
    {
        foreach (['//evil.com', 'https://evil.com', 'javascript:alert(1)', '/\\evil.com', '', null] as $bad) {
            $this->assertSame('/', safe_redirect($bad), var_export($bad, true));
        }
        $this->assertSame('/admin', safe_redirect('http://x', '/admin'));
    }

    public function test_safe_redirect_rejects_control_chars_and_arrays(): void
    {
        $this->assertSame('/', safe_redirect("/\t/evil.com"));
        $this->assertSame('/', safe_redirect("/a\r\nX-Injected: 1"));
        $this->assertSame('/', safe_redirect(['/panier']));
    }

    public function test_e_escapes_quotes_and_tags(): void
    {
        $this->assertSame('&lt;script&gt;&quot;x&quot; &#039;y&#039;', e('<script>"x" \'y\''));
        $this->assertSame('', e(null));
    }

    public function test_prix_formats_dinars(): void
    {
        $this->assertSame('45,500 DT', prix('45.5'));
        $this->assertSame('1 250,000 DT', prix(1250));
    }

    public function test_url_uses_base_url(): void
    {
        \App\Core\Config::load(['app' => ['base_url' => '/souk-sfax']]);
        try {
            $this->assertSame('/souk-sfax/connexion', url('/connexion'));
            $this->assertSame('/souk-sfax/assets/css/app.css', asset('css/app.css'));
        } finally {
            // remet la configuration de test
            $cfg = require __DIR__ . '/../config/config.php';
            $cfg['db']['name'] = 'souk_sfax_test';
            $cfg['app']['base_url'] = '';
            \App\Core\Config::load($cfg);
        }
    }
}
