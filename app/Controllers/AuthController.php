<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Client;

/**
 * Inscription, connexion et déconnexion des CLIENTS (Front Office).
 * Formulaires HTML classiques : POST → traitement → redirection.
 */
final class AuthController extends Controller
{
    /** Message identique pour un e-mail inconnu ou un mauvais mot de passe :
     *  un pirate ne peut pas savoir si un compte existe. */
    private const ERREUR_CONNEXION = 'E-mail ou mot de passe incorrect.';

    public function showLogin(): void
    {
        if (Auth::client()) {
            $this->redirect('/');
        }
        $this->render('front/connexion', [
            'titre'    => 'Connexion',
            'redirect' => safe_redirect($this->request->queryString('redirect'), ''),
            'old'      => [],
            'erreur'   => null,
        ]);
    }

    public function login(): void
    {
        $email = trim($this->request->string('email'));
        $motDePasse = $this->request->string('mot_de_passe');
        $redirect = safe_redirect($this->request->string('redirect'), '/');

        $client = $email !== '' ? Client::findByEmail($email) : null;

        if (!Auth::checkPassword($client, $motDePasse)) {
            http_response_code(422);
            $this->render('front/connexion', [
                'titre'    => 'Connexion',
                'redirect' => $redirect,
                'old'      => ['email' => $email],
                'erreur'   => self::ERREUR_CONNEXION,
            ]);
            return;
        }

        Auth::loginClient($client);
        Session::flash('success', 'Bienvenue ' . $client['prenom'] . ' !');
        $this->redirect($redirect);
    }

    public function showRegister(): void
    {
        if (Auth::client()) {
            $this->redirect('/');
        }
        $this->render('front/inscription', [
            'titre' => 'Créer un compte', 'old' => [], 'erreurs' => [],
            'redirect' => safe_redirect($this->request->queryString('redirect'), ''),
        ]);
    }

    public function register(): void
    {
        $redirect = safe_redirect($this->request->string('redirect'), '');
        $data = $this->request->all();
        $v = Validator::make($data, [
            'nom'          => 'required|max:100',
            'prenom'       => 'required|max:100',
            'email'        => 'required|email|max:190',
            'telephone'    => ['required', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'adresse'      => 'required|max:255',
            'ville'        => 'required|max:100',
            'mot_de_passe' => 'required|min:8|max:72',
            'confirmation' => 'required|same:mot_de_passe',
        ]);
        $erreurs = $v->errors();

        if (!isset($erreurs['mot_de_passe']) && strlen((string) $data['mot_de_passe']) > 72) {
            $erreurs['mot_de_passe'] = '72 octets maximum.'; // limite de l'algorithme bcrypt
        }
        if (!isset($erreurs['email']) && Client::findByEmail((string) $data['email']) !== null) {
            $erreurs['email'] = 'Cet e-mail est déjà utilisé.';
        }

        if ($erreurs !== []) {
            unset($data['mot_de_passe'], $data['confirmation'], $data['_csrf'], $data['redirect']); // jamais renvoyés au navigateur
            http_response_code(422);
            $this->render('front/inscription', ['titre' => 'Créer un compte', 'old' => $data, 'erreurs' => $erreurs, 'redirect' => $redirect]);
            return;
        }

        try {
            $id = Client::create($data);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            // deux inscriptions simultanées avec le même e-mail : l'index UNIQUE a refusé la seconde
            unset($data['mot_de_passe'], $data['confirmation'], $data['_csrf']);
            http_response_code(422);
            $this->render('front/inscription', ['titre' => 'Créer un compte', 'old' => $data, 'erreurs' => ['email' => 'Cet e-mail est déjà utilisé.'], 'redirect' => $redirect]);
            return;
        }
        Auth::loginClient(Client::find($id));
        Session::flash('success', 'Votre compte a été créé. Bienvenue ' . trim((string) $data['prenom']) . ' !');
        $this->redirect($redirect !== '' ? $redirect : '/');
    }

    public function logout(): void
    {
        Auth::logoutClient();
        Session::flash('info', 'Vous êtes déconnecté. À bientôt !');
        $this->redirect('/');
    }
}
