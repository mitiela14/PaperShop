<?php

declare(strict_types=1);

use App\Api\ApiVersionHeaderMiddleware;
use App\Api\DeprecationMiddleware;
use App\Api\Reponse;
use App\Api\V1\CommandeControllerV1;
use App\Api\V2\CommandeControllerV2;

Flight::route('GET /api', static function (): void {
    Reponse::ok([
        ['version' => 'v1', 'status' => 'dépréciée'],
        ['version' => 'v2', 'status' => 'stable'],
    ]);
});

Flight::group('/api/v1', static function (): void {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id', [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware(), new ApiVersionHeaderMiddleware('1')]);

Flight::group('/api/v2', static function (): void {
    Flight::route('GET /commandes', [CommandeControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id', [CommandeControllerV2::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV2::class, 'creer']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV2::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV2::class, 'supprimer']);
}, [new ApiVersionHeaderMiddleware('2')]);

Flight::map('notFound', static function (): void {
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    $html = Flight::view()->fetch('errors/404.php');
    Flight::halt(404, $html);
});

Flight::map('methodNotFound', static function ($route): void {
    $allow = implode(', ', $route->methods);
    Flight::response()->header('Allow', $allow);

    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Méthode non autorisée. Méthodes autorisées : ' . $allow, 405);
        return;
    }

    Flight::halt(405, 'Method Not Allowed. Allowed Methods are: ' . $allow);
});
