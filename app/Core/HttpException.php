<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Exception qui porte un code HTTP (404, 403, 422…).
 * N'importe quel contrôleur peut faire : throw new HttpException(404, 'Produit introuvable');
 * Le Router l'attrape et renvoie la bonne réponse (page HTML ou JSON).
 */
final class HttpException extends RuntimeException
{
    public function __construct(
        private int $status,
        string $message = '',
        private array $details = []
    ) {
        parent::__construct($message !== '' ? $message : self::defaultMessage($status), $status);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getDetails(): array
    {
        return $this->details;
    }

    public static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Requête invalide.',
            401 => 'Vous devez être connecté.',
            403 => 'Accès refusé.',
            404 => 'Page introuvable.',
            405 => 'Méthode non autorisée.',
            409 => 'Conflit avec l\'état actuel des données.',
            419 => 'Votre session a expiré, veuillez réessayer.',
            422 => 'Les données envoyées sont invalides.',
            default => 'Une erreur est survenue.',
        };
    }
}
