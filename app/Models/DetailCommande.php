<?php

declare(strict_types=1);

namespace App\Models;

class DetailCommande extends BaseModel
{
    protected string $table = 'details_commandes';

    /**
     * @param array<int, int> $orderIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function findGroupedWithProducts(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_filter(
            array_map('intval', $orderIds),
            static fn(int $id): bool => $id > 0
        )));
        if ($orderIds === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($orderIds as $index => $orderId) {
            $key = 'order_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $orderId;
        }

        $statement = $this->pdo->prepare('
            SELECT d.id, d.commande_id, d.produit_id, d.quantite,
                   d.prix_unitaire, d.sous_total,
                   p.reference AS produit_reference, p.nom AS produit_nom
            FROM details_commandes d
            INNER JOIN produits p ON p.id = d.produit_id
            WHERE d.commande_id IN (' . implode(', ', $placeholders) . ')
            ORDER BY d.commande_id ASC, d.id ASC
        ');
        $statement->execute($params);

        $grouped = [];
        foreach ($statement->fetchAll() as $line) {
            $orderId = (int) $line['commande_id'];
            $grouped[$orderId][] = [
                'id' => (int) $line['id'],
                'produit_id' => (int) $line['produit_id'],
                'produit_reference' => $line['produit_reference'],
                'produit_nom' => $line['produit_nom'],
                'quantite' => (int) $line['quantite'],
                'prix_unitaire' => $line['prix_unitaire'],
                'sous_total' => $line['sous_total'],
            ];
        }

        return $grouped;
    }
}
