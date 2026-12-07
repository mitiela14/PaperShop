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
    public function getAllWithRoles(): array
    {
        $statement = $this->pdo->query('
            SELECT u.*, r.nom AS role_nom
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            ORDER BY u.nom ASC, u.email ASC
        ');

        $users = $statement->fetchAll();
        foreach ($users as &$user) {
            unset($user['mot_de_passe']);
        }
        unset($user);

        return $users;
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
