<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\Reponse;
use App\Models\Commande;

final class CommandeControllerV1
{
    public static function lister(): void
    {
        $commandes = (new Commande())->getAll('id', 'ASC');

        Reponse::ok(CommandePresenterV1::collection($commandes));
    }

    public static function lire(string $id): void
    {
        $commande = (new Commande())->find((int) $id);

        if ($commande === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::format($commande));
    }
}
