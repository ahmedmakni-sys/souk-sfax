<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Categorie;

/**
 * API REST des catégories.
 *   GET    /api/categories        → liste (public)
 *   POST   /api/categories        → création (admin)        201
 *   PUT    /api/categories/{id}   → modification (admin)    200
 *   DELETE /api/categories/{id}   → suppression (admin)     204 | 409 si elle contient des produits
 */
final class CategorieApi extends Controller
{
    private const REGLES = [
        'code'        => ['required', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
        'nom'         => 'required|max:100',
        'description' => 'max:2000',
    ];

    public function index(): void
    {
        $this->json(['data' => array_map([self::class, 'present'], Categorie::allWithCount())]);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $data = $this->request->all();
        $this->validate($data, self::REGLES);
        $this->codeLibre((string) $data['code']);

        $id = Categorie::create($data);
        $this->json(['data' => self::present(Categorie::find($id) + ['nb_produits' => 0])], 201);
    }

    public function update(string $id): void
    {
        $this->requireAdmin();
        $categorie = $this->trouver((int) $id);
        $data = $this->request->all();
        $this->validate($data, self::REGLES);
        $this->codeLibre((string) $data['code'], (int) $categorie['id']);

        Categorie::update((int) $id, $data);
        $this->json(['data' => self::present(Categorie::find((int) $id) + ['nb_produits' => Categorie::countProduits((int) $id)])]);
    }

    public function destroy(string $id): void
    {
        $this->requireAdmin();
        $this->trouver((int) $id);
        $nb = Categorie::countProduits((int) $id);
        if ($nb > 0) {
            throw new HttpException(409, "Impossible de supprimer : cette catégorie contient {$nb} produit(s). Déplacez-les ou supprimez-les d'abord.");
        }
        Categorie::delete((int) $id);
        $this->json(null, 204);
    }

    private function trouver(int $id): array
    {
        return Categorie::find($id) ?? throw new HttpException(404, 'Catégorie introuvable.');
    }

    private function codeLibre(string $code, ?int $saufId = null): void
    {
        $existante = Categorie::findByCode($code);
        if ($existante !== null && (int) $existante['id'] !== $saufId) {
            throw new HttpException(409, 'Ce code est déjà utilisé.', ['code' => 'Ce code est déjà utilisé.']);
        }
    }

    public static function present(array $c): array
    {
        return [
            'id'          => (int) $c['id'],
            'code'        => $c['code'],
            'nom'         => $c['nom'],
            'description' => $c['description'],
            'nb_produits' => (int) ($c['nb_produits'] ?? 0),
        ];
    }
}
