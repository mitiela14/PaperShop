<?php

declare(strict_types=1);

use App\Api\V1\CommandeControllerV1;

Flight::group('/api/v1', static function (): void {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id', [CommandeControllerV1::class, 'lire']);
});
