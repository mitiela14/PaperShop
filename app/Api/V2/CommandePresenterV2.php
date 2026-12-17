<?php

declare(strict_types=1);

namespace App\Api\V2;

final class CommandePresenterV2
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
        $client = $commande['client'] ?? null;
        $clientLabel = '';
        if (is_array($client)) {
            $nom = trim((string) ($client['nom'] ?? ''));
            $prenom = trim((string) ($client['prenom'] ?? ''));
            $clientLabel = trim($prenom . ' ' . $nom);
            if ($clientLabel === '') {
                $clientLabel = (string) ($client['email'] ?? '');
            }
        }
        if ($clientLabel === '') {
            $clientLabel = 'Client #' . (string) ($commande['client_id'] ?? '');
        }

        $montantTotal = (string) ($commande['montant_total'] ?? '0.00');
        $valeur = (int) round((float) $montantTotal);

        $statut = (string) ($commande['statut'] ?? '');
        $statutMap = [
            'draft' => 'en_attente',
            'validated' => 'payee',
            'delivered' => 'livree',
            'cancelled' => 'annulee',
        ];
        $statutV2 = $statutMap[$statut] ?? $statut;

        $date = (string) ($commande['date_commande'] ?? '');
        if (strlen($date) >= 10) {
            $date = substr($date, 0, 10);
        }

        return [
            'id' => (int) ($commande['id'] ?? 0),
            'client' => $clientLabel,
            'montant' => ['valeur' => $valeur, 'devise' => 'MGA'],
            'statut' => $statutV2,
            'date_commande' => $date,
        ];
    }
}
