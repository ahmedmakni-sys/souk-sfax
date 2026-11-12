<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Admin;

/** Connexion / déconnexion de l'administrateur (Back Office). */
final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::admin()) {
            $this->redirect('/admin');
        }
        $this->render('admin/connexion', ['titre' => 'Connexion administrateur', 'old' => [], 'erreur' => null], 'layouts/admin');
    }

    public function login(): void
    {
        $email = trim((string) $this->request->input('email', ''));
        $motDePasse = (string) $this->request->input('mot_de_passe', '');
        $admin = $email !== '' ? Admin::findByEmail($email) : null;

        if ($admin === null || !password_verify($motDePasse, $admin['mot_de_passe'])) {
            http_response_code(422);
            $this->render('admin/connexion', [
                'titre'  => 'Connexion administrateur',
                'old'    => ['email' => $email],
                'erreur' => 'E-mail ou mot de passe incorrect.',
            ], 'layouts/admin');
            return;
        }

        Auth::loginAdmin($admin);
        Session::flash('success', 'Connexion réussie.');
        $this->redirect('/admin');
    }

    public function logout(): void
    {
        Auth::logoutAdmin();
        Session::flash('info', 'Vous êtes déconnecté de l\'espace administrateur.');
        $this->redirect('/admin/connexion');
    }
}
