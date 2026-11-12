<?php
declare(strict_types=1);

namespace Tests\Models;

use App\Models\Categorie;
use App\Models\Produit;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures;

final class ProduitTest extends TestCase
{
    private int $cat;
    private array $ids = [];

    protected function setUp(): void
    {
        $this->cat = Fixtures::categorie();
        $this->ids['tajine']   = Fixtures::produit($this->cat, ['designation' => 'Tajine rouge', 'prix' => 40]);
        $this->ids['plat']     = Fixtures::produit($this->cat, ['designation' => 'Plat bleu', 'prix' => 100, 'prix_promo' => 30, 'en_promotion' => 1]);
        $this->ids['jarre']    = Fixtures::produit($this->cat, ['designation' => 'Grande jarre', 'prix' => 200, 'description' => 'Belle pièce de tajine']);
        $this->ids['cache']    = Fixtures::produit($this->cat, ['designation' => 'Tajine caché', 'prix' => 45, 'disponible' => 0]);
    }

    private function refs(array $result): array
    {
        $names = array_column($result['data'], 'designation');
        sort($names);
        return $names;
    }

    public function test_filter_by_category_hides_unavailable(): void
    {
        $r = Produit::search(['categorie' => $this->cat]);
        $this->assertSame(3, $r['total']);
        $this->assertSame(['Grande jarre', 'Plat bleu', 'Tajine rouge'], $this->refs($r));
    }

    public function test_admin_sees_unavailable_with_tous(): void
    {
        $this->assertSame(4, Produit::search(['categorie' => $this->cat], 1, 12, true)['total']);
    }

    public function test_keyword_searches_designation_and_description(): void
    {
        $r = Produit::search(['categorie' => $this->cat, 'q' => 'tajine']);
        $this->assertSame(['Grande jarre', 'Tajine rouge'], $this->refs($r));
    }

    public function test_price_range_uses_effective_price(): void
    {
        // le plat coûte 100 mais est en promo à 30 : il doit être dans [25, 50]
        $r = Produit::search(['categorie' => $this->cat, 'min' => 25, 'max' => 50]);
        $this->assertSame(['Plat bleu', 'Tajine rouge'], $this->refs($r));
    }

    public function test_promotions_only(): void
    {
        $r = Produit::search(['categorie' => $this->cat, 'promo' => 1]);
        $this->assertSame(['Plat bleu'], $this->refs($r));
        $this->assertEqualsWithDelta(30.0, (float) $r['data'][0]['prix_effectif'], 0.0001);
    }

    public function test_sort_and_pagination(): void
    {
        $r = Produit::search(['categorie' => $this->cat, 'tri' => 'prix_asc'], 1, 2);
        $this->assertSame(3, $r['total']);
        $this->assertSame(['Plat bleu', 'Tajine rouge'], array_column($r['data'], 'designation'));
        $r2 = Produit::search(['categorie' => $this->cat, 'tri' => 'prix_asc'], 2, 2);
        $this->assertSame(['Grande jarre'], array_column($r2['data'], 'designation'));
    }

    public function test_unknown_sort_falls_back_safely(): void
    {
        $r = Produit::search(['categorie' => $this->cat, 'tri' => 'prix; DROP TABLE produits']);
        $this->assertSame(3, $r['total']);
    }

    public function test_find_detail_includes_category_and_respects_availability(): void
    {
        $p = Produit::findDetail($this->ids['tajine']);
        $this->assertStringStartsWith('Catégorie', $p['categorie_nom']);
        $this->assertNull(Produit::findDetail($this->ids['cache']));
        $this->assertNotNull(Produit::findDetail($this->ids['cache'], true));
    }

    public function test_category_counts_and_crud(): void
    {
        $this->assertSame(4, Categorie::countProduits($this->cat));
        $id = Categorie::create(['code' => 'ZZ' . random_int(100, 999), 'nom' => 'Nouvelle', 'description' => '']);
        Categorie::update($id, ['code' => 'ZY' . random_int(100, 999), 'nom' => 'Renommée', 'description' => 'd']);
        $this->assertSame('Renommée', Categorie::find($id)['nom']);
        $row = array_values(array_filter(Categorie::allWithCount(), fn ($c) => (int) $c['id'] === $this->cat))[0];
        $this->assertSame(4, (int) $row['nb_produits']);
    }

    public function test_create_update_and_referenced(): void
    {
        $id = Produit::create([
            'reference' => 'NEW-' . random_int(1000, 9999), 'designation' => 'Nouveau', 'description' => null,
            'prix' => 12.5, 'prix_promo' => null, 'en_promotion' => 0, 'quantite_stock' => 3, 'disponible' => 1,
            'categorie_id' => $this->cat,
        ]);
        Produit::update($id, ['designation' => 'Modifié', 'prix' => 15, 'prix_promo' => 10, 'en_promotion' => 1] + Produit::find($id));
        $p = Produit::find($id);
        $this->assertSame('Modifié', $p['designation']);
        $this->assertEqualsWithDelta(10.0, Produit::prixEffectif($p), 0.0001);
        $this->assertFalse(Produit::isReferenced($id));
        $this->assertTrue(Produit::isReferenced(1)); // POT-001 est dans la commande de démonstration n°1
    }
}
