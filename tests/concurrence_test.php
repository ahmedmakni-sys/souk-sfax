<?php
declare(strict_types=1);

/*
 * Test de concurrence : plusieurs administrateurs annulent les MÊMES commandes au même instant.
 * Le stock ne doit être restitué qu'une seule fois par commande.
 * Nécessite un serveur qui traite plusieurs requêtes en parallèle (Apache/XAMPP, pas `php -S`).
 *
 *   php tests/concurrence_test.php http://localhost/souk-sfax
 */
require __DIR__ . '/api_test_client.php';

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8080/souk-sfax', '/');
$admins = [];
for ($i = 0; $i < 6; $i++) {
    $a = new Client($base);
    $a->login('/admin/connexion', 'admin@souksfax.tn', 'Admin@2026');
    $admins[] = $a;
}
$client = new Client($base);
$client->login('/connexion', 'client@souksfax.tn', 'Client@2026');

$stockAvant = $client->req('GET', '/api/produits/9')['json']['data']['quantite_stock'];
$ids = [];
for ($i = 0; $i < 10; $i++) {
    $client->req('POST', '/api/panier/items', ['produit_id' => 9, 'quantite' => 1]);
    $ids[] = $client->req('POST', '/api/commandes', ['adresse' => '1 rue Test', 'ville' => 'Sfax', 'telephone' => '+216 22 000 000'])['json']['data']['id'];
}

$ok = 0;
foreach ($ids as $id) {
    $mh = curl_multi_init();
    $handles = [];
    foreach ($admins as $a) {
        $h = $a->handle('PATCH', "/api/admin/commandes/{$id}/statut", ['statut' => 'annulee']);
        curl_multi_add_handle($mh, $h);
        $handles[] = $h;
    }
    do { curl_multi_exec($mh, $running); curl_multi_select($mh); } while ($running > 0);
    foreach ($handles as $h) {
        $ok += (int) (curl_getinfo($h, CURLINFO_RESPONSE_CODE) === 200);
        curl_multi_remove_handle($mh, $h);
    }
}
$stockApres = $client->req('GET', '/api/produits/9')['json']['data']['quantite_stock'];
$echecs = 0;
foreach ([['annulations acceptées (1 par commande)', 10, $ok], ['stock restitué une seule fois', $stockAvant, $stockApres]] as [$label, $attendu, $obtenu]) {
    $bon = $attendu === $obtenu;
    $echecs += $bon ? 0 : 1;
    echo ($bon ? '  ok   ' : '  FAIL ') . "{$label} (attendu {$attendu}, obtenu {$obtenu})\n";
}
echo "\nRésultat : " . (2 - $echecs) . " ok, {$echecs} échec(s)\n";
exit($echecs === 0 ? 0 : 1);
