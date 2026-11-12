<?php
declare(strict_types=1);

/*
 * Petites fonctions utilisées partout, surtout dans les vues.
 */

use App\Core\Config;
use App\Core\Csrf;

/** Échappe un texte avant de l'afficher dans le HTML (protection XSS). */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Construit une URL interne en tenant compte du sous-dossier (base_url). */
function url(string $path = '/'): string
{
    return rtrim((string) Config::get('app.base_url', ''), '/') . '/' . ltrim($path, '/');
}

/** URL d'un fichier statique de public/assets. */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Sécurise une redirection demandée par l'utilisateur (?redirect=...).
 * On n'accepte qu'un chemin interne ("/panier"), jamais une autre site
 * ("//evil.com", "https://evil.com", "javascript:..."), sinon $fallback.
 */
function safe_redirect(mixed $target, string $fallback = '/'): string
{
    if (!is_string($target) || $target === '' || $target[0] !== '/') {
        return $fallback;
    }
    // "//site", "/\site" ou un caractère de contrôle (tabulation, retour ligne…) :
    // les navigateurs suppriment les tabulations, "/\t/evil.com" deviendrait "//evil.com".
    if (str_starts_with($target, '//') || str_contains($target, '\\') || preg_match('/[\x00-\x1F\x7F]/', $target)) {
        return $fallback;
    }
    return $target;
}

/** Champ caché contenant le jeton CSRF, à mettre dans chaque formulaire POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Formate un prix en dinars : 45.5 → "45,500 DT". */
function prix(float|string|null $montant): string
{
    return number_format((float) $montant, 3, ',', ' ') . ' DT';
}
