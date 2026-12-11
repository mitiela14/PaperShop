<?php

declare(strict_types=1);

namespace App\Models;

class HistoriqueAction extends BaseModel
{
    protected string $table = 'historique_actions';

    /**
     * @param array<string,mixed> $details
     */
    public function log(?int $userId, string $action, string $tableConcernee, ?int $enregistrementId = null, array $details = []): void
    {
        $this->create([
            'utilisateur_id' => $userId,
            'action' => $action,
            'table_concernee' => $tableConcernee,
            'enregistrement_id' => $enregistrementId,
            'details' => $details === [] ? null : json_encode(
                $details,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ),
        ]);
    }
}
