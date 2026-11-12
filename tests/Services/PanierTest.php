<?php
declare(strict_types=1);

namespace Tests\Services;

use App\Core\HttpException;
use App\Services\Panier;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures;

final class PanierTest extends TestCase
{
    private Panier $panier;
    private int $cat;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->panier = new Panier();
        $this->cat = Fixtures::categorie();
    }

    private function statut(callable $fn): int
    {
        try {
            $fn();
        } catch (HttpException $e) {
            return $e->getStatus();
        }
        return 200;
    }

    public function test_add_computes_lines_and_total_with_promo_price(): void
    {
        $a = Fixtures::produit($this->cat, ['prix' => 20.5]);
        $b = Fixtures::produit($this->cat, ['prix' => 100, 'prix_promo' => 75, 'en_promotion' => 1]);
        $this->panier->ajouter($a, 2);
        $this->panier->ajouter($b, 1);

        $c = $this->panier->contenu();
        $this->assertCount(2, $c['lignes']);
        $this->assertSame(3, $c['nb_articles']);
        $this->assertEqualsWithDelta(41.0, $c['lignes'][0]['montant'], 0.0001);
        $this->assertEqualsWithDelta(75.0, $c['lignes'][1]['prix_unitaire'], 0.0001);
        $this->assertEqualsWithDelta(116.0, $c['total'], 0.0001);
    }

    public function test_adding_same_product_accumulates_and_respects_stock(): void
    {
        $id = Fixtures::produit($this->cat, ['quantite_stock' => 3]);
        $this->panier->ajouter($id, 2);
        $this->assertSame(409, $this->statut(fn () => $this->panier->ajouter($id, 2)));
        $this->assertSame([$id => 2], $this->panier->items()); // inchangé
        $this->panier->ajouter($id, 1);
        $this->assertSame([$id => 3], $this->panier->items());
    }

    public function test_unavailable_out_of_stock_and_unknown_products_are_refused(): void
    {
        $cache = Fixtures::produit($this->cat, ['disponible' => 0]);
        $vide = Fixtures::produit($this->cat, ['quantite_stock' => 0]);
        $this->assertSame(409, $this->statut(fn () => $this->panier->ajouter($cache, 1)));
        $this->assertSame(409, $this->statut(fn () => $this->panier->ajouter($vide, 1)));
        $this->assertSame(404, $this->statut(fn () => $this->panier->ajouter(999999, 1)));
        $this->assertSame([], $this->panier->items());
    }

    public function test_invalid_quantities_are_422(): void
    {
        $id = Fixtures::produit($this->cat);
        $this->assertSame(422, $this->statut(fn () => $this->panier->ajouter($id, 0)));
        $this->assertSame(422, $this->statut(fn () => $this->panier->ajouter($id, -3)));
        $this->panier->ajouter($id, 1);
        $this->assertSame(422, $this->statut(fn () => $this->panier->modifier($id, 0)));
    }

    public function test_modify_and_remove(): void
    {
        $id = Fixtures::produit($this->cat, ['quantite_stock' => 5]);
        $this->panier->ajouter($id, 1);
        $this->panier->modifier($id, 5);
        $this->assertSame(5, $this->panier->items()[$id]);
        $this->assertSame(409, $this->statut(fn () => $this->panier->modifier($id, 6)));
        $this->panier->retirer($id);
        $this->assertSame([], $this->panier->items());
        $this->assertSame(404, $this->statut(fn () => $this->panier->retirer($id)));
        $this->assertSame(404, $this->statut(fn () => $this->panier->modifier($id, 1)));
    }

    public function test_content_drops_products_that_became_unavailable(): void
    {
        $id = Fixtures::produit($this->cat);
        $this->panier->ajouter($id, 1);
        \App\Core\Database::get()->prepare('UPDATE produits SET disponible = 0 WHERE id = ?')->execute([$id]);
        $c = $this->panier->contenu();
        $this->assertSame([], $c['lignes']);
        $this->assertSame(['retires' => ['Produit test']], array_intersect_key($c, ['retires' => 1]));
        $this->assertSame([], $this->panier->items());
    }

    public function test_content_caps_quantity_to_current_stock(): void
    {
        $id = Fixtures::produit($this->cat, ['quantite_stock' => 5]);
        $this->panier->ajouter($id, 4);
        \App\Core\Database::get()->prepare('UPDATE produits SET quantite_stock = 2 WHERE id = ?')->execute([$id]);
        $c = $this->panier->contenu();
        $this->assertSame(4, $c['lignes'][0]['quantite']);   // on ne modifie pas en silence…
        $this->assertTrue($c['lignes'][0]['stock_insuffisant']); // …mais on le signale
    }
}
