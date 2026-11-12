<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Le "C" de MVC : classe de base de tous les contrôleurs.
 * Un contrôleur reçoit la requête, appelle les modèles, puis choisit la réponse :
 * une vue HTML (render), une redirection (redirect) ou du JSON (json).
 */
abstract class Controller
{
    public function __construct(protected Request $request)
    {
    }

    protected function render(string $view, array $data = [], string $layout = 'layouts/front'): void
    {
        echo View::render($view, $data, $layout);
    }

    /** $path est un chemin interne ("/connexion") : url() ajoute le sous-dossier. */
    protected function redirect(string $path): never
    {
        Response::redirect(url($path));
    }

    protected function json(mixed $data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    /**
     * Valide les données ; en cas d'erreur, renvoie 422 avec un message par champ
     * (utilisé par l'API : le JavaScript affiche les messages sous les champs).
     */
    protected function validate(array $data, array $rules): void
    {
        $v = Validator::make($data, $rules);
        if ($v->fails()) {
            throw new HttpException(422, 'Les données envoyées sont invalides.', $v->errors());
        }
    }

    /** "1", "true", "on", true → true ; tout le reste → false (cases à cocher, JSON). */
    protected static function bool(mixed $v): bool
    {
        return filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Bloque l'accès si l'administrateur n'est pas connecté.
     * Page HTML → redirection vers la connexion admin ; API → erreur 401 en JSON.
     */
    protected function requireAdmin(): array
    {
        $admin = Auth::admin();
        if ($admin !== null) {
            return $admin;
        }
        if ($this->request->isApi()) {
            throw new HttpException(401);
        }
        Session::flash('warning', 'Veuillez vous connecter à l\'espace administrateur.');
        $this->redirect('/admin/connexion');
    }

    /** Idem pour un client ; après connexion, il reviendra sur la page demandée. */
    protected function requireClient(): array
    {
        $client = Auth::client();
        if ($client !== null) {
            return $client;
        }
        if ($this->request->isApi()) {
            throw new HttpException(401);
        }
        Session::flash('warning', 'Veuillez vous connecter pour continuer.');
        $retour = $this->request->path();
        if ($this->request->allQuery() !== []) {
            $retour .= '?' . http_build_query($this->request->allQuery());
        }
        $this->redirect('/connexion?redirect=' . rawurlencode($retour));
    }
}
