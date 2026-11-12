<?php
declare(strict_types=1);

/*
 * =====================================================================
 *  Test de l'API REST de bout en bout (vrais appels HTTP avec curl).
 *
 *  Usage :  php tests/api_test.php http://localhost/souk-sfax
 *           php tests/api_test.php http://127.0.0.1:8000
 *
 *  ⚠ Modifie la base (crée/supprime des données, passe une commande).
 *    Rechargez schema.sql + seed.sql avant la démo.
 * =====================================================================
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$pass = 0;
$fail = 0;

final class Client
{
    private string $jar;
    public ?string $csrf = null;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'jar');
    }

    /** @return array{status:int, json:mixed, body:string, headers:string} */
    public function req(string $method, string $path, mixed $body = null, bool $multipart = false, bool $csrf = true): array
    {
        $ch = curl_init($this->base . $path);
        $headers = ['Accept: application/json'];
        if ($csrf && $method !== 'GET' && $this->csrf) {
            $headers[] = 'X-CSRF-Token: ' . $this->csrf;
        }
        if ($body !== null) {
            if ($multipart) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            } else {
                $headers[] = 'Content-Type: application/json';
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
            }
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
        ]);
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        unset($ch);
        $bodyText = substr($raw, $hsize);
        return ['status' => $status, 'json' => json_decode($bodyText, true), 'body' => $bodyText, 'headers' => substr($raw, 0, $hsize)];
    }

    /** Charge une page HTML pour récupérer le jeton CSRF (balise <meta name="csrf-token">). */
    public function token(string $page = '/'): void
    {
        $r = $this->req('GET', $page);
        preg_match('/name="csrf-token" content="([a-f0-9]{64})"/', $r['body'], $m);
        $this->csrf = $m[1] ?? null;
    }

    /** Connexion par le formulaire HTML (client ou admin). */
    public function login(string $page, string $email, string $password): int
    {
        $this->token($page);
        $ch = curl_init($this->base . $page);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['_csrf' => $this->csrf, 'email' => $email, 'mot_de_passe' => $password]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
        ]);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        unset($ch); // depuis PHP 8, le fichier de cookies n'est écrit qu'à la destruction du handle
        $this->token('/'); // le jeton reste le même, mais on le relit après régénération de session
        return $status;
    }
}

function check(string $label, mixed $expected, mixed $actual): void
{
    global $pass, $fail;
    if ($expected === $actual) {
        $pass++;
        echo "  ok   {$label}\n";
    } else {
        $fail++;
        echo "  FAIL {$label}\n       attendu : " . var_export($expected, true) . "\n       obtenu  : " . var_export($actual, true) . "\n";
    }
}

function png(): CURLFile
{
    $im = imagecreatetruecolor(60, 60);
    imagefill($im, 0, 0, imagecolorallocate($im, 181, 83, 46));
    $file = sys_get_temp_dir() . '/souk-test-' . bin2hex(random_bytes(3)) . '.png';
    imagepng($im, $file);
    return new CURLFile($file, 'image/png', 'photo.png');
}

$u = bin2hex(random_bytes(3));

// =====================================================================
echo "Catégories (public)\n";
$visiteur = new Client($base);
$visiteur->token();
$r = $visiteur->req('GET', '/api/categories');
check('GET /api/categories → 200', 200, $r['status']);
check('5 catégories ou plus', true, count($r['json']['data'] ?? []) >= 5);
check('nb_produits est un entier', true, is_int($r['json']['data'][0]['nb_produits'] ?? null));

echo "Accès admin refusé aux visiteurs\n";
check('POST /api/categories sans admin → 401', 401, $visiteur->req('POST', '/api/categories', ['code' => 'X', 'nom' => 'X'])['status']);
check('DELETE /api/produits/1 sans admin → 401', 401, $visiteur->req('DELETE', '/api/produits/1')['status']);
check('POST sans jeton CSRF → 403', 403, $visiteur->req('POST', '/api/categories', ['code' => 'X'], false, false)['status']);
$client = new Client($base);
check('connexion client → 302', 302, $client->login('/connexion', 'client@souksfax.tn', 'Client@2026'));
check('un client n\'est pas admin → 401', 401, $client->req('POST', '/api/categories', ['code' => 'X', 'nom' => 'X'])['status']);

echo "Catégories (admin)\n";
$admin = new Client($base);
check('connexion admin → 302', 302, $admin->login('/admin/connexion', 'admin@souksfax.tn', 'Admin@2026'));
$r = $admin->req('POST', '/api/categories', ['code' => '', 'nom' => '']);
check('création vide → 422', 422, $r['status']);
check('  … avec un message par champ', ['code', 'nom'], array_keys($r['json']['details'] ?? []));
$r = $admin->req('POST', '/api/categories', ['code' => 'pot', 'nom' => 'Doublon']);
check('code déjà utilisé (casse différente) → 409', 409, $r['status']);
$r = $admin->req('POST', '/api/categories', ['code' => "t{$u}", 'nom' => 'Bijoux berbères', 'description' => 'Argent de Djerba']);
check('création → 201', 201, $r['status']);
$catId = $r['json']['data']['id'] ?? 0;
check('  … code mis en majuscules', strtoupper("t{$u}"), $r['json']['data']['code'] ?? null);
$r = $admin->req('PUT', "/api/categories/{$catId}", ['code' => "t{$u}", 'nom' => 'Bijoux & argenterie', 'description' => '']);
check('modification → 200', 200, $r['status']);
check('  … nom modifié', 'Bijoux & argenterie', $r['json']['data']['nom'] ?? null);
check('modifier une catégorie inexistante → 404', 404, $admin->req('PUT', '/api/categories/999999', ['code' => 'ZZZ', 'nom' => 'x'])['status']);
check('supprimer une catégorie avec produits → 409', 409, $admin->req('DELETE', '/api/categories/1')['status']);
check('id non numérique → 404', 404, $admin->req('DELETE', '/api/categories/abc')['status']);

echo "Produits (public)\n";
$r = $visiteur->req('GET', '/api/produits');
check('GET /api/produits → 200', 200, $r['status']);
check('meta.total = 20 produits disponibles (seed)', true, ($r['json']['meta']['total'] ?? 0) >= 20);
check('12 par page par défaut', 12, count($r['json']['data'] ?? []));
check('prix est un nombre', true, is_float($r['json']['data'][0]['prix'] ?? null));
$r = $visiteur->req('GET', '/api/produits?promo=1&par_page=48');
check('promo=1 → seulement des promotions', true, $r['json']['data'] !== [] && !in_array(false, array_column($r['json']['data'], 'en_promotion'), true));
$r = $visiteur->req('GET', '/api/produits?q=harissa');
check('recherche « harissa » → 1 résultat', 1, $r['json']['meta']['total'] ?? null);
$r = $visiteur->req('GET', '/api/produits?min=100&max=200&par_page=48');
$prixOk = array_filter($r['json']['data'] ?? [], fn ($p) => $p['prix_effectif'] >= 100 && $p['prix_effectif'] <= 200);
check('fourchette 100–200 DT respectée', count($r['json']['data'] ?? []), count($prixOk));
check('min négatif → 400', 400, $visiteur->req('GET', '/api/produits?min=-5')['status']);
check('min non numérique → 400', 400, $visiteur->req('GET', '/api/produits?min=abc')['status']);
$r = $visiteur->req('GET', '/api/produits?tous=1&par_page=48');
check('tous=1 ignoré pour un visiteur (MOD-004 masqué)', false, in_array('MOD-004', array_column($r['json']['data'] ?? [], 'reference'), true));
check('produit indisponible (17) → 404 pour un visiteur', 404, $visiteur->req('GET', '/api/produits/17')['status']);
check('produit 1 → 200', 200, $visiteur->req('GET', '/api/produits/1')['status']);
check('produit inexistant → 404', 404, $visiteur->req('GET', '/api/produits/999999')['status']);

echo "Produits (admin)\n";
$r = $admin->req('GET', '/api/produits?tous=1&q=MOD-004');
check('admin voit les produits masqués', 1, $r['json']['meta']['total'] ?? null);
$base_p = ['reference' => "TST-{$u}", 'designation' => 'Bracelet en argent', 'description' => 'Fait main', 'categorie_id' => (string) $catId,
    'prix' => '85.500', 'quantite_stock' => '4', 'disponible' => '1', 'en_promotion' => '1', 'prix_promo' => '90'];
$r = $admin->req('POST', '/api/produits', $base_p, true);
check('prix promo ≥ prix → 422', 422, $r['status']);
check('  … message sur prix_promo', true, isset($r['json']['details']['prix_promo']));
$r = $admin->req('POST', '/api/produits', ['reference' => 'POT-001'] + $base_p, true);
check('référence déjà utilisée → 409 (après validation)', 422, $r['status']); // prix_promo invalide d'abord
$r = $admin->req('POST', '/api/produits', ['reference' => 'POT-001', 'prix_promo' => '70'] + $base_p, true);
check('référence déjà utilisée → 409', 409, $r['status']);
$r = $admin->req('POST', '/api/produits', ['categorie_id' => '999999', 'prix_promo' => '70'] + $base_p, true);
check('catégorie inconnue → 422', 422, $r['status']);
$faux = sys_get_temp_dir() . '/shell.jpg';
file_put_contents($faux, '<?php echo "pirate"; ?>');
$r = $admin->req('POST', '/api/produits', ['prix_promo' => '70', 'photo' => new CURLFile($faux, 'image/jpeg', 'shell.jpg')] + $base_p, true);
check('PHP déguisé en .jpg → 422', 422, $r['status']);
$r = $admin->req('POST', '/api/produits', ['prix_promo' => '70', 'photo' => png()] + $base_p, true);
check('création avec photo → 201', 201, $r['status']);
$p = $r['json']['data'] ?? [];
$pid = $p['id'] ?? 0;
check('  … prix effectif = prix promo', 70.0, $p['prix_effectif'] ?? null);
check('  … remise calculée', 18, $p['remise'] ?? null);
check('  … photo enregistrée sous un nom aléatoire', 1, preg_match('/^[a-f0-9]{32}\.png$/', (string) ($p['photo'] ?? '')));
// photo_url contient déjà le sous-dossier (/souk-sfax/uploads/…) : on le retire pour req()
$cheminPhoto = fn (string $url): string => substr((string) parse_url($url, PHP_URL_PATH), strlen((string) parse_url($base, PHP_URL_PATH)));
$photo = $visiteur->req('GET', $cheminPhoto((string) ($p['photo_url'] ?? '/x')));
check('  … photo accessible', 200, $photo['status']);
$maj = ['reference' => "TST-{$u}", 'designation' => 'Bracelet berbère', 'description' => '', 'categorie_id' => $catId,
    'prix' => 85.5, 'quantite_stock' => 0, 'disponible' => true, 'en_promotion' => false, 'prix_promo' => null];
$r = $admin->req('PUT', "/api/produits/{$pid}", $maj);
check('modification JSON → 200', 200, $r['status']);
check('  … plus en promotion', [false, true], [$r['json']['data']['en_promotion'] ?? null, array_key_exists('prix_promo', $r['json']['data'] ?? []) && $r['json']['data']['prix_promo'] === null]);
$r = $admin->req('POST', "/api/produits/{$pid}/photo", ['photo' => png()], true);
check('nouvelle photo → 200', 200, $r['status']);
check('  … l\'ancienne photo est supprimée', 404, $visiteur->req('GET', $cheminPhoto((string) $p['photo_url']))['status']);
check('photo manquante → 422', 422, $admin->req('POST', "/api/produits/{$pid}/photo", ['x' => '1'], true)['status']);
check('supprimer un produit commandé → 409', 409, $admin->req('DELETE', '/api/produits/1')['status']);
check('supprimer le produit de test → 204', 204, $admin->req('DELETE', "/api/produits/{$pid}")['status']);
check('  … il n\'existe plus', 404, $admin->req('GET', "/api/produits/{$pid}")['status']);
check('supprimer la catégorie vide → 204', 204, $admin->req('DELETE', "/api/categories/{$catId}")['status']);

echo "Divers\n";
check('route API inconnue → 404 JSON', 'Page introuvable.', $visiteur->req('GET', '/api/inconnue')['json']['error'] ?? null);
check('méthode non autorisée → 405', 405, $visiteur->req('PATCH', '/api/categories')['status']);

if (is_file(__DIR__ . '/api_test_commandes.php')) {
    require __DIR__ . '/api_test_commandes.php';
}

echo "\nRésultat : {$pass} ok, {$fail} échec(s)\n";
exit($fail === 0 ? 0 : 1);
