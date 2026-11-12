<?php
declare(strict_types=1);

namespace Tests\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\Commande;
use App\Services\CommandeService;
use App\Services\MailerInterface;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures;

final class FakeMailer implements MailerInterface
{
    public array $envois = [];
    public function __construct(private bool $reussite = true) {}
    public function envoyerConfirmation(array $commande, array $client): bool
    {
        $this->envois[] = [$commande['id'], $client['email'], $commande['date_livraison_prevue']];
        return $this->reussite;
    }
}

final class CommandeServiceTest extends TestCase
{
    private int $cat;
    private int $client;
    private const LIVRAISON = ['adresse' => '3 rue des Potiers', 'ville' => 'Nabeul', 'telephone' => '+216 22 000 111'];

    protected function setUp(): void
    {
        $this->cat = Fixtures::categorie();
        $this->client = Fixtures::client();
    }

    private function statut(callable $fn): int
    {
        try { $fn(); } catch (HttpException $e) { return $e->getStatus(); }
        return 200;
    }

    public function test_passer_creates_order_with_snapshot_and_decrements_stock(): void
    {
        $a = Fixtures::produit($this->cat, ['designation' => 'Tajine', 'prix' => 45, 'quantite_stock' => 5]);
        $b = Fixtures::produit($this->cat, ['designation' => 'Plat', 'prix' => 100, 'prix_promo' => 80, 'en_promotion' => 1, 'quantite_stock' => 2]);

        $id = (new CommandeService(new FakeMailer()))->passer($this->client, [$a => 2, $b => 1], self::LIVRAISON);

        $c = Commande::withDetails($id);
        $this->assertSame('en_attente', $c['statut']);
        $this->assertEqualsWithDelta(170.0, (float) $c['montant_total'], 0.0001);
        $this->assertSame('Nabeul', $c['ville_livraison']);
        $this->assertCount(2, $c['lignes']);
        $this->assertEqualsWithDelta(80.0, (float) $c['lignes'][1]['prix_unitaire'], 0.0001); // prix promo figé
        $this->assertSame(3, Fixtures::stock($a));
        $this->assertSame(1, Fixtures::stock($b));
        $this->assertSame([[null, 'en_attente']], array_map(fn ($h) => [$h['ancien_statut'], $h['nouveau_statut']], $c['historique']));

        // le prix change ensuite : la commande garde l'ancien prix
        Database::get()->prepare('UPDATE produits SET prix = 999 WHERE id = ?')->execute([$a]);
        $this->assertEqualsWithDelta(45.0, (float) Commande::withDetails($id)['lignes'][0]['prix_unitaire'], 0.0001);
    }

    public function test_conflict_rolls_back_everything(): void
    {
        $a = Fixtures::produit($this->cat, ['quantite_stock' => 5]);
        $b = Fixtures::produit($this->cat, ['designation' => 'Presque épuisé', 'quantite_stock' => 1]);
        $avant = Commande::count();
        try {
            (new CommandeService(new FakeMailer()))->passer($this->client, [$a => 2, $b => 3], self::LIVRAISON);
            $this->fail('409 attendu');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatus());
            $this->assertSame('Presque épuisé', $e->getDetails()['produits'][0]['designation']);
            $this->assertSame(1, $e->getDetails()['produits'][0]['disponible']);
        }
        $this->assertSame($avant, Commande::count());
        $this->assertSame(5, Fixtures::stock($a));
        $this->assertFalse(Database::get()->inTransaction());
    }

    public function test_total_too_large_for_the_column_is_422_and_nothing_written(): void
    {
        $p = Fixtures::produit($this->cat, ['prix' => 99999, 'quantite_stock' => 500]);
        $avant = Commande::count();
        $this->assertSame(422, $this->statut(fn () => (new CommandeService(new FakeMailer()))->passer($this->client, [$p => 200], self::LIVRAISON)));
        $this->assertSame($avant, Commande::count());
        $this->assertSame(500, Fixtures::stock($p));
    }

    public function test_status_is_rechecked_under_lock(): void
    {
        // Simule un second admin plus rapide : la commande a déjà été annulée en base
        // entre la lecture et l'écriture → la deuxième annulation doit être refusée.
        [$id, $p] = $this->commande(5, 2);
        $service = new CommandeService(new FakeMailer());
        $service->changerStatut($id, 'annulee', 1, null);
        $this->assertSame(422, $this->statut(fn () => $service->changerStatut($id, 'annulee', 1, null)));
        $this->assertSame(5, Fixtures::stock($p));
    }

    public function test_empty_cart_is_422(): void
    {
        $this->assertSame(422, $this->statut(fn () => (new CommandeService(new FakeMailer()))->passer($this->client, [], self::LIVRAISON)));
    }

    private function commande(int $stock = 5, int $qte = 2): array
    {
        $p = Fixtures::produit($this->cat, ['quantite_stock' => $stock]);
        $id = (new CommandeService(new FakeMailer()))->passer($this->client, [$p => $qte], self::LIVRAISON);
        return [$id, $p];
    }

    public function test_validate_requires_future_date_and_sends_email(): void
    {
        [$id] = $this->commande();
        $mailer = new FakeMailer();
        $service = new CommandeService($mailer);
        $this->assertSame(422, $this->statut(fn () => $service->changerStatut($id, 'validee', 1, null)));
        $this->assertSame(422, $this->statut(fn () => $service->changerStatut($id, 'validee', 1, '2020-01-01')));
        $this->assertSame(422, $this->statut(fn () => $service->changerStatut($id, 'validee', 1, 'pas-une-date')));

        $date = date('Y-m-d', strtotime('+3 days'));
        $r = $service->changerStatut($id, 'validee', 1, $date);
        $this->assertTrue($r['email_envoye']);
        $this->assertSame('validee', $r['commande']['statut']);
        $this->assertSame($date, $r['commande']['date_livraison_prevue']);
        $this->assertCount(1, $mailer->envois);
        $this->assertSame($date, $mailer->envois[0][2]);
    }

    public function test_full_lifecycle_and_forbidden_transitions(): void
    {
        [$id] = $this->commande();
        $mailer = new FakeMailer();
        $s = new CommandeService($mailer);
        $this->assertSame(422, $this->statut(fn () => $s->changerStatut($id, 'livree', 1, null)));   // en_attente → livree interdit
        $s->changerStatut($id, 'validee', 1, date('Y-m-d'));
        $r = $s->changerStatut($id, 'expediee', 1, null);
        $this->assertNull($r['email_envoye']); // pas d'e-mail pour ce statut
        $s->changerStatut($id, 'livree', 1, null);
        $this->assertSame(422, $this->statut(fn () => $s->changerStatut($id, 'annulee', 1, null))); // trop tard
        $this->assertSame(422, $this->statut(fn () => $s->changerStatut($id, 'inconnu', 1, null)));
        $this->assertCount(1, $mailer->envois);
        $histo = array_column(Commande::withDetails($id)['historique'], 'nouveau_statut');
        $this->assertSame(['en_attente', 'validee', 'expediee', 'livree'], $histo);
    }

    public function test_cancel_restores_stock(): void
    {
        [$id, $p] = $this->commande(5, 2);
        $this->assertSame(3, Fixtures::stock($p));
        (new CommandeService(new FakeMailer()))->changerStatut($id, 'annulee', 1, null);
        $this->assertSame(5, Fixtures::stock($p));
    }

    public function test_mail_failure_keeps_status(): void
    {
        [$id] = $this->commande();
        $r = (new CommandeService(new FakeMailer(false)))->changerStatut($id, 'validee', 1, date('Y-m-d'));
        $this->assertFalse($r['email_envoye']);
        $this->assertSame('validee', Commande::find($id)['statut']);
    }

    public function test_unknown_order_is_404(): void
    {
        $this->assertSame(404, $this->statut(fn () => (new CommandeService(new FakeMailer()))->changerStatut(999999, 'validee', 1, date('Y-m-d'))));
    }

    public function test_client_orders_are_listed_newest_first(): void
    {
        [$a] = $this->commande();
        [$b] = $this->commande();
        $ids = array_map('intval', array_column(Commande::forClient($this->client), 'id'));
        $this->assertSame([$b, $a], $ids);
        $this->assertNull(Commande::findForClient($a, $this->client + 1000));
        $this->assertNotNull(Commande::findForClient($a, $this->client));
    }
}
