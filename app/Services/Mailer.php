<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\View;
use App\Models\Commande;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

/**
 * Envoi des e-mails avec PHPMailer (installé par Composer) via le serveur SMTP
 * configuré dans config/config.php (Mailtrap en développement).
 */
final class Mailer implements MailerInterface
{
    public function envoyerConfirmation(array $commande, array $client): bool
    {
        if (!class_exists(PHPMailer::class)) {
            error_log('PHPMailer absent : lancez "composer install".');
            return false;
        }

        $donnees = [
            'commande' => $commande,
            'client'   => $client,
            'numero'   => Commande::numero($commande),
            'date'     => self::dateFr((string) $commande['date_livraison_prevue']),
        ];

        try {
            $mail = new PHPMailer(true); // true : les erreurs lèvent des exceptions
            $mail->isSMTP();
            $mail->Host = (string) Config::get('mail.host');
            $mail->Port = (int) Config::get('mail.port', 587);
            $user = (string) Config::get('mail.username', '');
            if ($user !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $user;
                $mail->Password = (string) Config::get('mail.password', '');
            }
            $encryption = (string) Config::get('mail.encryption', '');
            $mail->SMTPSecure = $encryption;
            $mail->SMTPAutoTLS = $encryption !== '';
            $mail->Timeout = 10;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            $mail->setFrom((string) Config::get('mail.from'), (string) Config::get('mail.from_name', 'Souk Sfax'));
            $mail->addAddress($client['email'], trim($client['prenom'] . ' ' . $client['nom']));
            $mail->Subject = "Votre commande {$donnees['numero']} est validée";
            $mail->isHTML(true);
            $mail->Body = View::render('emails/commande_validee', $donnees, null);
            $mail->AltBody = "Bonjour {$client['prenom']},\n\nVotre commande {$donnees['numero']} est validée.\n"
                . "Livraison prévue le {$donnees['date']} à l'adresse : {$commande['adresse_livraison']}, {$commande['ville_livraison']}.\n"
                . 'Montant à payer à la livraison : ' . prix($commande['montant_total']) . "\n\nMerci pour votre confiance,\nSouk Sfax";

            return $mail->send();
        } catch (Throwable $e) {
            error_log('Envoi d\'e-mail impossible : ' . $e->getMessage());
            return false;
        }
    }

    /** 2026-11-15 → "dimanche 15 novembre 2026" */
    public static function dateFr(string $ymd): string
    {
        $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $t = strtotime($ymd);
        return $t ? sprintf('%s %d %s %s', $jours[(int) date('w', $t)], (int) date('j', $t), $mois[(int) date('n', $t) - 1], date('Y', $t)) : $ymd;
    }
}
