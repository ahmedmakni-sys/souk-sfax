<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use finfo;

/**
 * Enregistrement sécurisé des photos de produits.
 *  - taille ≤ 2 Mo ;
 *  - type vérifié sur le CONTENU du fichier (finfo), pas sur son extension :
 *    un script PHP renommé en .jpg est refusé ;
 *  - nom aléatoire : l'utilisateur ne choisit jamais le nom du fichier sur le serveur.
 */
final class UploadService
{
    public const TAILLE_MAX = 2 * 1024 * 1024;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** $requireUploaded = false uniquement pour les tests (fichier non envoyé par HTTP). */
    public function __construct(private string $dir, private bool $requireUploaded = true)
    {
    }

    public static function pourProduits(): self
    {
        return new self(dirname(__DIR__, 2) . '/public/uploads/produits');
    }

    /** @return string nom du fichier enregistré (ex. "3f2a…9c.webp") */
    public function enregistrerImage(array $file): string
    {
        $erreur = fn (string $m) => new HttpException(422, $m, ['photo' => $m]);

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw $erreur(in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Image trop lourde (2 Mo maximum).' : 'Le fichier n\'a pas pu être envoyé.');
        }
        if (($file['size'] ?? 0) > self::TAILLE_MAX || filesize($file['tmp_name']) > self::TAILLE_MAX) {
            throw $erreur('Image trop lourde (2 Mo maximum).');
        }
        if ($this->requireUploaded && !is_uploaded_file($file['tmp_name'])) {
            throw $erreur('Fichier invalide.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = self::TYPES[$mime] ?? null;
        if ($ext === null) {
            throw $erreur('Format non accepté : JPG, PNG ou WebP uniquement.');
        }

        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0775, true);
        }
        $nom = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $this->dir . '/' . $nom;
        $ok = $this->requireUploaded ? move_uploaded_file($file['tmp_name'], $destination) : rename($file['tmp_name'], $destination);
        if (!$ok) {
            throw new HttpException(500, 'Impossible d\'enregistrer l\'image.');
        }
        return $nom;
    }

    public function supprimer(?string $nom): void
    {
        if ($nom !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nom) && is_file($this->dir . '/' . $nom)) {
            unlink($this->dir . '/' . $nom);
        }
    }
}
