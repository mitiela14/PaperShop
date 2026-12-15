<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;
use Throwable;

final class OrderSchema
{
    public static function migrate(PDO $pdo): void
    {
        $columns = [];
        foreach ($pdo->query('PRAGMA table_info("commandes")')->fetchAll() as $column) {
            $columns[$column['name']] = strtoupper(str_replace(' ', '', (string) $column['type']));
        }

        if ($columns === []) {
            return;
        }

        $detailsColumns = [];
        foreach ($pdo->query('PRAGMA table_info("details_commandes")')->fetchAll() as $column) {
            $detailsColumns[$column['name']] = strtoupper(str_replace(' ', '', (string) $column['type']));
        }
        if ($detailsColumns === []) {
            throw new RuntimeException('La table des lignes de commande est introuvable.');
        }

        $tableSql = $pdo->query("
            SELECT name, sql
            FROM sqlite_master
            WHERE type = 'table' AND name IN ('commandes', 'details_commandes')
        ")->fetchAll(PDO::FETCH_KEY_PAIR);
        $orderSql = strtolower((string) ($tableSql['commandes'] ?? ''));
        $needsMigration = ($columns['montant_total'] ?? '') !== 'DECIMAL(12,2)'
            || ($columns['montant_reduction'] ?? '') !== 'DECIMAL(12,2)'
            || ($columns['montant_net'] ?? '') !== 'DECIMAL(12,2)'
            || ($detailsColumns['prix_unitaire'] ?? '') !== 'DECIMAL(12,2)'
            || ($detailsColumns['sous_total'] ?? '') !== 'DECIMAL(12,2)'
            || strpos($orderSql, "'delivered'") === false;

        if (!$needsMigration) {
            self::ensureIdempotencyKey($pdo, $columns);
            return;
        }
        if ($pdo->inTransaction()) {
            throw new RuntimeException('La migration des commandes ne peut pas démarrer pendant une transaction.');
        }

        $pdo->exec('PRAGMA foreign_keys = OFF');
        try {
            $pdo->beginTransaction();
            $pdo->exec("
                CREATE TABLE commandes_migration (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    numero_commande TEXT NOT NULL UNIQUE,
                    client_id INTEGER NOT NULL,
                    utilisateur_id INTEGER,
                    point_vente_id INTEGER NOT NULL,
                    date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
                    montant_total DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    montant_reduction DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    montant_net DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    statut TEXT NOT NULL DEFAULT 'draft',
                    idempotency_key TEXT,
                    FOREIGN KEY (client_id) REFERENCES utilisateurs(id),
                    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
                    FOREIGN KEY (point_vente_id) REFERENCES points_vente(id),
                    CHECK (montant_total >= 0),
                    CHECK (montant_reduction >= 0),
                    CHECK (montant_net >= 0),
                    CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled'))
                )
            ");
            $idempotencySelect = isset($columns['idempotency_key']) ? 'idempotency_key' : 'NULL';
            $pdo->exec("
                INSERT INTO commandes_migration (
                    id, numero_commande, client_id, utilisateur_id, point_vente_id,
                    date_commande, montant_total, montant_reduction, montant_net, statut,
                    idempotency_key
                )
                SELECT
                    id, numero_commande, client_id, utilisateur_id, point_vente_id,
                    date_commande, montant_total, montant_reduction, montant_net,
                    CASE UPPER(statut)
                        WHEN 'BROUILLON' THEN 'draft'
                        WHEN 'DRAFT' THEN 'draft'
                        WHEN 'VALIDEE' THEN 'validated'
                        WHEN 'VALIDATED' THEN 'validated'
                        WHEN 'LIVREE' THEN 'delivered'
                        WHEN 'DELIVERED' THEN 'delivered'
                        WHEN 'ANNULEE' THEN 'cancelled'
                        WHEN 'CANCELLED' THEN 'cancelled'
                        ELSE LOWER(statut)
                    END,
                    {$idempotencySelect}
                FROM commandes
            ");
            $pdo->exec("
                CREATE TABLE details_commandes_migration (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    commande_id INTEGER NOT NULL,
                    produit_id INTEGER NOT NULL,
                    quantite INTEGER NOT NULL,
                    prix_unitaire DECIMAL(12, 2) NOT NULL,
                    sous_total DECIMAL(12, 2) NOT NULL,
                    FOREIGN KEY (commande_id) REFERENCES commandes(id),
                    FOREIGN KEY (produit_id) REFERENCES produits(id),
                    CHECK (quantite > 0),
                    CHECK (prix_unitaire >= 0),
                    CHECK (sous_total >= 0)
                )
            ");
            $pdo->exec("
                INSERT INTO details_commandes_migration (
                    id, commande_id, produit_id, quantite, prix_unitaire, sous_total
                )
                SELECT id, commande_id, produit_id, quantite, prix_unitaire, sous_total
                FROM details_commandes
            ");

            $pdo->exec('DROP TABLE details_commandes');
            $pdo->exec('DROP TABLE commandes');
            $pdo->exec('ALTER TABLE commandes_migration RENAME TO commandes');
            $pdo->exec('ALTER TABLE details_commandes_migration RENAME TO details_commandes');
            self::createIndexes($pdo);
            if ($pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
                throw new RuntimeException('La migration des commandes a créé une référence invalide.');
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        } finally {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }

        self::ensureIdempotencyKey($pdo, ['idempotency_key' => 'TEXT']);
    }

    /**
     * @param array<string, string> $columns
     */
    private static function ensureIdempotencyKey(PDO $pdo, array $columns): void
    {
        if (!isset($columns['idempotency_key'])) {
            $pdo->exec('ALTER TABLE commandes ADD COLUMN idempotency_key TEXT');
        }
        $pdo->exec(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_commandes_idempotency_key '
            . 'ON commandes(idempotency_key)'
        );
    }

    private static function createIndexes(PDO $pdo): void
    {
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_commandes_client ON commandes(client_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_commandes_utilisateur ON commandes(utilisateur_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_commandes_point_vente ON commandes(point_vente_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_commandes_date ON commandes(date_commande)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_commandes_statut ON commandes(statut)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_details_commandes_commande ON details_commandes(commande_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_details_commandes_produit ON details_commandes(produit_id)');
    }
}
