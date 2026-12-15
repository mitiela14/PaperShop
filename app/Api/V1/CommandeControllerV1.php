<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Models\Commande;

final class CommandeControllerV1
{
    public static function lister(): void
    {
        $commandes = (new Commande())->getAll('id', 'ASC');

        \Flight::json(CommandePresenterV1::collection($commandes));
    }

    public static function lire(string $id): void
    {
        $commande = (new Commande())->find((int) $id);

        if ($commande === null) {
            \Flight::json(['error' => 'Commande introuvable.'], 404);
            return;
        }

        \Flight::json(CommandePresenterV1::format($commande));
    }
}
