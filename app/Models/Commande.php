<?php

declare(strict_types=1);

namespace App\Models;

use DomainException;
use InvalidArgumentException;
use OutOfBoundsException;
use PDO;
use PDOException;
use Throwable;
use UnexpectedValueException;

class Commande extends BaseModel
{
    protected string $table = 'commandes';

    private const MAX_AMOUNT_CENTS = 999999999999;
    private const OVERDUE_DAYS = 7;

    private const TRANSITION_SOURCES = [
        'validated' => ['draft'],
        'delivered' => ['validated'],
        'cancelled' => ['draft', 'validated'],
    ];

    /**
     * Validation partagée (Partie 5).
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function valider(array $data): array
    {
        $erreurs = [];

        $hasClient = array_key_exists('client', $data) || array_key_exists('client_id', $data);
        if ($hasClient) {
            $client = $data['client'] ?? $data['client_id'] ?? null;
            if ($client === null || $client === '' || (is_string($client) && trim($client) === '')) {
                $erreurs['client'] = 'obligatoire';
            }
        }

        $hasPv = array_key_exists('point_vente', $data) || array_key_exists('point_vente_id', $data);
        if ($hasPv) {
            $pointVente = $data['point_vente'] ?? $data['point_vente_id'] ?? null;
            if ($pointVente === null || $pointVente === '' || (is_string($pointVente) && trim($pointVente) === '')) {
                $erreurs['point_vente'] = 'obligatoire';
            }
        }

        $hasMontant = array_key_exists('montant', $data) || array_key_exists('montant_total', $data);
        if ($hasMontant) {
            $montant = $data['montant'] ?? $data['montant_total'] ?? null;
            if ($montant === null || $montant === '') {
                $erreurs['montant'] = 'entier positif attendu';
            } elseif (!is_numeric($montant)) {
                $erreurs['montant'] = 'entier positif attendu';
            } else {
                $n = (float) $montant;
                if ($n < 0 || floor($n) != $n) {
                    $erreurs['montant'] = 'entier positif attendu';
                }
            }
        }

        $statut = $data['statut'] ?? null;
        if ($statut !== null && $statut !== '') {
            $statutsAutorises = ['draft', 'validated', 'delivered', 'cancelled', 'en_attente', 'payee', 'payé', 'livree', 'annulee'];
            if (!in_array(strtolower(trim((string) $statut)), $statutsAutorises, true)) {
                $erreurs['statut'] = 'parmi une liste autorisée';
            }
        }

        $date = $data['date_cmd'] ?? $data['date_commande'] ?? null;
        if ($date !== null && $date !== '') {
            if (!is_string($date) || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1) {
                $erreurs['date_cmd'] = 'format AAAA-MM-JJ attendu';
            } else {
                [$annee, $mois, $jour] = array_map('intval', explode('-', $date));
                if (!checkdate($mois, $jour, $annee)) {
                    $erreurs['date_cmd'] = 'format AAAA-MM-JJ attendu';
                }
            }
        }

        return $erreurs;
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     */
    public function createOrder(
        int $clientId,
        int $pointVenteId,
        array $lines,
        int $creatorId,
        ?string $idempotencyKey = null
    ): int {
        if ($clientId < 1 || $pointVenteId < 1 || $creatorId < 1) {
            throw new InvalidArgumentException('Le client, le point de vente et le créateur sont obligatoires.');
        }
        if ($idempotencyKey !== null && preg_match('/\A[a-f0-9]{64}\z/', $idempotencyKey) !== 1) {
            throw new InvalidArgumentException('La clé de création de commande est invalide.');
        }

        $this->pdo->beginTransaction();
        try {
            if ($idempotencyKey !== null) {
                $existingOrderId = $this->findOrderIdByIdempotencyKey($idempotencyKey, $creatorId);
                if ($existingOrderId !== null) {
                    $this->pdo->commit();
                    return $existingOrderId;
                }
            }

            $this->assertActiveClient($clientId);
            $this->assertActivePointVente($pointVenteId);
            $normalizedLines = $this->normalizeLines($lines, []);
            $totalCents = $this->sumLineAmounts($normalizedLines);

            $orderId = $this->create([
                'numero_commande' => 'CMD-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(5))),
                'client_id' => $clientId,
                'utilisateur_id' => $creatorId,
                'point_vente_id' => $pointVenteId,
                'montant_total' => '0.00',
                'montant_reduction' => '0.00',
                'montant_net' => '0.00',
                'statut' => 'draft',
                'idempotency_key' => $idempotencyKey,
            ]);

            $this->insertLines($orderId, $normalizedLines);
            $this->recalculateTotals($orderId, $totalCents);
            $this->pdo->commit();

            return $orderId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($idempotencyKey !== null && $exception instanceof PDOException) {
                $existingOrderId = $this->findOrderIdByIdempotencyKey($idempotencyKey, $creatorId);
                if ($existingOrderId !== null) {
                    return $existingOrderId;
                }
            }
            throw $exception;
        }
    }

    private function findOrderIdByIdempotencyKey(string $idempotencyKey, int $creatorId): ?int
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM commandes WHERE idempotency_key = :key AND utilisateur_id = :creator_id'
        );
        $statement->execute(['key' => $idempotencyKey, 'creator_id' => $creatorId]);
        $orderId = $statement->fetchColumn();

        return $orderId === false ? null : (int) $orderId;
    }

    /**
     * Replace all draft lines. Existing products keep their original price snapshots.
     *
     * @param array<int, array<string, mixed>> $lines
     */
    public function replaceLines(int $orderId, array $lines, int $actorId, string $role): void
    {
        $this->pdo->beginTransaction();
        try {
            $order = $this->findById($orderId);
            if ($order === null) {
                throw new OutOfBoundsException('Commande introuvable.');
            }
            $this->assertCanEdit($order, $actorId, $role);
            if ($order['statut'] !== 'draft') {
                throw new UnexpectedValueException('Seules les commandes en brouillon peuvent être modifiées.');
            }

            $existingPrices = [];
            foreach ($order['lignes'] as $line) {
                $existingPrices[(int) $line['produit_id']] = $this->toCents($line['prix_unitaire']);
            }
            $normalizedLines = $this->normalizeLines($lines, $existingPrices);
            $totalCents = $this->sumLineAmounts($normalizedLines);

            $delete = $this->pdo->prepare('DELETE FROM details_commandes WHERE commande_id = :commande_id');
            $delete->execute(['commande_id' => $orderId]);
            $this->insertLines($orderId, $normalizedLines);
            $this->recalculateTotals($orderId, $totalCents);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function changeStatus(int $orderId, string $newStatus, int $actorId, string $role): void
    {
        $newStatus = strtolower(trim($newStatus));
        if (!array_key_exists($newStatus, self::TRANSITION_SOURCES)) {
            throw new InvalidArgumentException('Le statut demandé est invalide.');
        }

        $this->pdo->beginTransaction();
        try {
            $order = $this->findById($orderId);
            if ($order === null) {
                throw new OutOfBoundsException('Commande introuvable.');
            }

            $isManager = in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE'], true);
            if ($newStatus === 'validated') {
                $this->assertCanEdit($order, $actorId, $role);
            } elseif ($newStatus === 'delivered') {
                if (!$isManager) {
                    throw new DomainException('Seul un gestionnaire peut livrer une commande.');
                }
            } else {
                if (!$isManager) {
                    throw new DomainException('Seul un gestionnaire peut annuler une commande.');
                }
            }

            if (!in_array($order['statut'], self::TRANSITION_SOURCES[$newStatus], true)) {
                throw new UnexpectedValueException('Cette transition de statut n’est pas autorisée.');
            }

            $statement = $this->pdo->prepare('
                UPDATE commandes
                SET statut = :statut
                WHERE id = :id AND statut = :ancien_statut
            ');
            $statement->execute([
                'statut' => $newStatus,
                'id' => $orderId,
                'ancien_statut' => $order['statut'],
            ]);
            if ($statement->rowCount() !== 1) {
                throw new UnexpectedValueException('La commande a changé pendant la mise à jour.');
            }

            (new HistoriqueStatutCommande($this->pdo))->log(
                $orderId,
                (string) $order['statut'],
                $newStatus,
                $actorId
            );

            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listVisible(
        int $userId,
        string $role,
        int $limit = 50,
        int $offset = 0,
        string $search = '',
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        string $sort = 'date_commande',
        string $direction = 'desc',
        bool $overdue = false
    ): array {
        [$where, $params] = $this->listingConditions(
            $userId,
            $role,
            $search,
            $status,
            $dateFrom,
            $dateTo,
            $overdue
        );
        $params['limit'] = min(100, max(1, $limit));
        $params['offset'] = max(0, $offset);

        return $this->fetchOrders($where, $params, true, $sort, $direction);
    }

    public function countVisible(
        int $userId,
        string $role,
        string $search = '',
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        bool $overdue = false
    ): int {
        [$where, $params] = $this->listingConditions(
            $userId,
            $role,
            $search,
            $status,
            $dateFrom,
            $dateTo,
            $overdue
        );
        $statement = $this->pdo->prepare('
            SELECT COUNT(*)
            FROM commandes c
            INNER JOIN utilisateurs client ON client.id = c.client_id
            ' . $where
        );
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function countOverdue(): int
    {
        $statement = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM commandes
            WHERE statut IN ('draft', 'validated')
              AND date(date_commande) <= date('now', :cutoff)
        ");
        $statement->execute(['cutoff' => '-' . self::OVERDUE_DAYS . ' days']);

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $params = [];
        $where = '';
        if ($statut !== null && $statut !== '') {
            $where = 'WHERE c.statut = :statut';
            $params['statut'] = $statut;
        }
        $sql = '
            SELECT c.*,
                   client.nom AS client_nom,
                   client.prenom AS client_prenom,
                   client.email AS client_email,
                   client.telephone AS client_telephone,
                   creator.nom AS createur_nom,
                   creator.prenom AS createur_prenom,
                   pv.nom AS point_vente_nom
            FROM commandes c
            INNER JOIN utilisateurs client ON client.id = c.client_id
            LEFT JOIN utilisateurs creator ON creator.id = c.utilisateur_id
            INNER JOIN points_vente pv ON pv.id = c.point_vente_id
            ' . $where . '
            ORDER BY c.id ASC
        ';
        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
            $params['limite'] = max(1, $limite);
            $params['decalage'] = max(0, $decalage);
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll();
        if ($rows === []) {
            return [];
        }
        $linesByOrder = (new DetailCommande($this->pdo))->findGroupedWithProducts(
            array_map(static fn(array $row): int => (int) $row['id'], $rows)
        );
        foreach ($rows as &$row) {
            $row['client'] = [
                'id' => (int) $row['client_id'],
                'nom' => $row['client_nom'],
                'prenom' => $row['client_prenom'],
                'email' => $row['client_email'],
                'telephone' => $row['client_telephone'],
            ];
            $row['createur'] = $row['utilisateur_id'] === null ? null : [
                'id' => (int) $row['utilisateur_id'],
                'nom' => $row['createur_nom'],
                'prenom' => $row['createur_prenom'],
            ];
            $row['point_vente'] = [
                'id' => (int) $row['point_vente_id'],
                'nom' => $row['point_vente_nom'],
            ];
            $row['lignes'] = $linesByOrder[(int) $row['id']] ?? [];
            unset(
                $row['client_nom'],
                $row['client_prenom'],
                $row['client_email'],
                $row['client_telephone'],
                $row['createur_nom'],
                $row['createur_prenom'],
                $row['point_vente_nom']
            );
        }
        unset($row);
        return $rows;
    }

    public function compter(?string $statut = null): int
    {
        $params = [];
        $where = '';
        if ($statut !== null && $statut !== '') {
            $where = 'WHERE statut = :statut';
            $params['statut'] = $statut;
        }
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM commandes ' . $where);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findVisible(int $orderId, int $userId, string $role): ?array
    {
        [$scope, $params] = $this->visibilityCondition($userId, $role);
        $params['order_id'] = $orderId;
        $where = $scope === '' ? 'WHERE c.id = :order_id' : $scope . ' AND c.id = :order_id';
        $orders = $this->fetchOrders($where, $params, false);

        return $orders[0] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $orderId): ?array
    {
        $orders = $this->fetchOrders('WHERE c.id = :order_id', ['order_id' => $orderId], false);
        return $orders[0] ?? null;
    }

    /**
     * Totaux d'une liste de commandes filtrée (mêmes règles que la liste web).
     *
     * @return array{orders_count: int, total_net: string, total_net_active: string}
     */
    public function visibleTotals(
        int $userId,
        string $role,
        string $search = '',
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        [$where, $params] = $this->listingConditions(
            $userId,
            $role,
            $search,
            $status,
            $dateFrom,
            $dateTo
        );

        $statement = $this->pdo->prepare('
            SELECT COUNT(*) AS orders_count,
                   COALESCE(SUM(c.montant_net), 0) AS total_net,
                   COALESCE(SUM(CASE WHEN c.statut = \'cancelled\' THEN 0 ELSE c.montant_net END), 0) AS total_net_active
            FROM commandes c
            INNER JOIN utilisateurs client ON client.id = c.client_id
            ' . $where
        );
        $statement->execute($params);
        $row = $statement->fetch() ?: [];

        return [
            'orders_count' => (int) ($row['orders_count'] ?? 0),
            'total_net' => $this->fromCents($this->aggregateToCents($row['total_net'] ?? 0)),
            'total_net_active' => $this->fromCents($this->aggregateToCents($row['total_net_active'] ?? 0)),
        ];
    }

    /**
     * Indicateurs du tableau de bord pour une période donnée.
     *
     * Le chiffre d'affaires comptabilise uniquement les commandes livrées.
     * Le total net reprend, lui, toutes les commandes de la période (comme la liste).
     *
     * @return array{
     *     orders_count: int,
     *     total_net: string,
     *     delivered_count: int,
     *     delivered_net: string,
     *     pending_count: int,
     *     cancelled_count: int,
     *     average_basket: string
     * }
     */
    public function dashboardSummary(
        int $userId,
        string $role,
        string $dateFrom,
        string $dateTo
    ): array {
        [$where, $params] = $this->listingConditions(
            $userId,
            $role,
            '',
            null,
            $dateFrom,
            $dateTo
        );

        $statement = $this->pdo->prepare('
            SELECT COUNT(*) AS orders_count,
                   COALESCE(SUM(c.montant_net), 0) AS total_net,
                   COALESCE(SUM(CASE WHEN c.statut = \'delivered\' THEN 1 ELSE 0 END), 0) AS delivered_count,
                   COALESCE(SUM(CASE WHEN c.statut = \'delivered\' THEN c.montant_net ELSE 0 END), 0) AS delivered_net,
                   COALESCE(SUM(CASE WHEN c.statut IN (\'draft\', \'validated\') THEN 1 ELSE 0 END), 0) AS pending_count,
                   COALESCE(SUM(CASE WHEN c.statut = \'cancelled\' THEN 1 ELSE 0 END), 0) AS cancelled_count
            FROM commandes c
            INNER JOIN utilisateurs client ON client.id = c.client_id
            ' . $where
        );
        $statement->execute($params);
        $row = $statement->fetch() ?: [];

        $deliveredCount = (int) ($row['delivered_count'] ?? 0);
        $deliveredNetCents = $this->aggregateToCents($row['delivered_net'] ?? 0);
        $averageCents = $deliveredCount > 0
            ? (int) round($deliveredNetCents / $deliveredCount)
            : 0;

        return [
            'orders_count' => (int) ($row['orders_count'] ?? 0),
            'total_net' => $this->fromCents($this->aggregateToCents($row['total_net'] ?? 0)),
            'delivered_count' => $deliveredCount,
            'delivered_net' => $this->fromCents($deliveredNetCents),
            'pending_count' => (int) ($row['pending_count'] ?? 0),
            'cancelled_count' => (int) ($row['cancelled_count'] ?? 0),
            'average_basket' => $this->fromCents($averageCents),
        ];
    }

    /**
     * Série journalière utilisée par le graphique du tableau de bord.
     *
     * @return array<string, array{orders: int, revenue: string, pending: int}> clé = Y-m-d
     */
    public function dashboardDailySeries(
        int $userId,
        string $role,
        string $dateFrom,
        string $dateTo
    ): array {
        [$where, $params] = $this->listingConditions(
            $userId,
            $role,
            '',
            null,
            $dateFrom,
            $dateTo
        );

        $statement = $this->pdo->prepare('
            SELECT date(c.date_commande) AS jour,
                   COUNT(*) AS orders_count,
                   COALESCE(SUM(CASE WHEN c.statut = \'delivered\' THEN c.montant_net ELSE 0 END), 0) AS revenue_net,
                   COALESCE(SUM(CASE WHEN c.statut IN (\'draft\', \'validated\') THEN 1 ELSE 0 END), 0) AS pending_count
            FROM commandes c
            INNER JOIN utilisateurs client ON client.id = c.client_id
            ' . $where . '
            GROUP BY date(c.date_commande)
            ORDER BY jour ASC
        ');
        $statement->execute($params);

        $series = [];
        foreach ($statement->fetchAll() as $row) {
            $series[(string) $row['jour']] = [
                'orders' => (int) $row['orders_count'],
                'revenue' => $this->fromCents($this->aggregateToCents($row['revenue_net'] ?? 0)),
                'pending' => (int) $row['pending_count'],
            ];
        }

        return $series;
    }

    /**
     * @return array{0: string, 1: array<string, int>}
     */
    private function visibilityCondition(int $userId, string $role): array
    {
        if (in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE'], true)) {
            return ['', []];
        }
        if ($role === 'UTILISATEUR') {
            return ['WHERE c.utilisateur_id = :user_id', ['user_id' => $userId]];
        }
        if ($role === 'CLIENT') {
            return ['WHERE c.client_id = :user_id', ['user_id' => $userId]];
        }

        throw new DomainException('Vous ne pouvez pas consulter les commandes.');
    }

    /**
     * @param array<string, int> $params
     * @return array<int, array<string, mixed>>
     */
    private function fetchOrders(
        string $where,
        array $params,
        bool $paginate,
        string $sort = 'date_commande',
        string $direction = 'desc'
    ): array {
        $sortColumns = [
            'numero_commande' => 'c.numero_commande',
            'date_commande' => 'c.date_commande',
            'statut' => 'c.statut',
            'montant_net' => 'c.montant_net',
            'client' => 'client.nom',
        ];
        $orderBy = $sortColumns[$sort] ?? $sortColumns['date_commande'];
        $orderDirection = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';

        $sql = '
            SELECT c.*,
                   client.nom AS client_nom,
                   client.prenom AS client_prenom,
                   client.email AS client_email,
                   client.telephone AS client_telephone,
                   creator.nom AS createur_nom,
                   creator.prenom AS createur_prenom,
                   pv.nom AS point_vente_nom
            FROM commandes c
            INNER JOIN utilisateurs client ON client.id = c.client_id
            LEFT JOIN utilisateurs creator ON creator.id = c.utilisateur_id
            INNER JOIN points_vente pv ON pv.id = c.point_vente_id
            ' . $where . '
            ORDER BY ' . $orderBy . ' ' . $orderDirection . ', c.id DESC
        ';
        if ($paginate) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll();
        if ($rows === []) {
            return [];
        }

        $linesByOrder = (new DetailCommande($this->pdo))->findGroupedWithProducts(
            array_map(static fn(array $row): int => (int) $row['id'], $rows)
        );

        foreach ($rows as &$row) {
            $row['client'] = [
                'id' => (int) $row['client_id'],
                'nom' => $row['client_nom'],
                'prenom' => $row['client_prenom'],
                'email' => $row['client_email'],
                'telephone' => $row['client_telephone'],
            ];
            $row['createur'] = $row['utilisateur_id'] === null ? null : [
                'id' => (int) $row['utilisateur_id'],
                'nom' => $row['createur_nom'],
                'prenom' => $row['createur_prenom'],
            ];
            $row['point_vente'] = [
                'id' => (int) $row['point_vente_id'],
                'nom' => $row['point_vente_nom'],
            ];
            $row['lignes'] = $linesByOrder[(int) $row['id']] ?? [];
            unset(
                $row['client_nom'],
                $row['client_prenom'],
                $row['client_email'],
                $row['client_telephone'],
                $row['createur_nom'],
                $row['createur_prenom'],
                $row['point_vente_nom']
            );
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function listingConditions(
        int $userId,
        string $role,
        string $search,
        ?string $status,
        ?string $dateFrom,
        ?string $dateTo,
        bool $overdue = false
    ): array {
        [$where, $params] = $this->visibilityCondition($userId, $role);
        $conditions = [];

        if ($search !== '') {
            $conditions[] = '(
                c.numero_commande LIKE :search_number
                OR client.nom LIKE :search_name
                OR COALESCE(client.prenom, \'\') LIKE :search_first_name
                OR client.email LIKE :search_email
                OR EXISTS (
                    SELECT 1
                    FROM details_commandes search_line
                    INNER JOIN produits search_product ON search_product.id = search_line.produit_id
                    WHERE search_line.commande_id = c.id
                      AND (search_product.nom LIKE :search_product_name
                           OR search_product.reference LIKE :search_product_reference)
                )
            )';
            $pattern = '%' . $search . '%';
            $params['search_number'] = $pattern;
            $params['search_name'] = $pattern;
            $params['search_first_name'] = $pattern;
            $params['search_email'] = $pattern;
            $params['search_product_name'] = $pattern;
            $params['search_product_reference'] = $pattern;
        }

        if ($status !== null) {
            $conditions[] = 'c.statut = :status';
            $params['status'] = $status;
        }
        if ($dateFrom !== null) {
            $conditions[] = 'date(c.date_commande) >= :date_from';
            $params['date_from'] = $dateFrom;
        }
        if ($dateTo !== null) {
            $conditions[] = 'date(c.date_commande) <= :date_to';
            $params['date_to'] = $dateTo;
        }
        if ($overdue) {
            $conditions[] = "c.statut IN ('draft', 'validated')";
            $conditions[] = "date(c.date_commande) <= date('now', '-" . self::OVERDUE_DAYS . " days')";
        }

        if ($conditions !== []) {
            $where .= ($where === '' ? 'WHERE ' : ' AND ') . implode(' AND ', $conditions);
        }

        return [$where, $params];
    }

    private function assertCanEdit(array $order, int $actorId, string $role): void
    {
        if (in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE'], true)) {
            return;
        }
        if ($role === 'UTILISATEUR' && (int) $order['utilisateur_id'] === $actorId) {
            return;
        }

        throw new DomainException('Vous ne pouvez modifier que vos propres commandes.');
    }

    private function assertActiveClient(int $clientId): void
    {
        $statement = $this->pdo->prepare('
            SELECT u.id
            FROM utilisateurs u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id AND u.actif = 1 AND r.nom = :role
            LIMIT 1
        ');
        $statement->execute(['id' => $clientId, 'role' => 'CLIENT']);
        if ($statement->fetchColumn() === false) {
            throw new InvalidArgumentException('Le client est introuvable ou inactif.');
        }
    }

    private function assertActivePointVente(int $pointVenteId): void
    {
        $statement = $this->pdo->prepare('
            SELECT id FROM points_vente WHERE id = :id AND actif = 1 LIMIT 1
        ');
        $statement->execute(['id' => $pointVenteId]);
        if ($statement->fetchColumn() === false) {
            throw new InvalidArgumentException('Le point de vente est introuvable ou inactif.');
        }
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     * @param array<int, int> $existingPrices
     * @return array<int, array{produit_id: int, quantite: int, prix_cents: int, sous_total_cents: int}>
     */
    private function normalizeLines(array $lines, array $existingPrices): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Une commande doit contenir au moins une ligne.');
        }

        $normalized = [];
        $seenProducts = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                throw new InvalidArgumentException('Chaque ligne doit contenir un produit et une quantité.');
            }
            $productId = filter_var($line['produit_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($line['quantite'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
                throw new InvalidArgumentException('Chaque ligne doit avoir un produit valide et une quantité entière positive.');
            }
            if (isset($seenProducts[$productId])) {
                throw new InvalidArgumentException('Un produit ne peut apparaître qu’une seule fois dans une commande.');
            }
            $seenProducts[$productId] = true;

            if (isset($existingPrices[$productId])) {
                $priceCents = $existingPrices[$productId];
            } else {
                $product = $this->pdo->prepare('
                    SELECT prix_vente
                    FROM produits
                    WHERE id = :id AND actif = 1
                    LIMIT 1
                ');
                $product->execute(['id' => $productId]);
                $price = $product->fetchColumn();
                if ($price === false) {
                    throw new InvalidArgumentException('Un produit sélectionné est introuvable ou inactif.');
                }
                $priceCents = $this->toCents($price);
            }

            if ($quantity > intdiv(self::MAX_AMOUNT_CENTS, max(1, $priceCents))) {
                throw new InvalidArgumentException('Le sous-total dépasse le montant maximum autorisé.');
            }
            $subtotalCents = $priceCents * $quantity;
            $normalized[] = [
                'produit_id' => (int) $productId,
                'quantite' => (int) $quantity,
                'prix_cents' => $priceCents,
                'sous_total_cents' => $subtotalCents,
            ];
        }

        return $normalized;
    }

    /**
     * @param array<int, array{produit_id: int, quantite: int, prix_cents: int, sous_total_cents: int}> $lines
     */
    private function insertLines(int $orderId, array $lines): void
    {
        $statement = $this->pdo->prepare('
            INSERT INTO details_commandes (
                commande_id, produit_id, quantite, prix_unitaire, sous_total
            ) VALUES (
                :commande_id, :produit_id, :quantite, :prix_unitaire, :sous_total
            )
        ');
        foreach ($lines as $line) {
            $statement->execute([
                'commande_id' => $orderId,
                'produit_id' => $line['produit_id'],
                'quantite' => $line['quantite'],
                'prix_unitaire' => $this->fromCents($line['prix_cents']),
                'sous_total' => $this->fromCents($line['sous_total_cents']),
            ]);
        }
    }

    /**
     * @param array<int, array{produit_id: int, quantite: int, prix_cents: int, sous_total_cents: int}> $lines
     */
    private function sumLineAmounts(array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            if ($line['sous_total_cents'] > self::MAX_AMOUNT_CENTS - $total) {
                throw new InvalidArgumentException('Le total de la commande dépasse le montant maximum autorisé.');
            }
            $total += $line['sous_total_cents'];
        }

        return $total;
    }

    private function recalculateTotals(int $orderId, int $totalCents): void
    {
        $statement = $this->pdo->prepare('
            SELECT montant_reduction FROM commandes WHERE id = :id
        ');
        $statement->execute(['id' => $orderId]);
        $discountCents = $this->toCents($statement->fetchColumn());
        $netCents = max(0, $totalCents - $discountCents);

        $update = $this->pdo->prepare('
            UPDATE commandes
            SET montant_total = :total, montant_net = :net
            WHERE id = :id
        ');
        $update->execute([
            'total' => $this->fromCents($totalCents),
            'net' => $this->fromCents($netCents),
            'id' => $orderId,
        ]);
    }

    /**
     * Convertit un agrégat SQL (INTEGER ou REAL) en centimes sans rejeter
     * les arrondis flottants renvoyés par SUM() sur SQLite.
     */
    private function aggregateToCents(mixed $amount): int
    {
        if (is_int($amount)) {
            return max(0, $amount * 100);
        }
        if (!is_numeric((string) $amount)) {
            return 0;
        }

        return max(0, (int) round((float) $amount * 100));
    }

    private function toCents(mixed $amount): int
    {
        $value = trim((string) $amount);
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $value)) {
            throw new InvalidArgumentException('Un montant enregistré est invalide.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        if (strlen($whole) > 10) {
            throw new InvalidArgumentException('Le montant dépasse la limite autorisée.');
        }
        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        if ($cents > self::MAX_AMOUNT_CENTS) {
            throw new InvalidArgumentException('Le montant dépasse la limite autorisée.');
        }

        return $cents;
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
