<?php

declare(strict_types=1);

namespace App\Api\V2;

use App\Api\Reponse;
use App\Models\Commande;
use PDOException;

final class CommandeControllerV2
{
    public static function lister(): void
    {
        $req = \Flight::request();
        $page = max(1, (int) ($req->query->page ?? 1));
        $limite = (int) ($req->query->limite ?? 10);
        if ($limite < 1) {
            $limite = 10;
        }
        if ($limite > 100) {
            $limite = 100;
        }
        $decalage = ($page - 1) * $limite;

        $statutParam = $req->query->statut ?? null;
        $statut = null;
        if ($statutParam !== null && $statutParam !== '') {
            $map = [
                'en_attente' => 'draft',
                'payee' => 'validated',
                'livree' => 'delivered',
                'annulee' => 'cancelled',
                'draft' => 'draft',
                'validated' => 'validated',
                'delivered' => 'delivered',
                'cancelled' => 'cancelled',
            ];
            $statut = $map[(string) $statutParam] ?? null;
            if ($statut === null) {
                self::erreurV2('VALIDATION', 'Paramètre statut invalide.', [], 400);
                return;
            }
        }

        $commande = new Commande();
        $total = $commande->compter($statut);
        $rows = $commande->lister($statut, $limite, $decalage);

        \Flight::json([
            'data' => CommandePresenterV2::collection($rows),
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    public static function lire(string $id): void
    {
        $commande = (new Commande())->find((int) $id);
        if ($commande === null) {
            self::erreurV2('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }
        \Flight::json(['data' => CommandePresenterV2::format($commande)]);
    }

    public static function creer(): void
    {
        $data = self::lireCorps();
        if ($data === null) {
            return;
        }

        $erreurs = Commande::valider($data);
        if ($erreurs !== []) {
            $champs = [];
            foreach ($erreurs as $champ => $message) {
                $champs[$champ] = $message;
            }
            self::erreurV2('VALIDATION', 'Données invalides.', $champs, 400);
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
            self::erreurV2('INVALID', 'Client ou point de vente invalide.', [], 400);
            return;
        }

        $commande = (new Commande())->find($id) ?? (['id' => $id] + $colonnes);
        \Flight::response()->header('Location', "/api/v2/commandes/{$id}");
        \Flight::json(['data' => CommandePresenterV2::format($commande)], 201);
    }

    public static function modifier(string $id): void
    {
        $commandeModel = new Commande();
        $orderId = self::parseId($id);
        if ($orderId === null || $commandeModel->find($orderId) === null) {
            self::erreurV2('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }

        $data = self::lireCorps();
        if ($data === null) {
            return;
        }

        $erreurs = Commande::valider($data);
        if ($erreurs !== []) {
            $champs = [];
            foreach ($erreurs as $champ => $message) {
                $champs[$champ] = $message;
            }
            self::erreurV2('VALIDATION', 'Données invalides.', $champs, 400);
            return;
        }

        $colonnes = self::normaliser($data);
        if ($colonnes === null) {
            return;
        }

        try {
            $commandeModel->update($orderId, $colonnes);
        } catch (PDOException $exception) {
            self::erreurV2('INVALID', 'Données invalides.', [], 400);
            return;
        }

        $updated = $commandeModel->find($orderId) ?? [];
        \Flight::json(['data' => CommandePresenterV2::format($updated)]);
    }

    public static function supprimer(string $id): void
    {
        $commandeModel = new Commande();
        $orderId = self::parseId($id);
        if ($orderId === null || $commandeModel->find($orderId) === null) {
            self::erreurV2('NOT_FOUND', 'Commande introuvable.', [], 404);
            return;
        }

        try {
            $commandeModel->delete($orderId);
        } catch (PDOException $exception) {
            self::erreurV2('INVALID', 'Impossible de supprimer cette commande.', [], 400);
            return;
        }

        \Flight::halt(204, '');
    }

    private static function lireCorps(): ?array
    {
        $data = json_decode(\Flight::request()->getBody(), true);
        if (!is_array($data)) {
            self::erreurV2('INVALID_JSON', 'Corps JSON invalide', [], 400);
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
            self::erreurV2('VALIDATION', 'Un client et un point de vente sont obligatoires.', ['client' => 'obligatoire', 'point_vente' => 'obligatoire'], 400);
            return null;
        }

        $montant = $data['montant_total'] ?? $data['montant'] ?? null;
        if (is_array($montant) && array_key_exists('valeur', $montant)) {
            $montant = $montant['valeur'];
        }
        if (!is_numeric($montant) || (float) $montant < 0) {
            self::erreurV2('VALIDATION', 'Le montant doit être un nombre positif.', ['montant' => 'nombre positif attendu'], 400);
            return null;
        }

        $reduction = $data['montant_reduction'] ?? 0;
        if (!is_numeric($reduction) || (float) $reduction < 0 || (float) $reduction > (float) $montant) {
            self::erreurV2('VALIDATION', 'La réduction est invalide.', ['montant_reduction' => 'invalide'], 400);
            return null;
        }

        $statut = strtolower(trim((string) ($data['statut'] ?? 'draft')));
        $aliasStatuts = [
            'en_attente' => 'draft',
            'payee' => 'validated',
            'payé' => 'validated',
            'livree' => 'delivered',
            'annulee' => 'cancelled',
        ];
        $statut = $aliasStatuts[$statut] ?? $statut;

        if (!in_array($statut, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
            self::erreurV2('VALIDATION', 'Statut invalide.', ['statut' => 'valeur invalide'], 400);
            return null;
        }

        $date = $data['date_commande'] ?? $data['date_cmd'] ?? null;
        if ($date !== null && (!is_string($date) || preg_match('/\A\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?\z/', $date) !== 1)) {
            self::erreurV2('VALIDATION', 'La date doit être au format AAAA-MM-JJ.', ['date_commande' => 'format AAAA-MM-JJ attendu'], 400);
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

    /**
     * @param array<string, string> $champs
     */
    private static function erreurV2(string $code, string $message, array $champs, int $status): void
    {
        \Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => $champs,
            ],
        ], $status);
    }
}
