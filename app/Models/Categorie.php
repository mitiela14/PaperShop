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
        string $direction = 'asc',
        ?int $limit = null,
        int $offset = 0,
        bool $withDeleted = false
    ): array {
        $sortColumns = [
            'id' => 'id',
            'nom' => 'nom',
            'date_creation' => 'date_creation',
            'actif' => 'actif',
        ];
        $orderBy = $sortColumns[$sort] ?? $sortColumns['nom'];
        $orderDirection = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        [$where, $params] = $this->buildListConditions($search, $active, $withDeleted);

        $sql = 'SELECT * FROM categories';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        $sql .= " ORDER BY \"{$orderBy}\" {$orderDirection}, id ASC";

        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
            $params['limit'] = max(1, $limit);
            $params['offset'] = max(0, $offset);
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function countWithFilters(string $search = '', ?int $active = null, bool $withDeleted = false): int
    {
        [$where, $params] = $this->buildListConditions($search, $active, $withDeleted);
        $sql = 'SELECT COUNT(*) FROM categories';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildListConditions(string $search, ?int $active, bool $withDeleted = false): array
    {
        $conditions = [];
        $params = [];
        if (!$withDeleted) {
            $conditions[] = 'deleted_at IS NULL';
        }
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

        return [implode(' AND ', $conditions), $params];
    }

    public function nomExists(string $nom, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM categories WHERE nom = :nom AND deleted_at IS NULL';
        $params = ['nom' => $nom];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    public function countProduits(int $categoryId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM produits WHERE categorie_id = :id AND deleted_at IS NULL');
        $statement->execute(['id' => $categoryId]);
        return (int) $statement->fetchColumn();
    }

    public function softDelete(int $categoryId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE categories SET deleted_at = :deleted_at, actif = 0 WHERE id = :id AND deleted_at IS NULL"
        );

        return $statement->execute([
            'deleted_at' => date('Y-m-d H:i:s'),
            'id' => $categoryId,
        ]);
    }

    public function restore(int $categoryId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE categories SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL"
        );

        return $statement->execute(['id' => $categoryId]);
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function trashed(): array
    {
        $statement = $this->pdo->query('
            SELECT id, nom, description, actif, deleted_at, date_creation
            FROM categories
            WHERE deleted_at IS NOT NULL
            ORDER BY deleted_at DESC, id DESC
        ');
        return $statement->fetchAll();
    }

    public function findWithDeleted(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }
}
