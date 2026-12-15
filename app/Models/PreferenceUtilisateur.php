<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

class PreferenceUtilisateur extends BaseModel
{
    protected string $table = 'preferences_utilisateur';

    public function languageForUser(int $userId): string
    {
        $statement = $this->pdo->prepare('
            SELECT langue
            FROM preferences_utilisateur
            WHERE utilisateur_id = :utilisateur_id
            LIMIT 1
        ');
        $statement->execute(['utilisateur_id' => $userId]);
        $language = $statement->fetchColumn();

        return \is_string($language) ? $language : 'fr';
    }

    public function saveLanguage(int $userId, string $language): void
    {
        if (!\in_array($language, ['fr', 'en'], true)) {
            throw new InvalidArgumentException('La langue sélectionnée est invalide.');
        }

        $statement = $this->pdo->prepare('
            INSERT INTO preferences_utilisateur (utilisateur_id, langue, date_modification)
            VALUES (:utilisateur_id, :langue, CURRENT_TIMESTAMP)
            ON CONFLICT(utilisateur_id) DO UPDATE SET
                langue = excluded.langue,
                date_modification = CURRENT_TIMESTAMP
        ');
        $statement->execute([
            'utilisateur_id' => $userId,
            'langue' => $language,
        ]);
    }

    public function notificationsEnabledForUser(int $userId): bool
    {
        $statement = $this->pdo->prepare('
            SELECT notifications_actives
            FROM preferences_utilisateur
            WHERE utilisateur_id = :utilisateur_id
            LIMIT 1
        ');
        $statement->execute(['utilisateur_id' => $userId]);
        $enabled = $statement->fetchColumn();

        return $enabled === false || (int) $enabled === 1;
    }

    public function saveNotificationsEnabled(int $userId, bool $enabled): void
    {
        $statement = $this->pdo->prepare('
            INSERT INTO preferences_utilisateur (utilisateur_id, notifications_actives, date_modification)
            VALUES (:utilisateur_id, :notifications_actives, CURRENT_TIMESTAMP)
            ON CONFLICT(utilisateur_id) DO UPDATE SET
                notifications_actives = excluded.notifications_actives,
                date_modification = CURRENT_TIMESTAMP
        ');
        $statement->execute([
            'utilisateur_id' => $userId,
            'notifications_actives' => $enabled ? 1 : 0,
        ]);
    }
}
