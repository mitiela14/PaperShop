<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use Throwable;

class Utilisateur extends BaseModel
{
    protected string $table = 'utilisateurs';

    public function findByEmail(string $email, bool $withDeleted = false): ?array
    {
        $sql = '
            SELECT u.*, r.nom AS role_nom
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.email = :email
        ';
        if (!$withDeleted) {
            $sql .= ' AND u.deleted_at IS NULL';
        }
        $sql .= ' LIMIT 1';
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['email' => trim($email)]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function findWithRole(int $id, bool $withDeleted = false): ?array
    {
        $sql = '
            SELECT u.*, r.nom AS role_nom
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id
        ';
        if (!$withDeleted) {
            $sql .= ' AND u.deleted_at IS NULL';
        }
        $sql .= ' LIMIT 1';
        $statement = $this->pdo->prepare($sql);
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
        string $direction = 'asc',
        ?int $limit = null,
        int $offset = 0,
        bool $withDeleted = false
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
        [$where, $params] = $this->buildListConditions($search, $roleId, $active, $withDeleted);

        $sql = '
            SELECT u.*, r.nom AS role_nom
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
        ';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        $sql .= " ORDER BY {$orderBy} {$orderDirection}, u.id ASC";

        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
            $params['limit'] = max(1, $limit);
            $params['offset'] = max(0, $offset);
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $users = $statement->fetchAll();
        foreach ($users as &$user) {
            unset($user['mot_de_passe']);
        }
        unset($user);

        return $users;
    }

    public function countWithRoleFilters(
        string $search = '',
        ?int $roleId = null,
        ?int $active = null,
        bool $withDeleted = false
    ): int {
        [$where, $params] = $this->buildListConditions($search, $roleId, $active, $withDeleted);
        $sql = '
            SELECT COUNT(*)
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
        ';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllWithRoles(): array
    {
        return $this->searchWithRoles();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveClients(): array
    {
        $nameColumns = $this->supportsPrenom()
            ? 'u.nom, u.prenom,'
            : 'u.nom,';
        $statement = $this->pdo->query("
            SELECT u.id, {$nameColumns} u.email
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.actif = 1 AND r.nom = 'CLIENT' AND u.deleted_at IS NULL
            ORDER BY u.nom ASC, u.id ASC
        ");

        return $statement->fetchAll();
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

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildListConditions(string $search, ?int $roleId, ?int $active, bool $withDeleted = false): array
    {
        $conditions = [];
        $params = [];
        if (!$withDeleted) {
            $conditions[] = 'u.deleted_at IS NULL';
        }
        if ($search !== '') {
            $supportsPrenom = $this->supportsPrenom();
            $nameSearch = $supportsPrenom
                ? 'u.nom LIKE :nom_search OR u.prenom LIKE :prenom_search'
                : 'u.nom LIKE :nom_search';
            $conditions[] = "({$nameSearch} OR u.email LIKE :email_search OR COALESCE(u.telephone, '') LIKE :telephone_search)";
            $pattern = '%' . $search . '%';
            $params['nom_search'] = $pattern;
            if ($supportsPrenom) {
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

        return [implode(' AND ', $conditions), $params];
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

    public function emailAvailableForChange(string $email, ?int $ignoreUserId = null): bool
    {
        $existing = $this->findByEmail($email, true);
        if ($existing !== null && (int) $existing['id'] !== $ignoreUserId) {
            return false;
        }

        $sql = '
            SELECT utilisateur_id
            FROM changements_email
            WHERE nouvel_email = :email
              AND expire_le >= datetime("now")
        ';
        $params = ['email' => trim($email)];
        if ($ignoreUserId !== null) {
            $sql .= ' AND utilisateur_id != :user_id';
            $params['user_id'] = $ignoreUserId;
        }
        $sql .= ' LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetch() === false;
    }

    /**
     * @return array{nouvel_email: string, expire_le: string}|null
     */
    public function pendingEmailChangeForUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare('
            SELECT nouvel_email, expire_le
            FROM changements_email
            WHERE utilisateur_id = :user_id
              AND expire_le >= datetime("now")
            LIMIT 1
        ');
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'nouvel_email' => (string) $row['nouvel_email'],
            'expire_le' => (string) $row['expire_le'],
        ];
    }

    /**
     * @param array<string, mixed> $changes
     */
    public function updateWithEmailChange(
        int $userId,
        array $changes,
        ?string $newEmail,
        int $ttlHours = 48
    ): ?string {
        unset($changes['email']);
        $token = $newEmail === null ? null : bin2hex(random_bytes(32));

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $this->pdo->exec('DELETE FROM changements_email WHERE expire_le < datetime("now")');

            if ($newEmail !== null) {
                if (!$this->emailAvailableForChange($newEmail, $userId)) {
                    throw new InvalidArgumentException('Cette adresse email est déjà utilisée ou en attente de confirmation.');
                }

                $this->pdo->prepare('DELETE FROM changements_email WHERE utilisateur_id = :user_id')
                    ->execute(['user_id' => $userId]);

                $statement = $this->pdo->prepare('
                    INSERT INTO changements_email (utilisateur_id, nouvel_email, token_hash, expire_le)
                    VALUES (:user_id, :email, :token_hash, :expire_le)
                ');
                $statement->execute([
                    'user_id' => $userId,
                    'email' => trim($newEmail),
                    'token_hash' => hash('sha256', $token),
                    'expire_le' => gmdate('Y-m-d H:i:s', time() + ($ttlHours * 3600)),
                ]);
            }

            $this->update($userId, $changes);
            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $token;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @return array{status: 'invalid'}|array{status: 'conflict'}|array{status: 'confirmed', utilisateur_id: int}
     */
    public function confirmEmailChange(string $token): array
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare('
                SELECT c.id, c.utilisateur_id, c.nouvel_email
                FROM changements_email c
                INNER JOIN utilisateurs u ON u.id = c.utilisateur_id
                WHERE c.token_hash = :token_hash
                  AND c.expire_le >= datetime("now")
                  AND u.actif = 1
                  AND u.deleted_at IS NULL
                LIMIT 1
            ');
            $statement->execute(['token_hash' => hash('sha256', $token)]);
            $request = $statement->fetch();

            if ($request === false) {
                $this->pdo->rollBack();
                return ['status' => 'invalid'];
            }

            $existing = $this->pdo->prepare('
                SELECT id
                FROM utilisateurs
                WHERE email = :email AND id != :user_id
                LIMIT 1
            ');
            $existing->execute([
                'email' => $request['nouvel_email'],
                'user_id' => $request['utilisateur_id'],
            ]);
            if ($existing->fetch() !== false) {
                $this->pdo->rollBack();
                return ['status' => 'conflict'];
            }

            $update = $this->pdo->prepare("
                UPDATE utilisateurs
                SET email = :email,
                    email_verifie_le = datetime('now'),
                    date_modification = datetime('now')
                WHERE id = :user_id AND actif = 1 AND deleted_at IS NULL
            ");
            $update->execute([
                'email' => $request['nouvel_email'],
                'user_id' => $request['utilisateur_id'],
            ]);
            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();
                return ['status' => 'invalid'];
            }

            $this->pdo->prepare('DELETE FROM changements_email WHERE id = :id')
                ->execute(['id' => $request['id']]);
            $this->pdo->prepare('DELETE FROM verifications_email WHERE utilisateur_id = :user_id')
                ->execute(['user_id' => $request['utilisateur_id']]);
            $this->pdo->commit();

            return [
                'status' => 'confirmed',
                'utilisateur_id' => (int) $request['utilisateur_id'],
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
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

    public function softDelete(int $userId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE utilisateurs SET deleted_at = :deleted_at, actif = 0, date_modification = :date_modification WHERE id = :id AND deleted_at IS NULL"
        );

        return $statement->execute([
            'deleted_at' => date('Y-m-d H:i:s'),
            'date_modification' => date('Y-m-d H:i:s'),
            'id' => $userId,
        ]);
    }

    public function restore(int $userId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE utilisateurs SET deleted_at = NULL, date_modification = :date_modification WHERE id = :id AND deleted_at IS NOT NULL"
        );

        return $statement->execute([
            'date_modification' => date('Y-m-d H:i:s'),
            'id' => $userId,
        ]);
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    public function trashed(): array
    {
        $statement = $this->pdo->query('
            SELECT u.id, u.nom, u.prenom, u.email, u.actif, u.deleted_at, u.date_creation, r.nom AS role_nom
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.deleted_at IS NOT NULL
            ORDER BY u.deleted_at DESC, u.id DESC
        ');
        return $statement->fetchAll();
    }

    public function findWithDeleted(int $id): ?array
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

    public function isLocked(array $user): bool
    {
        $lockedUntil = $user['locked_until'] ?? null;
        if (!is_string($lockedUntil) || $lockedUntil === '') {
            return false;
        }

        return strtotime($lockedUntil) > time();
    }

    public function recordFailedLogin(int $userId, int $attempts): void
    {
        $newAttempts = $attempts + 1;
        $lockedUntil = null;
        if ($newAttempts >= 5) {
            $lockedUntil = date('Y-m-d H:i:s', time() + 15 * 60);
        }

        $statement = $this->pdo->prepare('UPDATE utilisateurs SET login_attempts = :attempts, locked_until = :locked_until WHERE id = :id');
        $statement->execute([
            'attempts' => $newAttempts,
            'locked_until' => $lockedUntil,
            'id' => $userId,
        ]);
    }

    public function clearLoginAttempts(int $userId): void
    {
        $statement = $this->pdo->prepare('UPDATE utilisateurs SET login_attempts = 0, locked_until = NULL WHERE id = :id');
        $statement->execute(['id' => $userId]);
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $statement = $this->pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :mot_de_passe WHERE id = :id');
        $statement->execute([
            'mot_de_passe' => $passwordHash,
            'id' => $userId,
        ]);
    }

    public function markEmailVerified(int $userId): void
    {
        $statement = $this->pdo->prepare("UPDATE utilisateurs SET email_verifie_le = COALESCE(email_verifie_le, datetime('now')) WHERE id = :id");
        $statement->execute(['id' => $userId]);
    }

    public function createPasswordResetToken(int $userId, int $ttlMinutes = 10): string
    {
        $ttlMinutes = max(1, min(10, $ttlMinutes));
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        // SQLite compare avec datetime('now'), qui est en UTC : on stocke donc aussi en UTC.
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ($ttlMinutes * 60));

        $this->pdo->prepare('DELETE FROM reinitialisations_mot_de_passe WHERE utilisateur_id = :id OR expire_le < datetime("now") OR utilise_le IS NOT NULL')
            ->execute(['id' => $userId]);

        $statement = $this->pdo->prepare('INSERT INTO reinitialisations_mot_de_passe (utilisateur_id, token_hash, expire_le) VALUES (:utilisateur_id, :token_hash, :expire_le)');
        $statement->execute([
            'utilisateur_id' => $userId,
            'token_hash' => $hash,
            'expire_le' => $expiresAt,
        ]);

        return $token;
    }

    public function findValidPasswordResetToken(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $statement = $this->pdo->prepare('
            SELECT pr.*, u.email
            FROM reinitialisations_mot_de_passe pr
            INNER JOIN utilisateurs u ON u.id = pr.utilisateur_id
            WHERE pr.token_hash = :hash
              AND pr.utilise_le IS NULL
              AND pr.expire_le >= datetime("now")
            LIMIT 1
        ');
        $statement->execute(['hash' => $hash]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function consumePasswordResetToken(int $tokenId): void
    {
        $statement = $this->pdo->prepare("UPDATE reinitialisations_mot_de_passe SET utilise_le = datetime('now') WHERE id = :id AND utilise_le IS NULL");
        $statement->execute(['id' => $tokenId]);
    }

    public function countRecentPasswordResetRequestsByEmail(string $email, int $windowMinutes): int
    {
        $statement = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM demandes_reinitialisation_mot_de_passe
            WHERE email = :email
              AND date_demande >= datetime('now', :window)
        ");
        $statement->execute([
            'email' => mb_strtolower(trim($email)),
            'window' => '-' . max(1, $windowMinutes) . ' minutes',
        ]);

        return (int) $statement->fetchColumn();
    }

    public function countRecentPasswordResetRequestsByIp(string $ip, int $windowMinutes): int
    {
        $statement = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM demandes_reinitialisation_mot_de_passe
            WHERE ip = :ip
              AND date_demande >= datetime('now', :window)
        ");
        $statement->execute([
            'ip' => $ip,
            'window' => '-' . max(1, $windowMinutes) . ' minutes',
        ]);

        return (int) $statement->fetchColumn();
    }

    public function recordPasswordResetRequest(string $email, ?string $ip): void
    {
        $this->pdo->exec("DELETE FROM demandes_reinitialisation_mot_de_passe WHERE date_demande < datetime('now', '-1 day')");

        $statement = $this->pdo->prepare('INSERT INTO demandes_reinitialisation_mot_de_passe (email, ip) VALUES (:email, :ip)');
        $statement->execute([
            'email' => mb_strtolower(trim($email)),
            'ip' => $ip !== null && $ip !== '' ? $ip : null,
        ]);
    }

    public function createEmailVerificationToken(int $userId, int $ttlHours = 48): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + ($ttlHours * 3600));

        $this->pdo->prepare('DELETE FROM verifications_email WHERE utilisateur_id = :id OR expire_le < datetime("now") OR verifie_le IS NOT NULL')
            ->execute(['id' => $userId]);

        $statement = $this->pdo->prepare('INSERT INTO verifications_email (utilisateur_id, token_hash, expire_le) VALUES (:utilisateur_id, :token_hash, :expire_le)');
        $statement->execute([
            'utilisateur_id' => $userId,
            'token_hash' => $hash,
            'expire_le' => $expiresAt,
        ]);

        return $token;
    }

    public function findValidEmailVerificationToken(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $statement = $this->pdo->prepare('
            SELECT v.*, u.email
            FROM verifications_email v
            INNER JOIN utilisateurs u ON u.id = v.utilisateur_id
            WHERE v.token_hash = :hash
              AND v.verifie_le IS NULL
              AND v.expire_le >= datetime("now")
            LIMIT 1
        ');
        $statement->execute(['hash' => $hash]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function consumeEmailVerificationToken(int $tokenId): void
    {
        $statement = $this->pdo->prepare("UPDATE verifications_email SET verifie_le = datetime('now') WHERE id = :id AND verifie_le IS NULL");
        $statement->execute(['id' => $tokenId]);
    }
}
