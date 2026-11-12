<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Validator;
use App\Models\Categorie;
use App\Models\Produit;
use App\Services\UploadService;

/**
 * API REST des produits.
 *   GET    /api/produits?categorie=&q=&min=&max=&promo=1&tri=&page=   (public ; tous=1 réservé à l'admin)
 *   GET    /api/produits/{id}
 *   POST   /api/produits              multipart (champs + photo)      admin → 201
 *   PUT    /api/produits/{id}         JSON (champs)                   admin → 200
 *   POST   /api/produits/{id}/photo   multipart (photo)               admin → 200
 *   DELETE /api/produits/{id}                                         admin → 204 | 409 si commandé
 *
 * PHP ne lit pas les fichiers envoyés en PUT : la photo a donc sa propre route POST.
 */
final class ProduitApi extends Controller
{
    public function index(): void
    {
        $tous = self::bool($this->request->query('tous')) && Auth::admin() !== null;
        $filtres = [];
        foreach (['categorie', 'q', 'min', 'max', 'promo', 'tri'] as $cle) {
            $filtres[$cle] = $this->request->queryString($cle);
        }
        foreach (['min', 'max'] as $cle) {
            if ($filtres[$cle] !== '' && (!is_numeric($filtres[$cle]) || (float) $filtres[$cle] < 0)) {
                throw new HttpException(400, 'Le prix doit être un nombre positif.');
            }
        }
        $filtres['promo'] = self::bool($filtres['promo']);

        $page = max(1, (int) $this->request->queryString('page'));
        $parPage = (int) ($this->request->queryString('par_page') ?: 12);
        $resultat = Produit::search($filtres, $page, $parPage, $tous);
        $parPage = max(1, min(48, $parPage));

        $this->json([
            'data' => array_map([Produit::class, 'present'], $resultat['data']),
            'meta' => [
                'page'     => $page,
                'par_page' => $parPage,
                'total'    => $resultat['total'],
                'pages'    => (int) max(1, ceil($resultat['total'] / $parPage)),
            ],
        ]);
    }

    public function show(string $id): void
    {
        $produit = Produit::findDetail((int) $id, Auth::admin() !== null)
            ?? throw new HttpException(404, 'Produit introuvable.');
        $this->json(['data' => Produit::present($produit)]);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $data = $this->donneesValides($this->request->all());

        $photo = $this->request->file('photo');
        $data['photo'] = $photo ? UploadService::pourProduits()->enregistrerImage($photo) : null;

        $id = Produit::create($data);
        $this->json(['data' => Produit::present(Produit::findDetail($id, true))], 201);
    }

    public function update(string $id): void
    {
        $this->requireAdmin();
        $produit = $this->trouver((int) $id);
        $data = $this->donneesValides($this->request->all(), (int) $produit['id']);

        Produit::update((int) $id, $data);
        $this->json(['data' => Produit::present(Produit::findDetail((int) $id, true))]);
    }

    public function photo(string $id): void
    {
        $this->requireAdmin();
        $produit = $this->trouver((int) $id);
        $fichier = $this->request->file('photo')
            ?? throw new HttpException(422, 'Choisissez une image.', ['photo' => 'Choisissez une image.']);

        $uploads = UploadService::pourProduits();
        $nom = $uploads->enregistrerImage($fichier);
        Produit::setPhoto((int) $id, $nom);
        $uploads->supprimer($produit['photo']); // l'ancienne image n'est plus utilisée

        $this->json(['data' => Produit::present(Produit::findDetail((int) $id, true))]);
    }

    public function destroy(string $id): void
    {
        $this->requireAdmin();
        $produit = $this->trouver((int) $id);
        if (Produit::isReferenced((int) $id)) {
            throw new HttpException(409, 'Ce produit figure dans des commandes : rendez-le indisponible au lieu de le supprimer.');
        }
        Produit::delete((int) $id);
        UploadService::pourProduits()->supprimer($produit['photo']);
        $this->json(null, 204);
    }

    private function trouver(int $id): array
    {
        return Produit::find($id) ?? throw new HttpException(404, 'Produit introuvable.');
    }

    /** Valide les champs d'un produit et renvoie des données propres (booléens convertis). */
    private function donneesValides(array $data, ?int $saufId = null): array
    {
        $data['en_promotion'] = self::bool($data['en_promotion'] ?? false);
        $data['disponible'] = self::bool($data['disponible'] ?? false);

        $regles = [
            'reference'      => ['required', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/'],
            'designation'    => 'required|max:150',
            'description'    => 'max:5000',
            'prix'           => 'required|numeric|min:0.001|max:99999',
            'quantite_stock' => 'required|integer|min:0|max:1000000',
            'categorie_id'   => 'required|integer',
        ];
        if ($data['en_promotion']) {
            $regles['prix_promo'] = 'required|numeric|min:0.001|max:99999';
        }
        $v = Validator::make($data, $regles);
        $erreurs = $v->errors();

        if ($data['en_promotion'] && !isset($erreurs['prix_promo']) && !isset($erreurs['prix']) && is_numeric($data['prix_promo'] ?? null)
            && is_numeric($data['prix'] ?? null) && round((float) $data['prix_promo'], 3) >= round((float) $data['prix'], 3)) {
            // comparaison après arrondi aux millimes, comme MySQL stocke DECIMAL(10,3)
            $erreurs['prix_promo'] = 'Le prix promo doit être inférieur au prix normal.';
        }
        if (!isset($erreurs['categorie_id']) && Categorie::find((int) $data['categorie_id']) === null) {
            $erreurs['categorie_id'] = 'Catégorie inconnue.';
        }
        if ($erreurs !== []) {
            throw new HttpException(422, 'Les données envoyées sont invalides.', $erreurs);
        }

        $existant = Produit::findByReference((string) $data['reference']);
        if ($existant !== null && (int) $existant['id'] !== $saufId) {
            throw new HttpException(409, 'Cette référence est déjà utilisée.', ['reference' => 'Cette référence est déjà utilisée.']);
        }
        return $data;
    }
}
