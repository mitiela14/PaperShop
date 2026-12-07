<?php

declare(strict_types=1);

namespace App\Models;

use PDOException;
use RuntimeException;
use Throwable;

class Produit extends BaseModel
{
    protected string $table = 'produits';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllWithCategory(): array
    {
        $statement = $this->pdo->query('
            SELECT p.*, c.nom AS categorie_nom
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            ORDER BY p.nom ASC
        ');

        return $statement->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithCategory(int $id): ?array
    {
        $statement = $this->pdo->prepare('
            SELECT p.*, c.nom AS categorie_nom
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            WHERE p.id = :id
            LIMIT 1
        ');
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
