<?php
declare(strict_types=1);

/*
 * Suite de tests/api_test.php : panier, commandes, suivi par l'admin, e-mail.
 * Variable d'environnement facultative SMTP_LOG = fichier où un serveur SMTP de test
 * écrit les e-mails reçus (ex. python3 -m aiosmtpd -n -l 127.0.0.1:2526 -c aiosmtpd.handlers.Debugging).
 */

/** @var Client $admin @var Client $visiteur */

echo "Panier (visiteur)\n";
$acheteur = new Client($base);
$acheteur->token('/panier');
$r = $acheteur->req('GET', '/api/panier');
check('panier vide au départ', [0, 0.0], [$r['json']['data']['nb_articles'] ?? null, $r['json']['data']['total'] ?? null]);
$stockAvant = $visiteur->req('GET', '/api/produits/4')['json']['data']['quantite_stock'];
$r = $acheteur->req('POST', '/api/panier/items', ['produit_id' => 4, 'quantite' => 2]);
check('ajout service à thé ×2 → 200', 200, $r['status']);
check('  … prix promo utilisé (2 × 99)', 198.0, $r['json']['data']['total'] ?? null);
$r = $acheteur->req('POST', '/api/panier/items', ['produit_id' => 9]);
check('ajout sans quantité → 1 par défaut', 3, $r['json']['data']['nb_articles'] ?? null);
check('ajout au-delà du stock (miroir, 3 en stock) → 409', 409, $acheteur->req('POST', '/api/panier/items', ['produit_id' => 21, 'quantite' => 4])['status']);
check('produit masqué (17) → 409', 409, $acheteur->req('POST', '/api/panier/items', ['produit_id' => 17, 'quantite' => 1])['status']);
check('produit en rupture (8) → 409', 409, $acheteur->req('POST', '/api/panier/items', ['produit_id' => 8, 'quantite' => 1])['status']);
check('produit inconnu → 404', 404, $acheteur->req('POST', '/api/panier/items', ['produit_id' => 999999, 'quantite' => 1])['status']);
check('quantité 0 → 422', 422, $acheteur->req('POST', '/api/panier/items', ['produit_id' => 4, 'quantite' => 0])['status']);
check('quantité "abc" → 422', 422, $acheteur->req('POST', '/api/panier/items', ['produit_id' => 4, 'quantite' => 'abc'])['status']);
$r = $acheteur->req('PATCH', '/api/panier/items/9', ['quantite' => 3]);
check('PATCH quantité huile → 3', 3, $r['json']['data']['lignes'][1]['quantite'] ?? null);
check('  … montant de la ligne recalculé (3 × 24,5)', 73.5, $r['json']['data']['lignes'][1]['montant'] ?? null);
check('  … total recalculé', 271.5, $r['json']['data']['total'] ?? null);
check('PATCH quantité 0 → 422', 422, $acheteur->req('PATCH', '/api/panier/items/9', ['quantite' => 0])['status']);
check('PATCH produit absent du panier → 404', 404, $acheteur->req('PATCH', '/api/panier/items/1', ['quantite' => 1])['status']);
$r = $acheteur->req('DELETE', '/api/panier/items/9');
check('DELETE ligne → reste 1 ligne', 1, count($r['json']['data']['lignes'] ?? []));
check('commander sans être connecté → 401', 401, $acheteur->req('POST', '/api/commandes', ['adresse' => 'x', 'ville' => 'y', 'telephone' => '22222222'])['status']);
check('page de validation sans connexion → redirection', 302, $acheteur->req('GET', '/commande/confirmation')['status']);

echo "Connexion : le panier est conservé\n";
check('connexion client → 302', 302, $acheteur->login('/connexion', 'client@souksfax.tn', 'Client@2026'));
$r = $acheteur->req('GET', '/api/panier');
check('le panier du visiteur est toujours là', 2, $r['json']['data']['nb_articles'] ?? null);
check('page de validation → 200', 200, $acheteur->req('GET', '/commande/confirmation')['status']);

echo "Passer la commande\n";
$r = $acheteur->req('POST', '/api/commandes', ['adresse' => '', 'ville' => 'Sfax', 'telephone' => 'abc']);
check('champs invalides → 422', ['adresse', 'telephone'], array_keys($r['json']['details'] ?? []));
$r = $acheteur->req('POST', '/api/commandes', ['adresse' => '12 rue Habib Maazoun', 'ville' => 'Sfax', 'telephone' => '+216 22 345 678']);
check('commande → 201', 201, $r['status']);
$cmd = $r['json']['data'] ?? [];
$cmdId = $cmd['id'] ?? 0;
check('  … statut en attente', 'en_attente', $cmd['statut'] ?? null);
check('  … total = 198 DT', 198.0, $cmd['montant_total'] ?? null);
check('  … numéro lisible', 1, preg_match('/^CMD-\d{4}-\d{5}$/', (string) ($cmd['numero'] ?? '')));
check('  … le panier est vidé', 0, $acheteur->req('GET', '/api/panier')['json']['data']['nb_articles'] ?? null);
check('  … le stock a baissé de 2', $stockAvant - 2, $visiteur->req('GET', '/api/produits/4')['json']['data']['quantite_stock'] ?? null);
check('commander avec un panier vide → 422', 422, $acheteur->req('POST', '/api/commandes', ['adresse' => 'a', 'ville' => 'b', 'telephone' => '22222222'])['status']);
$r = $acheteur->req('GET', '/api/commandes');
check('GET /api/commandes : la nouvelle commande est en tête', $cmdId, $r['json']['data'][0]['id'] ?? null);
check('  … uniquement les commandes de ce client (3 seed + 1)', 4, count($r['json']['data'] ?? []));
check('GET /api/commandes/{id} → 200', 200, $acheteur->req('GET', "/api/commandes/{$cmdId}")['status']);
check('commande d\'un autre client (4) → 404', 404, $acheteur->req('GET', '/api/commandes/4')['status']);
check('page « mes commandes » → 200', 200, $acheteur->req('GET', "/mes-commandes/{$cmdId}?nouvelle=1")['status']);
check('page d\'une commande d\'un autre client → 404', 404, $acheteur->req('GET', '/mes-commandes/4')['status']);
check('un client ne peut pas changer un statut → 401', 401, $acheteur->req('PATCH', "/api/admin/commandes/{$cmdId}/statut", ['statut' => 'validee'])['status']);

echo "Conflit de stock au moment de commander\n";
$acheteur->req('POST', '/api/panier/items', ['produit_id' => 21, 'quantite' => 3]);
$miroir = $admin->req('GET', '/api/produits/21')['json']['data'];
$maj = ['reference' => $miroir['reference'], 'designation' => $miroir['designation'], 'description' => $miroir['description'],
    'categorie_id' => $miroir['categorie']['id'], 'prix' => $miroir['prix'], 'quantite_stock' => 1, 'disponible' => true, 'en_promotion' => false];
$admin->req('PUT', '/api/produits/21', $maj); // un autre client vient d'en acheter 2
$r = $acheteur->req('POST', '/api/commandes', ['adresse' => '12 rue Habib Maazoun', 'ville' => 'Sfax', 'telephone' => '+216 22 345 678']);
check('stock changé → 409', 409, $r['status']);
check('  … le produit en cause est listé', [['Miroir à cadre en zellige', 3, 1]], array_map(fn ($p) => [$p['designation'], $p['demande'], $p['disponible']], $r['json']['details']['produits'] ?? []));
check('  … le panier est conservé', 3, $acheteur->req('GET', '/api/panier')['json']['data']['nb_articles'] ?? null);
check('  … le panier signale la quantité trop élevée', true, $acheteur->req('GET', '/api/panier')['json']['data']['lignes'][0]['stock_insuffisant'] ?? null);
$admin->req('PUT', '/api/produits/21', ['quantite_stock' => 3] + $maj);
$acheteur->req('DELETE', '/api/panier');
$acheteur->req('POST', '/api/panier/items', ['produit_id' => 21, 'quantite' => 2]);
$acheteur->req('POST', '/api/panier/items', ['produit_id' => 1, 'quantite' => 1]);
$admin->req('PUT', '/api/produits/21', ['quantite_stock' => 0] + $maj); // épuisé entre-temps
$avant = count($acheteur->req('GET', '/api/commandes')['json']['data'] ?? []);
$r = $acheteur->req('POST', '/api/commandes', ['adresse' => '12 rue Habib Maazoun', 'ville' => 'Sfax', 'telephone' => '+216 22 345 678']);
check('produit épuisé (stock 0) entre panier et commande → 409', 409, $r['status']);
check('  … le produit épuisé est listé', ['Miroir à cadre en zellige'], array_column($r['json']['details']['produits'] ?? [], 'designation'));
check('  … aucune commande créée', $avant, count($acheteur->req('GET', '/api/commandes')['json']['data'] ?? []));
$admin->req('PUT', '/api/produits/21', ['quantite_stock' => 3, 'disponible' => false] + $maj); // masqué
$r = $acheteur->req('POST', '/api/commandes', ['adresse' => '12 rue Habib Maazoun', 'ville' => 'Sfax', 'telephone' => '+216 22 345 678']);
check('produit masqué entre panier et commande → 409', 409, $r['status']);
$admin->req('PUT', '/api/produits/21', ['quantite_stock' => 3] + $maj);
$acheteur->req('DELETE', '/api/panier');

echo "Suivi par l'administrateur\n";
$r = $admin->req('GET', '/api/admin/commandes?statut=en_attente');
check('liste des commandes en attente', true, in_array($cmdId, array_column($r['json']['data'] ?? [], 'id'), true));
check('  … compteurs par statut', 3, $r['json']['meta']['compteurs']['en_attente'] ?? null);
$r = $admin->req('GET', "/api/admin/commandes/{$cmdId}");
check('détail admin avec transitions possibles', ['validee', 'annulee'], $r['json']['data']['transitions'] ?? null);
check('  … client inclus', 'Amira', $r['json']['data']['client']['prenom'] ?? null);
check('valider sans date → 422', 422, $admin->req('PATCH', "/api/admin/commandes/{$cmdId}/statut", ['statut' => 'validee'])['status']);
check('valider avec une date passée → 422', 422, $admin->req('PATCH', "/api/admin/commandes/{$cmdId}/statut", ['statut' => 'validee', 'date_livraison_prevue' => '2020-01-01'])['status']);
check('passer directement à « livrée » → 422', 422, $admin->req('PATCH', "/api/admin/commandes/{$cmdId}/statut", ['statut' => 'livree'])['status']);
$date = date('Y-m-d', strtotime('+3 days'));
$r = $admin->req('PATCH', "/api/admin/commandes/{$cmdId}/statut", ['statut' => 'validee', 'date_livraison_prevue' => $date]);
check('valider avec date → 200', 200, $r['status']);
check('  … statut validée', 'validee', $r['json']['data']['statut'] ?? null);
check('  … date enregistrée', $date, $r['json']['data']['date_livraison_prevue'] ?? null);
$smtpLog = getenv('SMTP_LOG') ?: '';
check('  … e-mail envoyé (email_envoye)', true, $r['json']['email_envoye'] ?? null);
if ($smtpLog !== '' && file_exists($smtpLog)) {
    usleep(300000);
    // SMTP_LOG : un fichier, ou un dossier Maildir (un fichier par e-mail)
    $fichiers = is_dir($smtpLog) ? glob($smtpLog . '/{new,cur}/*', GLOB_BRACE) : [$smtpLog];
    $log = implode("\n", array_map('file_get_contents', $fichiers ?: []));
    check('  … le serveur SMTP a reçu l\'e-mail pour client@souksfax.tn', true, str_contains($log, 'client@souksfax.tn') && str_contains($log, "CMD-"));
}
$r = $admin->req('PATCH', "/api/admin/commandes/{$cmdId}/statut", ['statut' => 'expediee']);
check('expédiée → 200, pas d\'e-mail', [200, true], [$r['status'], array_key_exists('email_envoye', $r['json'] ?? []) && $r['json']['email_envoye'] === null]);
check('le client voit « Expédiée »', 'expediee', $acheteur->req('GET', "/api/commandes/{$cmdId}")['json']['data']['statut'] ?? null);
check('  … historique complet', ['en_attente', 'validee', 'expediee'], array_column($acheteur->req('GET', "/api/commandes/{$cmdId}")['json']['data']['historique'] ?? [], 'nouveau_statut'));
check('annuler une commande expédiée → 422', 422, $admin->req('PATCH', "/api/admin/commandes/{$cmdId}/statut", ['statut' => 'annulee'])['status']);
check('livrée → 200', 200, $admin->req('PATCH', "/api/admin/commandes/{$cmdId}/statut", ['statut' => 'livree'])['status']);

echo "Annulation : le stock est restitué\n";
$lanterne = $visiteur->req('GET', '/api/produits/18')['json']['data']['quantite_stock'];
$harissa = $visiteur->req('GET', '/api/produits/11')['json']['data']['quantite_stock'];
check('annuler la commande n°3 (seed) → 200', 200, $admin->req('PATCH', '/api/admin/commandes/3/statut', ['statut' => 'annulee'])['status']);
check('  … stock lanterne +1', $lanterne + 1, $visiteur->req('GET', '/api/produits/18')['json']['data']['quantite_stock'] ?? null);
check('  … stock harissa +3', $harissa + 3, $visiteur->req('GET', '/api/produits/11')['json']['data']['quantite_stock'] ?? null);
check('commande inexistante → 404', 404, $admin->req('PATCH', '/api/admin/commandes/999999/statut', ['statut' => 'annulee'])['status']);
check('pages admin des commandes → 200', [200, 200], [$admin->req('GET', '/admin/commandes')['status'], $admin->req('GET', "/admin/commandes/{$cmdId}")['status']]);
