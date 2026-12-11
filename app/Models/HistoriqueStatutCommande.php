<?php

declare(strict_types=1);

namespace App\Models;

class HistoriqueStatutCommande extends BaseModel
{
    protected string $table = 'historique_statuts_commandes';

    public function log(int $commandeId, string $ancienStatut, string $nouveauStatut, ?int $utilisateurId): void
    {
        $statement = $this->pdo->prepare('
            INSERT INTO historique_statuts_commandes
                (commande_id, ancien_statut, nouveau_statut, utilisateur_id, date_changement)
            VALUES
                (:commande_id, :ancien_statut, :nouveau_statut, :utilisateur_id, CURRENT_TIMESTAMP)
        ');
        $statement->execute([
            'commande_id' => $commandeId,
            'ancien_statut' => $ancienStatut,
            'nouveau_statut' => $nouveauStatut,
            'utilisateur_id' => $utilisateurId,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByCommande(int $commandeId): array
    {
        $statement = $this->pdo->prepare('
            SELECT h.*,
                   u.nom AS utilisateur_nom,
                   u.prenom AS utilisateur_prenom,
                   u.email AS utilisateur_email
            FROM historique_statuts_commandes h
            LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id
            WHERE h.commande_id = :commande_id
            ORDER BY h.date_changement ASC, h.id ASC
        ');
        $statement->execute(['commande_id' => $commandeId]);

        return $statement->fetchAll();
    }
}
