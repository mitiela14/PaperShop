<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\Reponse;
use App\Models\Commande;
use PDOException;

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

    public static function creer(): void
    {
        $data = self::lireCorps();
        if ($data === null) {
            return;
        }

        $erreurs = Commande::valider($data);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            $label = $champ === 'date_cmd' ? 'date_cmd' : $champ;
            if ($champ === 'montant') {
                $label = 'montant';
            }
            Reponse::erreur($label . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $colonnes = self::normaliser($data);
        if ($colonnes === null) {
            return;
        }
        $colonnes['numero_commande'] = 'CMD-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(5)));

        try {
            $id = (new Commande())->create($colonnes);
        } catch (PDOException $exception) {
            Reponse::erreur('Client ou point de vente invalide.', 400);
            return;
        }

        $commande = (new Commande())->find($id) ?? (['id' => $id] + $colonnes);

        \Flight::response()->header('Location', "/api/v1/commandes/{$id}");
        Reponse::ok(CommandePresenterV1::format($commande), 201);
    }

    public static function modifier(string $id): void
    {
        $commande = new Commande();
        $orderId = self::parseId($id);

        if ($orderId === null || $commande->find($orderId) === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        $data = self::lireCorps();
        if ($data === null) {
            return;
        }

        $erreurs = Commande::valider($data);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $colonnes = self::normaliser($data);
        if ($colonnes === null) {
            return;
        }

        try {
            $commande->update($orderId, $colonnes);
        } catch (PDOException $exception) {
            Reponse::erreur('Données invalides.', 400);
            return;
        }

        Reponse::ok(CommandePresenterV1::format($commande->find($orderId) ?? []));
    }

    public static function supprimer(string $id): void
    {
        $commande = new Commande();
        $orderId = self::parseId($id);

        if ($orderId === null || $commande->find($orderId) === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        try {
            $commande->delete($orderId);
        } catch (PDOException $exception) {
            Reponse::erreur('Impossible de supprimer cette commande.', 400);
            return;
        }

        \Flight::halt(204, '');
    }

    private static function lireCorps(): ?array
    {
        $data = json_decode(\Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    private static function normaliser(array $data): ?array
    {
        $clientId = self::parseId($data['client_id'] ?? $data['client'] ?? null);
        $pointVenteId = self::parseId($data['point_vente_id'] ?? $data['point_vente'] ?? null);

        if ($clientId === null || $pointVenteId === null) {
            Reponse::erreur('Un client et un point de vente sont obligatoires.', 400);
            return null;
        }

        $montant = $data['montant_total'] ?? $data['montant'] ?? null;
        if (!is_numeric($montant) || (float) $montant < 0) {
            Reponse::erreur('Le montant doit être un nombre positif.', 400);
            return null;
        }

        $reduction = $data['montant_reduction'] ?? 0;
        if (!is_numeric($reduction) || (float) $reduction < 0 || (float) $reduction > (float) $montant) {
            Reponse::erreur('La réduction est invalide.', 400);
            return null;
        }

        $statut = strtolower(trim((string) ($data['statut'] ?? 'draft')));
        $aliasStatuts = [
            'en_attente' => 'draft',
            'payee' => 'validated',
            'payé' => 'validated',
        ];
        $statut = $aliasStatuts[$statut] ?? $statut;

        if (!in_array($statut, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
            Reponse::erreur('Statut invalide.', 400);
            return null;
        }

        $date = $data['date_commande'] ?? $data['date_cmd'] ?? null;
        if ($date !== null && (!is_string($date)
            || preg_match('/\A\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?\z/', $date) !== 1)) {
            Reponse::erreur('La date doit être au format AAAA-MM-JJ.', 400);
            return null;
        }

        $montantTotal = number_format((float) $montant, 2, '.', '');
        $montantReduction = number_format((float) $reduction, 2, '.', '');
        $montantNet = number_format((float) $montant - (float) $reduction, 2, '.', '');

        $colonnes = [
            'client_id' => $clientId,
            'point_vente_id' => $pointVenteId,
            'montant_total' => $montantTotal,
            'montant_reduction' => $montantReduction,
            'montant_net' => $montantNet,
            'statut' => $statut,
        ];

        if ($date !== null) {
            $colonnes['date_commande'] = $date;
        }

        return $colonnes;
    }

    private static function parseId(mixed $value): ?int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        return null;
    }
}
