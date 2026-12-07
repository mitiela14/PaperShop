<?php


date_default_timezone_set('Indian/Antananarivo');

error_reporting(E_ALL);

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

if (function_exists('setlocale')) {
    setlocale(LC_ALL, 'fr_FR.UTF-8');
}

if (empty($app)) {
    $app = Flight::app();
}

// Autoload de l'application
$app->path(__DIR__ . $ds . '..' . $ds . '..');

// Configuration FlightPHP
$app->set('flight.base_url', '/');
$app->set('flight.case_sensitive', false);
$app->set('flight.log_errors', true);
$app->set('flight.handle_errors', false);

$app->set(
    'flight.views.path',
    __DIR__ . $ds . '..' . $ds . 'views'
);

$app->set('flight.views.extension', '.php');
$app->set('flight.content_length', false);

// Génération du nonce CSP
$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);

/**********************************************
 *           User Configuration
 **********************************************/

return [

    /**************************************
     *         Database Settings
     **************************************/

    'database' => [

        // Type de base de données
        'driver' => 'sqlite',

        // Chemin du fichier SQLite
        'file_path' => __DIR__ . $ds . '..' . $ds . 'database' . $ds . 'papergest.sqlite',

    ],

];