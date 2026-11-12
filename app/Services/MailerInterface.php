<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Contrat d'envoi d'e-mail. CommandeService dépend de cette interface et non de PHPMailer :
 * dans les tests on lui passe un faux "mailer" qui n'envoie rien.
 */
interface MailerInterface
{
    /** Envoie l'e-mail « commande validée » ; renvoie false si l'envoi a échoué. */
    public function envoyerConfirmation(array $commande, array $client): bool;
}
