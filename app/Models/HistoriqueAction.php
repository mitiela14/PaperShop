<?php

declare(strict_types=1);

namespace App\Models;

class HistoriqueAction extends BaseModel
{
    protected string $table = 'historique_actions';

    /**
     * @param array<string,mixed> $details
     */
    public function log(?int $userId, string $action, string $entite, ?int $entiteId = null, array $details = []): void
    {
        $this->create([
            'utilisateur_id' => $userId,
            'action' => $action,
            'entite' => $entite,
            'entite_id' => $entiteId,
            'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}
