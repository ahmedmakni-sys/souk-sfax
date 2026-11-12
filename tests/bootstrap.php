<?php
declare(strict_types=1);

/*
 * Préparation des tests :
 *  1. charge l'autoloader et les helpers de l'application ;
 *  2. recrée une base "souk_sfax_test" à partir de schema.sql + seed.sql
 *     (on ne touche jamais à la vraie base) ;
 *  3. configure l'application pour utiliser cette base.
 */

use App\Core\Config;

// Les erreurs volontaires des tests ne doivent pas polluer l'affichage
ini_set('error_log', sys_get_temp_dir() . '/souk-sfax-tests.log');

require __DIR__ . '/../app/autoload.php';
require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/Fixtures.php';

$local = is_file(__DIR__ . '/../config/config.php')
    ? require __DIR__ . '/../config/config.php'
    : require __DIR__ . '/../config/config.example.php';

$local['db']['name'] = 'souk_sfax_test';
$local['app']['base_url'] = '';
Config::load($local);

$dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $local['db']['host'], $local['db']['port']);
$pdo = new PDO($dsn, $local['db']['user'], $local['db']['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

foreach (['schema.sql', 'seed.sql'] as $file) {
    $sql = file_get_contents(__DIR__ . '/../database/' . $file);
    $sql = str_replace('souk_sfax', 'souk_sfax_test', $sql);
    $pdo->exec($sql);
}
