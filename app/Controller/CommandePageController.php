<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Commande;
use App\Models\HistoriqueStatutCommande;
use App\Models\PointVente;
use App\Models\Produit;
use App\Models\Utilisateur;
use App\Support\Auth;
use App\Support\Csrf;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use OutOfBoundsException;
use PDOException;
use UnexpectedValueException;

class CommandePageController
{
    private Commande $commandes;
    private Utilisateur $utilisateurs;
    private PointVente $pointsVente;
    private Produit $produits;
    private HistoriqueStatutCommande $historiqueStatuts;

    public function __construct()
    {
        $this->commandes = new Commande();
        $this->utilisateurs = new Utilisateur();
        $this->pointsVente = new PointVente();
        $this->produits = new Produit();
        $this->historiqueStatuts = new HistoriqueStatutCommande();
    }

    public function index(): void
    {
        $this->requireOrderAccess();

        $query = \Flight::request()->query;
        $search = trim((string) $query->q);
        $status = trim((string) $query->statut);
        $dateFrom = trim((string) $query->du);
        $dateTo = trim((string) $query->au);
        $overdueRaw = trim((string) $query->retard);
        $sort = trim((string) ($query->sort ?? 'date_commande'));
        $direction = strtolower(trim((string) ($query->dir ?? 'desc')));
        $pageRaw = trim((string) ($query->page ?? '1'));
        $errors = [];

        $allowedStatuses = ['draft', 'validated', 'delivered', 'cancelled'];
        if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
            $errors[] = 'Le statut sélectionné est invalide.';
            $status = '';
        }
        if ($overdueRaw !== '' && $overdueRaw !== '1') {
            $errors[] = 'Le filtre de retard sélectionné est invalide.';
            $overdueRaw = '';
        }
        $overdue = $overdueRaw === '1';
        $dateFrom = $this->validatedDate($dateFrom, 'date de début', $errors);
        $dateTo = $this->validatedDate($dateTo, 'date de fin', $errors);
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            $errors[] = 'La date de début doit précéder la date de fin.';
            $dateFrom = null;
            $dateTo = null;
        }

        $allowedSorts = ['numero_commande', 'date_commande', 'statut', 'montant_net', 'client'];
        if (!in_array($sort, $allowedSorts, true)) {
            $errors[] = 'La colonne de tri sélectionnée est invalide.';
            $sort = 'date_commande';
        }
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $errors[] = 'Le sens du tri sélectionné est invalide.';
            $direction = 'desc';
        }

        $page = filter_var($pageRaw, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1) {
            $errors[] = 'Le numéro de page est invalide.';
            $page = 1;
        }

        $userId = (int) Auth::id();
        $role = (string) Auth::role();
        $perPage = 10;
        $total = $this->commandes->countVisible($userId, $role, $search, $status ?: null, $dateFrom, $dateTo, $overdue);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        \Flight::render('commandes/index.php', [
            'commandes' => $this->commandes->listVisible(
                $userId,
                $role,
                $perPage,
                ($page - 1) * $perPage,
                $search,
                $status ?: null,
                $dateFrom,
                $dateTo,
                $sort,
                $direction,
                $overdue
            ),
            'canCreate' => in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR'], true),
            'canManage' => in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE'], true),
            'userId' => $userId,
            'role' => $role,
            'search' => $search,
            'statusFilter' => $status,
            'dateFrom' => $dateFrom ?? '',
            'dateTo' => $dateTo ?? '',
            'overdueFilter' => $overdue,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'success' => Auth::flash('success'),
            'error' => Auth::flash('error'),
            'filterError' => implode(' ', $errors),
        ]);
    }

    public function create(): void
    {
        $this->requireCreateAccess();
        $this->renderForm(null, [
            'client_id' => '',
            'point_vente_id' => '',
            'lignes' => [['produit_id' => '', 'quantite' => '']],
        ], []);
    }

    public function store(): void
    {
        $this->requireCreateAccess();
        Csrf::requireValid();
        $data = $this->requestData();

        $clientId = $this->parseId($data['client_id'] ?? null);
        $pointVenteId = $this->parseId($data['point_vente_id'] ?? null);

        $erreurs = Commande::valider([
            'client_id' => $clientId,
            'point_vente_id' => $pointVenteId,
        ]);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            $msg = $champ . ' : ' . $erreurs[$champ];
            if ($this->expectsJson()) {
                \Flight::json(['erreur' => $msg], 400);
                return;
            }
            $this->renderForm(null, $data, ['global' => $msg]);
            return;
        }

        try {
            $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
            if (preg_match('/\A[a-f0-9]{64}\z/', $idempotencyKey) !== 1) {
                throw new InvalidArgumentException('La clé de création de commande est invalide. Rechargez le formulaire.');
            }

            $orderId = $this->commandes->createOrder(
                $clientId,
                $pointVenteId,
                $this->extractLines($data),
                (int) Auth::id(),
                $idempotencyKey
            );
            if ($this->expectsJson()) {
                \Flight::json(['redirect' => '/commandes/' . $orderId], 201);
                return;
            }
            Auth::flash('success', 'La commande a été créée en brouillon.');
            \Flight::redirect('/commandes/' . $orderId);
        } catch (InvalidArgumentException $exception) {
            if ($this->expectsJson()) {
                \Flight::json(['error' => $exception->getMessage()], 422);
                return;
            }
            $this->renderForm(null, $data, ['global' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            if ($this->expectsJson()) {
                \Flight::json(['error' => 'Impossible de confirmer la création. Réessayez avec le même formulaire.'], 500);
                return;
            }
            $this->renderForm(null, $data, ['global' => 'Impossible de créer la commande pour le moment.']);
        }
    }

    public function show(string $id): void
    {
        $this->requireOrderAccess();
        $orderId = $this->parseId($id);
        $order = $orderId === null
            ? null
            : $this->commandes->findVisible($orderId, (int) Auth::id(), (string) Auth::role());

        if ($order === null) {
            Auth::flash('error', 'Commande introuvable.');
            \Flight::redirect('/commandes');
            return;
        }

        $role = (string) Auth::role();
        $isManager = in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE'], true);
        $isOwner = (int) ($order['utilisateur_id'] ?? 0) === (int) Auth::id();
        \Flight::render('commandes/detail.php', [
            'commande' => $order,
            'historiqueStatuts' => $this->historiqueStatuts->findByCommande($orderId),
            'canEdit' => $order['statut'] === 'draft' && ($isManager || ($role === 'UTILISATEUR' && $isOwner)),
            'canValidate' => $order['statut'] === 'draft' && ($isManager || ($role === 'UTILISATEUR' && $isOwner)),
            'canDeliver' => $isManager && $order['statut'] === 'validated',
            'canCancel' => $isManager && in_array($order['statut'], ['draft', 'validated'], true),
            'success' => Auth::flash('success'),
            'error' => Auth::flash('error'),
        ]);
    }

    public function edit(string $id): void
    {
        $this->requireEditAccess();
        $order = $this->findVisibleOrder($id);

        if ($order === null || $order['statut'] !== 'draft') {
            Auth::flash('error', $order === null ? 'Commande introuvable.' : 'Seules les commandes en brouillon peuvent être modifiées.');
            \Flight::redirect('/commandes');
            return;
        }

        $lines = array_map(static fn(array $line): array => [
            'produit_id' => (string) $line['produit_id'],
            'quantite' => (string) $line['quantite'],
        ], $order['lignes']);
        $this->renderForm($order, ['lignes' => $lines], []);
    }

    public function replaceLines(string $id): void
    {
        $this->requireEditAccess();
        Csrf::requireValid();
        $order = $this->findVisibleOrder($id);
        if ($order === null) {
            Auth::flash('error', 'Commande introuvable.');
            \Flight::redirect('/commandes');
            return;
        }

        $data = $this->requestData();
        try {
            $this->commandes->replaceLines(
                (int) $order['id'],
                $this->extractLines($data),
                (int) Auth::id(),
                (string) Auth::role()
            );
            Auth::flash('success', 'Les lignes de commande ont été mises à jour.');
            \Flight::redirect('/commandes/' . (int) $order['id']);
        } catch (InvalidArgumentException | OutOfBoundsException | DomainException | UnexpectedValueException $exception) {
            $this->renderForm($order, $data, ['global' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            $this->renderForm($order, $data, ['global' => 'Impossible de modifier les lignes de commande.']);
        }
    }

    public function changeStatus(string $id): void
    {
        $this->requireOrderAccess();
        Csrf::requireValid();
        $order = $this->findVisibleOrder($id);
        if ($order === null) {
            Auth::flash('error', 'Commande introuvable.');
            \Flight::redirect('/commandes');
            return;
        }

        $status = trim((string) ($this->requestData()['statut'] ?? ''));
        try {
            $this->commandes->changeStatus(
                (int) $order['id'],
                $status,
                (int) Auth::id(),
                (string) Auth::role()
            );
            Auth::flash('success', 'Le statut de la commande a été mis à jour.');
        } catch (InvalidArgumentException | OutOfBoundsException | DomainException | UnexpectedValueException $exception) {
            Auth::flash('error', $exception->getMessage());
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            Auth::flash('error', 'Impossible de modifier le statut de la commande.');
        }

        \Flight::redirect('/commandes/' . (int) $order['id']);
    }

    /**
     * @param array<string, mixed>|null $order
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     */
    private function renderForm(?array $order, array $data, array $errors): void
    {
        if ($order === null && empty($data['idempotency_key'])) {
            $data['idempotency_key'] = bin2hex(random_bytes(32));
        }

        $flashError = Auth::flash('error');
        if ($flashError !== null && !isset($errors['global'])) {
            $errors['global'] = $flashError;
        }

        $products = array_values(array_filter(
            $this->produits->getAll('nom', 'ASC'),
            static fn(array $product): bool => (int) $product['actif'] === 1
        ));

        \Flight::render('commandes/form.php', [
            'commande' => $order,
            'data' => $data,
            'errors' => $errors,
            'clients' => $order === null ? $this->utilisateurs->getActiveClients() : [],
            'pointsVente' => $order === null ? $this->pointsVente->getActive() : [],
            'products' => $products,
            'action' => $order === null
                ? '/commandes/nouvelle'
                : '/commandes/' . (int) $order['id'] . '/lignes',
        ]);
    }

    private function expectsJson(): bool
    {
        return strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
    }

    /**
     * @return array<string, mixed>
     */
    private function requestData(): array
    {
        $data = \Flight::request()->data->getData();
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<int, array{produit_id: int, quantite: int}>
     */
    private function extractLines(array $data): array
    {
        $rawLines = $data['lignes'] ?? null;
        if (!is_array($rawLines)) {
            throw new InvalidArgumentException('Ajoutez au moins un produit à la commande.');
        }

        $lines = [];
        foreach ($rawLines as $rawLine) {
            if (!is_array($rawLine)) {
                throw new InvalidArgumentException('Une ligne de commande est invalide.');
            }
            $productValue = trim((string) ($rawLine['produit_id'] ?? ''));
            $quantityValue = trim((string) ($rawLine['quantite'] ?? ''));
            if ($productValue === '' && $quantityValue === '') {
                continue;
            }

            $productId = $this->parseId($productValue);
            $quantity = filter_var($quantityValue, FILTER_VALIDATE_INT);
            if ($productId === null || $quantity === false || $quantity < 1) {
                throw new InvalidArgumentException('Chaque ligne doit avoir un produit et une quantité entière positive.');
            }

            $lines[] = ['produit_id' => $productId, 'quantite' => $quantity];
        }

        if ($lines === []) {
            throw new InvalidArgumentException('Ajoutez au moins un produit à la commande.');
        }

        return $lines;
    }

    private function findVisibleOrder(string $id): ?array
    {
        $orderId = $this->parseId($id);
        return $orderId === null
            ? null
            : $this->commandes->findVisible($orderId, (int) Auth::id(), (string) Auth::role());
    }

    private function parseId($value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? (int) $id : null;
    }

    /**
     * @param array<int, string> $errors
     */
    private function validatedDate(string $value, string $label, array &$errors): ?string
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || $date->format('Y-m-d') !== $value
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        ) {
            $errors[] = 'La ' . $label . ' est invalide.';
            return null;
        }

        return $value;
    }

    private function requireOrderAccess(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');
    }

    private function requireCreateAccess(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR');
    }

    private function requireEditAccess(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR');
    }
}
