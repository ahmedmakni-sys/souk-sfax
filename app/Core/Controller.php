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
        $this->redirect('/connexion?redirect=' . rawurlencode($this->request->path()));
    }
}
