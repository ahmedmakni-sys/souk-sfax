<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Produit extends Model
{
    protected static string $table = 'produits';

    /** Prix réellement payé : prix promo si le produit est en promotion. (Expression SQL réutilisée.) */
    private const PRIX_EFFECTIF_SQL = '(CASE WHEN p.en_promotion = 1 THEN p.prix_promo ELSE p.prix END)';

    /** Tris autorisés : liste blanche, jamais de texte utilisateur dans ORDER BY. */
    private const TRIS = [
        'recent'    => 'p.created_at DESC, p.id DESC',
        'prix_asc'  => 'prix_effectif ASC, p.id ASC',
        'prix_desc' => 'prix_effectif DESC, p.id ASC',
        'nom'       => 'p.designation ASC, p.id ASC',
    ];

    private const SELECT = 'SELECT p.*, c.nom AS categorie_nom, c.code AS categorie_code, '
        . self::PRIX_EFFECTIF_SQL . ' AS prix_effectif
        FROM produits p JOIN categories c ON c.id = p.categorie_id';

    /**
     * Recherche du catalogue.
     * $f : categorie (id), q (mot-clé), min / max (sur le prix effectif), promo (1), tri.
     * $tous = true (admin) : inclut les produits non disponibles.
     * @return array{data: array, total: int}
     */
    public static function search(array $f, int $page = 1, int $perPage = 12, bool $tous = false): array
    {
        $where = [];
        $params = [];

        if (!$tous) {
            $where[] = 'p.disponible = 1';
        }
        if (!empty($f['categorie']) && (int) $f['categorie'] > 0) {
            $where[] = 'p.categorie_id = :categorie';
            $params['categorie'] = (int) $f['categorie'];
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            // % et _ sont des jokers de LIKE : on les échappe pour chercher le texte tel quel
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(p.designation LIKE :q1 OR p.description LIKE :q2 OR p.reference LIKE :q3)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if (isset($f['min']) && is_numeric($f['min'])) {
            $where[] = self::PRIX_EFFECTIF_SQL . ' >= :min';
            $params['min'] = (float) $f['min'];
        }
        if (isset($f['max']) && is_numeric($f['max'])) {
            $where[] = self::PRIX_EFFECTIF_SQL . ' <= :max';
            $params['max'] = (float) $f['max'];
        }
        if (!empty($f['promo'])) {
            $where[] = 'p.en_promotion = 1';
        }

        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $order = self::TRIS[$f['tri'] ?? ''] ?? self::TRIS['recent'];
        $perPage = max(1, min(48, $perPage));
        $offset = (max(1, $page) - 1) * $perPage;

        $count = static::db()->prepare('SELECT COUNT(*) FROM produits p' . $sqlWhere);
        $count->execute($params);

        $stmt = static::db()->prepare(self::SELECT . $sqlWhere . " ORDER BY {$order} LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    /** Détail d'un produit avec sa catégorie ; null si introuvable (ou indisponible, sauf $tous). */
    public static function findDetail(int $id, bool $tous = false): ?array
    {
        $stmt = static::db()->prepare(self::SELECT . ' WHERE p.id = ?' . ($tous ? '' : ' AND p.disponible = 1'));
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByReference(string $reference): ?array
    {
        $stmt = static::db()->prepare('SELECT * FROM produits WHERE reference = ?');
        $stmt->execute([strtoupper(trim($reference))]);
        return $stmt->fetch() ?: null;
    }

    /** Produits en promotion pour la page d'accueil. */
    public static function promotions(int $limit = 4): array
    {
        return static::db()->query(
            self::SELECT . ' WHERE p.disponible = 1 AND p.en_promotion = 1
            ORDER BY (p.prix - p.prix_promo) / p.prix DESC LIMIT ' . max(1, $limit)
        )->fetchAll();
    }

    private const CHAMPS = ['reference', 'designation', 'description', 'prix', 'prix_promo', 'en_promotion', 'quantite_stock', 'disponible', 'categorie_id'];

    public static function create(array $d): int
    {
        $stmt = static::db()->prepare(
            'INSERT INTO produits (' . implode(', ', self::CHAMPS) . ', photo)
             VALUES (:' . implode(', :', self::CHAMPS) . ', :photo)'
        );
        $stmt->execute(self::valeurs($d) + ['photo' => $d['photo'] ?? null]);
        return (int) static::db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $set = implode(', ', array_map(fn ($c) => "{$c} = :{$c}", self::CHAMPS));
        static::db()->prepare("UPDATE produits SET {$set} WHERE id = :id")->execute(self::valeurs($d) + ['id' => $id]);
    }

    public static function setPhoto(int $id, ?string $photo): void
    {
        static::db()->prepare('UPDATE produits SET photo = ? WHERE id = ?')->execute([$photo, $id]);
    }

    private static function valeurs(array $d): array
    {
        $enPromo = !empty($d['en_promotion']);
        $description = is_string($d['description'] ?? null) ? trim($d['description']) : '';
        return [
            'reference'      => strtoupper(trim((string) $d['reference'])),
            'designation'    => trim((string) $d['designation']),
            'description'    => $description === '' ? null : $description,
            'prix'           => (float) $d['prix'],
            'prix_promo'     => $enPromo ? (float) $d['prix_promo'] : null,
            'en_promotion'   => $enPromo ? 1 : 0,
            'quantite_stock' => (int) $d['quantite_stock'],
            'disponible'     => !empty($d['disponible']) ? 1 : 0,
            'categorie_id'   => (int) $d['categorie_id'],
        ];
    }

    /** Vrai si le produit figure dans au moins une commande (on ne peut alors pas le supprimer). */
    public static function isReferenced(int $id): bool
    {
        $stmt = static::db()->prepare('SELECT 1 FROM lignes_commande WHERE produit_id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function prixEffectif(array $p): float
    {
        return !empty($p['en_promotion']) && $p['prix_promo'] !== null ? (float) $p['prix_promo'] : (float) $p['prix'];
    }

    /**
     * Verrouille les lignes des produits jusqu'à la fin de la transaction (SELECT … FOR UPDATE) :
     * un autre client qui commande les mêmes produits attend que nous ayons terminé.
     * @return array<int, array> produits indexés par id
     */
    public static function lockForUpdate(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $marks = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = static::db()->prepare("SELECT * FROM produits WHERE id IN ({$marks}) FOR UPDATE");
        $stmt->execute($ids);
        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[(int) $row['id']] = $row;
        }
        return $rows;
    }

    public static function decrementStock(int $id, int $qte): void
    {
        static::db()->prepare('UPDATE produits SET quantite_stock = quantite_stock - ? WHERE id = ?')->execute([$qte, $id]);
    }

    public static function incrementStock(int $id, int $qte): void
    {
        static::db()->prepare('UPDATE produits SET quantite_stock = quantite_stock + ? WHERE id = ?')->execute([$qte, $id]);
    }

    public static function stockFaible(int $seuil): array
    {
        $stmt = static::db()->prepare(
            'SELECT id, reference, designation, quantite_stock FROM produits
             WHERE disponible = 1 AND quantite_stock <= ? ORDER BY quantite_stock, designation'
        );
        $stmt->execute([$seuil]);
        return $stmt->fetchAll();
    }

    /** Format JSON de l'API : types corrects (nombres, booléens) et URL de la photo. */
    public static function present(array $p): array
    {
        return [
            'id'             => (int) $p['id'],
            'reference'      => $p['reference'],
            'designation'    => $p['designation'],
            'description'    => $p['description'],
            'prix'           => (float) $p['prix'],
            'prix_promo'     => $p['prix_promo'] !== null ? (float) $p['prix_promo'] : null,
            'en_promotion'   => (bool) $p['en_promotion'],
            'prix_effectif'  => self::prixEffectif($p),
            'remise'         => !empty($p['en_promotion']) && $p['prix_promo'] !== null
                ? (int) round((1 - (float) $p['prix_promo'] / (float) $p['prix']) * 100) : 0,
            'quantite_stock' => (int) $p['quantite_stock'],
            'disponible'     => (bool) $p['disponible'],
            'photo'          => $p['photo'],
            'photo_url'      => $p['photo'] ? url('uploads/produits/' . $p['photo']) : null,
            'categorie'      => [
                'id'   => (int) $p['categorie_id'],
                'code' => $p['categorie_code'] ?? null,
                'nom'  => $p['categorie_nom'] ?? null,
            ],
        ];
    }
}
