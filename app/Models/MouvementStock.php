<?php
declare(strict_types=1);
namespace App\Models;
class MouvementStock extends BaseModel
{
    protected string $table = 'mouvements_stock';

    public function getAllWithProducts(
        int $limit = 100,
        string $sort = 'date_mouvement',
        string $direction = 'desc'
    ): array
    {
        $sortColumns = [
            'numero_mouvement' => 'm.numero_mouvement',
            'type_mouvement' => 'm.type_mouvement',
            'produit' => 'p.nom',
            'point_vente' => 'pv.nom',
            'utilisateur' => 'u.nom',
            'date_mouvement' => 'm.date_mouvement',
            'statut' => 'm.statut',
        ];
        $orderBy = $sortColumns[$sort] ?? $sortColumns['date_mouvement'];
        $orderDirection = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';

        $statement = $this->pdo->prepare('
            SELECT m.*, pv.nom AS point_vente_nom, u.nom AS utilisateur_nom,
                   d.produit_id, d.quantite, p.reference AS produit_reference,
                   p.nom AS produit_nom
            FROM mouvements_stock m
            INNER JOIN points_vente pv ON pv.id = m.point_vente_id
            INNER JOIN utilisateurs u ON u.id = m.utilisateur_id
            INNER JOIN details_mouvements_stock d ON d.mouvement_id = m.id
            INNER JOIN produits p ON p.id = d.produit_id
            ORDER BY ' . $orderBy . ' ' . $orderDirection . ', m.id DESC, p.nom ASC
            LIMIT :limit
        ');
        $statement->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $statement->execute();

        return $this->groupMovementRows($statement->fetchAll());
    }

    public function findWithProducts(int $id): ?array
    {
        $statement = $this->pdo->prepare('
            SELECT m.*, pv.nom AS point_vente_nom, u.nom AS utilisateur_nom,
                   d.produit_id, d.quantite, p.reference AS produit_reference,
                   p.nom AS produit_nom
            FROM mouvements_stock m
            INNER JOIN points_vente pv ON pv.id = m.point_vente_id
            INNER JOIN utilisateurs u ON u.id = m.utilisateur_id
            INNER JOIN details_mouvements_stock d ON d.mouvement_id = m.id
            INNER JOIN produits p ON p.id = d.produit_id
            WHERE m.id = :id
            ORDER BY p.nom ASC
        ');
        $statement->execute(['id' => $id]);
        $movements = $this->groupMovementRows($statement->fetchAll());

        return $movements[0] ?? null;
    }

    private function groupMovementRows(array $rows): array
    {
        $movements = [];

        foreach ($rows as $row) {
            $movementId = (int) $row['id'];
            if (!isset($movements[$movementId])) {
                $movements[$movementId] = [
                    'id' => $movementId,
                    'numero_mouvement' => $row['numero_mouvement'],
                    'point_vente_id' => $row['point_vente_id'],
                    'point_vente_nom' => $row['point_vente_nom'],
                    'type_mouvement' => $row['type_mouvement'],
                    'motif' => $row['motif'],
                    'utilisateur_id' => $row['utilisateur_id'],
                    'utilisateur_nom' => $row['utilisateur_nom'],
                    'date_mouvement' => $row['date_mouvement'],
                    'statut' => $row['statut'],
                    'produits' => [],
                ];
            }

            $movements[$movementId]['produits'][] = [
                'id' => (int) $row['produit_id'],
                'reference' => $row['produit_reference'],
                'nom' => $row['produit_nom'],
                'quantite' => (int) $row['quantite'],
            ];
        }

        return array_values($movements);
    }
}
