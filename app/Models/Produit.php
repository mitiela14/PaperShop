<?php

declare(strict_types=1);

namespace App\Models;

use PDOException;
use RuntimeException;
use Throwable;

class Produit extends BaseModel
{
    protected string $table = 'produits';

    public function countLowStock(): int
    {
        $statement = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM produits
            WHERE deleted_at IS NULL
              AND quantite_stock <= seuil_alerte
        ");
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function searchWithCategory(
        string $search = '',
        ?int $categoryId = null,
        ?int $active = null,
        bool $lowStock = false,
        string $sort = 'nom',
        string $direction = 'asc',
        ?int $limit = null,
        int $offset = 0,
        bool $withDeleted = false
    ): array
    {
        $sortColumns = [
            'reference' => 'p.reference',
            'nom' => 'p.nom',
            'categorie' => 'c.nom',
            'prix_vente' => 'p.prix_vente',
            'quantite_stock' => 'p.quantite_stock',
            'actif' => 'p.actif',
        ];
        $orderBy = $sortColumns[$sort] ?? $sortColumns['nom'];
        $orderDirection = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        [$where, $params] = $this->buildListConditions($search, $categoryId, $active, $lowStock, $withDeleted);

        $sql = '
            SELECT p.*, c.nom AS categorie_nom
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
        ';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        $sql .= " ORDER BY {$orderBy} {$orderDirection}, p.id ASC";

        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
            $params['limit'] = max(1, $limit);
            $params['offset'] = max(0, $offset);
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function countWithCategoryFilters(
        string $search = '',
        ?int $categoryId = null,
        ?int $active = null,
        bool $lowStock = false,
        bool $withDeleted = false
    ): int {
        [$where, $params] = $this->buildListConditions($search, $categoryId, $active, $lowStock, $withDeleted);
        $sql = '
            SELECT COUNT(*)
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
        ';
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
    private function buildListConditions(
        string $search,
        ?int $categoryId,
        ?int $active,
        bool $lowStock,
        bool $withDeleted = false
    ): array {
        $conditions = [];
        $params = [];
        if (!$withDeleted) {
            $conditions[] = 'p.deleted_at IS NULL';
        }
        if ($search !== '') {
            $conditions[] = '(p.reference LIKE :search_reference OR p.nom LIKE :search_name OR c.nom LIKE :search_category)';
            $searchPattern = '%' . $search . '%';
            $params['search_reference'] = $searchPattern;
            $params['search_name'] = $searchPattern;
            $params['search_category'] = $searchPattern;
        }
        if ($categoryId !== null) {
            $conditions[] = 'p.categorie_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($active !== null) {
            $conditions[] = 'p.actif = :active';
            $params['active'] = $active;
        }
        if ($lowStock) {
            $conditions[] = 'p.quantite_stock <= p.seuil_alerte';
        }

        return [implode(' AND ', $conditions), $params];
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM \"{$this->table}\" WHERE \"id\" = :id AND deleted_at IS NULL"
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithCategory(int $id, bool $withDeleted = false): ?array
    {
        $sql = '
            SELECT p.*, c.nom AS categorie_nom
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            WHERE p.id = :id
        ';
        if (!$withDeleted) {
            $sql .= ' AND p.deleted_at IS NULL';
        }
        $sql .= ' LIMIT 1';
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function referenceExists(string $reference, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM produits WHERE reference = :reference';
        $params = ['reference' => trim($reference)];

        if ($ignoreId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $ignoreId;
        }

        $statement = $this->pdo->prepare($sql . ' LIMIT 1');
        $statement->execute($params);

        return $statement->fetch() !== false;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createWithPriceHistory(array $data, int $userId): int
    {
        $this->pdo->beginTransaction();

        try {
            $id = $this->create($data);
            $this->recordPrice($id, (int) $data['prix_vente'], $userId, 'Création du produit');
            $this->pdo->commit();

            return $id;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function softDelete(int $productId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE produits SET deleted_at = :deleted_at, actif = 0, date_modification = :date_modification WHERE id = :id AND deleted_at IS NULL"
        );

        return $statement->execute([
            'deleted_at' => date('Y-m-d H:i:s'),
            'date_modification' => date('Y-m-d H:i:s'),
            'id' => $productId,
        ]);
    }

    public function restore(int $productId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE produits SET deleted_at = NULL, date_modification = :date_modification WHERE id = :id AND deleted_at IS NOT NULL"
        );

        return $statement->execute([
            'date_modification' => date('Y-m-d H:i:s'),
            'id' => $productId,
        ]);
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function trashed(): array
    {
        $statement = $this->pdo->query('
            SELECT p.id, p.reference, p.nom, p.prix_vente, p.actif, p.deleted_at, p.date_creation, c.nom AS categorie_nom
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            WHERE p.deleted_at IS NOT NULL
            ORDER BY p.deleted_at DESC, p.id DESC
        ');
        return $statement->fetchAll();
    }

    public function findWithDeleted(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM produits WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateWithPriceHistory(
        int $id,
        array $data,
        int $userId,
        string $motif
    ): bool {
        $this->pdo->beginTransaction();

        try {
            $existing = $this->find($id);
            if ($existing === null) {
                throw new RuntimeException('Produit introuvable.');
            }

            $this->update($id, $data);
            if ((int) $existing['prix_vente'] !== (int) $data['prix_vente']) {
                $this->recordPrice($id, (int) $data['prix_vente'], $userId, $motif);
            }
            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function recordPrice(int $productId, int $price, int $userId, string $reason): void
    {
        $statement = $this->pdo->prepare('
            INSERT INTO historique_prix_vente (produit_id, prix_vente, utilisateur_id, motif)
            VALUES (:produit_id, :prix_vente, :utilisateur_id, :motif)
        ');
        $statement->execute([
            'produit_id' => $productId,
            'prix_vente' => $price,
            'utilisateur_id' => $userId,
            'motif' => $reason,
        ]);
    }

}
