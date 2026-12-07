<?php

declare(strict_types=1);

namespace App\Models;

class Utilisateur extends BaseModel
{
    protected string $table = 'utilisateurs';

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare('
            SELECT u.*, r.nom AS role_nom
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.email = :email
            LIMIT 1
        ');
        $statement->execute(['email' => trim($email)]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function findWithRole(int $id): ?array
    {
        $statement = $this->pdo->prepare('
            SELECT u.*, r.nom AS role_nom
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id
            LIMIT 1
        ');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function searchWithRoles(
        string $search = '',
        ?int $roleId = null,
        ?int $active = null,
        string $sort = 'nom',
        string $direction = 'asc'
    ): array
    {
        $sortColumns = [
            'nom' => 'u.nom',
            'email' => 'u.email',
            'role' => 'r.nom',
            'actif' => 'u.actif',
            'date_creation' => 'u.date_creation',
        ];
        $orderBy = $sortColumns[$sort] ?? $sortColumns['nom'];
        $orderDirection = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $conditions = [];
        $params = [];
        if ($search !== '') {
            $nameSearch = $this->supportsPrenom()
                ? "u.nom LIKE :nom_search OR u.prenom LIKE :prenom_search"
                : 'u.nom LIKE :nom_search';
            $conditions[] = "({$nameSearch} OR u.email LIKE :email_search OR COALESCE(u.telephone, '') LIKE :telephone_search)";
            $pattern = '%' . $search . '%';
            $params['nom_search'] = $pattern;
            if ($this->supportsPrenom()) {
                $params['prenom_search'] = $pattern;
            }
            $params['email_search'] = $pattern;
            $params['telephone_search'] = $pattern;
        }
        if ($roleId !== null) {
            $conditions[] = 'u.role_id = :role_id';
            $params['role_id'] = $roleId;
        }
        if ($active !== null) {
            $conditions[] = 'u.actif = :active';
            $params['active'] = $active;
        }

        $sql = '
            SELECT u.*, r.nom AS role_nom
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
        ';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY {$orderBy} {$orderDirection}, u.id ASC";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $users = $statement->fetchAll();
        foreach ($users as &$user) {
            unset($user['mot_de_passe']);
        }
        unset($user);

        return $users;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllWithRoles(): array
    {
        return $this->searchWithRoles();
    }

    public function supportsPrenom(): bool
    {
        $statement = $this->pdo->query('PRAGMA table_info("utilisateurs")');
        foreach ($statement->fetchAll() as $column) {
            if ($column['name'] === 'prenom') {
                return true;
            }
        }

        return false;
    }

    public function countActiveAdministrators(?int $exceptId = null): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE r.nom = :role AND u.actif = 1
        ';
        $params = ['role' => 'ADMINISTRATEUR'];

        if ($exceptId !== null) {
            $sql .= ' AND u.id != :id';
            $params['id'] = $exceptId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function emailExists(string $email, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM utilisateurs WHERE email = :email';
        $params = ['email' => trim($email)];

        if ($ignoreId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $ignoreId;
        }

        $sql .= ' LIMIT 1';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetch() !== false;
    }

    public function getRoleIdByName(string $roleName): ?int
    {
        $statement = $this->pdo->prepare('SELECT id FROM roles WHERE nom = :nom LIMIT 1');
        $statement->execute(['nom' => $roleName]);
        $row = $statement->fetch();

        return $row === false ? null : (int) $row['id'];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createUser(array $data): int
    {
        $roleId = $this->getRoleIdByName((string) ($data['role_nom'] ?? 'UTILISATEUR'));
        if ($roleId === null) {
            throw new \RuntimeException('Rôle introuvable.');
        }

        return $this->create([
            'nom' => trim((string) ($data['nom'] ?? '')),
            'prenom' => trim((string) ($data['prenom'] ?? '')) ?: null,
            'email' => trim((string) ($data['email'] ?? '')),
            'mot_de_passe' => (string) ($data['mot_de_passe'] ?? ''),
            'telephone' => trim((string) ($data['telephone'] ?? '')) ?: null,
            'adresse' => trim((string) ($data['adresse'] ?? '')) ?: null,
            'role_id' => $roleId,
            'actif' => 1,
        ]);
    }
}
