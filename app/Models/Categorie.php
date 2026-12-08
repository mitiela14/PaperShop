<?php

declare(strict_types=1);

namespace App\Models;

class Categorie extends BaseModel
{
    protected string $table = 'categories';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(
        string $search = '',
        ?int $active = null,
        string $sort = 'nom',
        string $direction = 'asc'
    ): array {
        $sortColumns = [
            'id' => 'id',
            'nom' => 'nom',
            'date_creation' => 'date_creation',
            'actif' => 'actif',
        ];
        $orderBy = $sortColumns[$sort] ?? $sortColumns['nom'];
        $orderDirection = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = "(nom LIKE :nom_search OR COALESCE(description, '') LIKE :description_search)";
            $pattern = '%' . $search . '%';
            $params['nom_search'] = $pattern;
            $params['description_search'] = $pattern;
        }
        if ($active !== null) {
            $conditions[] = 'actif = :active';
            $params['active'] = $active;
        }

        $sql = 'SELECT * FROM categories';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY \"{$orderBy}\" {$orderDirection}, id ASC";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function countProduits(int $categoryId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM produits WHERE categorie_id = :id');
        $statement->execute(['id' => $categoryId]);
        return (int) $statement->fetchColumn();
    }
}
