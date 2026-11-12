<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Commande;

/** Suivi des commandes (pages) : contenu chargé et actions envoyées via l'API /api/admin/commandes. */
final class CommandeController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->render('admin/commandes', ['titre' => 'Commandes', 'scripts' => ['admin-commandes.js']], 'layouts/admin');
    }

    public function show(string $id): void
    {
        $this->requireAdmin();
        $commande = Commande::find((int) $id) ?? throw new HttpException(404, 'Commande introuvable.');
        $this->render('admin/commande', [
            'titre'   => 'Commande ' . Commande::numero($commande),
            'id'      => (int) $id,
            'scripts' => ['admin-commande.js'],
        ], 'layouts/admin');
    }
}
