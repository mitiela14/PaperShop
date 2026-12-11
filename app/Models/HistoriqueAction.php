<?php

declare(strict_types=1);

namespace App\Models;

class HistoriqueAction extends BaseModel
{
    protected string $table = 'historique_actions';

    /**
     * @return array<int, string>
     */
    public function availableActions(): array
    {
        $statement = $this->pdo->query("
            SELECT DISTINCT action
            FROM historique_actions
            WHERE action <> ''
            ORDER BY action COLLATE NOCASE
        ");

        return array_map('strval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @return array<int, array{id: int, utilisateur: string}>
     */
    public function availableUsers(): array
    {
        $statement = $this->pdo->query("
            SELECT DISTINCT h.utilisateur_id AS id,
                   CASE
                       WHEN u.id IS NULL THEN 'Compte inconnu'
                       ELSE TRIM(COALESCE(u.prenom || ' ', '') || COALESCE(u.nom, ''))
                   END AS utilisateur
            FROM historique_actions h
            LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id
            WHERE h.utilisateur_id IS NOT NULL
            ORDER BY utilisateur COLLATE NOCASE, h.utilisateur_id
        ");

        $users = $statement->fetchAll();
        foreach ($users as &$user) {
            $user['id'] = (int) $user['id'];
            $user['utilisateur'] = (string) $user['utilisateur'];
        }
        unset($user);

        return $users;
    }

    public function hasUnidentifiedUsers(): bool
    {
        $statement = $this->pdo->query('
            SELECT 1
            FROM historique_actions
            WHERE utilisateur_id IS NULL
            LIMIT 1
        ');

        return $statement->fetchColumn() !== false;
    }

    /**
     * @param array{action: ?string, user_id: ?int, unknown_user: bool, date_from: ?string, date_to_exclusive: ?string} $filters
     */
    public function countMatching(array $filters): int
    {
        [$where, $params] = $this->buildFilterConditions($filters);
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM historique_actions h' . $where);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    /**
     * @param array{action: ?string, user_id: ?int, unknown_user: bool, date_from: ?string, date_to_exclusive: ?string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function searchMatching(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildFilterConditions($filters);
        $statement = $this->pdo->prepare("
            SELECT h.id, h.action, h.table_concernee, h.enregistrement_id, h.date_action,
                   CASE
                       WHEN u.id IS NULL THEN NULL
                       ELSE TRIM(COALESCE(u.prenom || ' ', '') || COALESCE(u.nom, ''))
                   END AS utilisateur
            FROM historique_actions h
            LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id
        " . $where . '
            ORDER BY h.date_action DESC, h.id DESC
            LIMIT :limit OFFSET :offset
        ');
        $statement->execute(array_merge($params, [
            'limit' => max(1, $limit),
            'offset' => max(0, $offset),
        ]));

        return $statement->fetchAll();
    }

    /**
     * @param array{action: ?string, user_id: ?int, unknown_user: bool, date_from: ?string, date_to_exclusive: ?string} $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilterConditions(array $filters): array
    {
        $conditions = [];
        $params = [];

        if ($filters['action'] !== null) {
            $conditions[] = 'h.action = :action';
            $params['action'] = $filters['action'];
        }
        if ($filters['user_id'] !== null) {
            $conditions[] = 'h.utilisateur_id = :user_id';
            $params['user_id'] = $filters['user_id'];
        } elseif ($filters['unknown_user']) {
            $conditions[] = 'h.utilisateur_id IS NULL';
        }
        if ($filters['date_from'] !== null) {
            $conditions[] = 'h.date_action >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if ($filters['date_to_exclusive'] !== null) {
            $conditions[] = 'h.date_action < :date_to_exclusive';
            $params['date_to_exclusive'] = $filters['date_to_exclusive'];
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $params];
    }

    /**
     * @param array<string,mixed> $details
     */
    public function log(?int $userId, string $action, string $tableConcernee, ?int $enregistrementId = null, array $details = []): void
    {
        $safeDetails = $this->sanitizeDetails($details);
        $this->create([
            'utilisateur_id' => $userId,
            'action' => $action,
            'table_concernee' => $tableConcernee,
            'enregistrement_id' => $enregistrementId,
            'details' => $safeDetails === [] ? null : json_encode(
                $safeDetails,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ),
        ]);
    }

    /**
     * @param array<string, mixed> $details
     * @return array<string, mixed>
     */
    private function sanitizeDetails(array $details): array
    {
        $safeDetails = [];
        foreach ($details as $key => $value) {
            if (
                \is_string($key)
                && preg_match('/email|e[-_]?mail|password|mot[_-]?de[_-]?passe|token|secret|csrf|authorization/i', $key) === 1
            ) {
                continue;
            }

            $safeDetails[$key] = \is_array($value) ? $this->sanitizeDetails($value) : $value;
        }

        return $safeDetails;
    }
}
