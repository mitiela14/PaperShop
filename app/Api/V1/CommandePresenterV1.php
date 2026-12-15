<?php

declare(strict_types=1);

namespace App\Api\V1;

/**
 * Met en forme les lignes du modèle pour le format JSON de la v1.
 * Aucun HTML ici : la présentation JSON est propre à l'API.
 */
final class CommandePresenterV1
{
    /**
     * @param array<int, array<string, mixed>> $commandes
     * @return array<int, array<string, mixed>>
     */
    public static function collection(array $commandes): array
    {
        return array_map([self::class, 'format'], $commandes);
    }

    /**
     * @param array<string, mixed> $commande
     * @return array<string, mixed>
     */
    public static function format(array $commande): array
    {
        return [
            'id' => (int) ($commande['id'] ?? 0),
            'numero_commande' => (string) ($commande['numero_commande'] ?? ''),
            'client_id' => (int) ($commande['client_id'] ?? 0),
            'point_vente_id' => (int) ($commande['point_vente_id'] ?? 0),
            'date_commande' => (string) ($commande['date_commande'] ?? ''),
            'montant_total' => (string) ($commande['montant_total'] ?? '0.00'),
            'montant_reduction' => (string) ($commande['montant_reduction'] ?? '0.00'),
            'montant_net' => (string) ($commande['montant_net'] ?? '0.00'),
            'statut' => (string) ($commande['statut'] ?? ''),
        ];
    }
}
