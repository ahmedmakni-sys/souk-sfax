<?php
/*
 * Copiez ce fichier en config/config.php puis adaptez les valeurs.
 * config/config.php n'est pas versionné (il contient des mots de passe).
 */
return [
    'app' => [
        'name'     => 'Souk Sfax',
        // Chemin de l'application dans l'URL :
        //  - XAMPP, projet dans htdocs/souk-sfax  →  '/souk-sfax'
        //  - serveur PHP intégré (php -S)         →  ''
        'base_url' => '/souk-sfax',
        'debug'    => true, // false pour la démo / production : pas de détails d'erreur affichés
    ],

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'souk_sfax',
        'user' => 'root',
        'pass' => '',        // XAMPP : root sans mot de passe par défaut
        'charset' => 'utf8mb4',
    ],

    // Phase 6 : envoi des e-mails (Mailtrap en développement)
    'mail' => [
        'host'       => 'sandbox.smtp.mailtrap.io',
        'port'       => 2525,
        'username'   => '',
        'password'   => '',
        'encryption' => 'tls',
        'from'       => 'no-reply@souksfax.tn',
        'from_name'  => 'Souk Sfax',
    ],
];
