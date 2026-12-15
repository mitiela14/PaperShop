<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Commande;
use App\Support\Auth;
use DomainException;
use InvalidArgumentException;
use OutOfBoundsException;
use Throwable;
use UnexpectedValueException;

class CommandeController
{
    private Commande $commandes;

    public function __construct()
    {
        $this->commandes = new Commande();
    }

    public function index(): void
    {
        $this->requireApiRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');

        $query = \Flight::request()->query;
        $limitRaw = trim((string) ($query->limit ?? '50'));
        $offsetRaw = trim((string) ($query->offset ?? '0'));
        $limit = filter_var($limitRaw, FILTER_VALIDATE_INT);
        $offset = filter_var($offsetRaw, FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $offset === false || $offset < 0) {
            \Flight::json(['error' => 'Les paramètres de pagination sont invalides.'], 422);
            return;
        }

        try {
            \Flight::json([
                'data' => $this->commandes->listVisible(
                    (int) Auth::id(),
                    (string) Auth::role(),
                    min(100, $limit),
                    $offset
                ),
            ]);
        } catch (DomainException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 403);
        } catch (Throwable $exception) {
            $this->respondWithFailure($exception);
        }
    }

    public function show(string $id): void
    {
        $this->requireApiRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');
        $orderId = $this->parseId($id);
        if ($orderId === null) {
            \Flight::json(['error' => 'Identifiant de commande invalide.'], 422);
            return;
        }

        try {
            $order = $this->commandes->findVisible($orderId, (int) Auth::id(), (string) Auth::role());
            if ($order === null) {
                \Flight::json(['error' => 'Commande introuvable.'], 404);
                return;
            }
            \Flight::json(['data' => $order]);
        } catch (DomainException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 403);
        } catch (Throwable $exception) {
            $this->respondWithFailure($exception);
        }
    }

    public function store(): void
    {
        $this->requireApiRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR');
        if (!$this->requireVerifiedForWrite()) {
            return;
        }

        $data = $this->requestData();
        $clientId = $this->parseId($data['client_id'] ?? null);
        $pointVenteId = $this->parseId($data['point_vente_id'] ?? null);
        if ($clientId === null || $pointVenteId === null || !isset($data['lignes']) || !is_array($data['lignes'])) {
            \Flight::json([
                'error' => 'Un client, un point de vente et la liste des lignes sont obligatoires.',
            ], 422);
            return;
        }

        try {
            $orderId = $this->commandes->createOrder(
                $clientId,
                $pointVenteId,
                $data['lignes'],
                (int) Auth::id()
            );
            \Flight::json(['data' => $this->commandes->findById($orderId)], 201);
        } catch (InvalidArgumentException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            $this->respondWithFailure($exception);
        }
    }

    public function replaceLines(string $id): void
    {
        $this->requireApiRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR');
        if (!$this->requireVerifiedForWrite()) {
            return;
        }

        $orderId = $this->parseId($id);
        $data = $this->requestData();
        if ($orderId === null || !isset($data['lignes']) || !is_array($data['lignes'])) {
            \Flight::json(['error' => 'Identifiant ou liste des lignes invalide.'], 422);
            return;
        }

        try {
            $this->commandes->replaceLines($orderId, $data['lignes'], (int) Auth::id(), (string) Auth::role());
            \Flight::json(['data' => $this->commandes->findById($orderId)]);
        } catch (InvalidArgumentException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 422);
        } catch (OutOfBoundsException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 404);
        } catch (DomainException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 403);
        } catch (UnexpectedValueException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 409);
        } catch (Throwable $exception) {
            $this->respondWithFailure($exception);
        }
    }

    public function changeStatus(string $id): void
    {
        $this->requireApiRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');
        if (!$this->requireVerifiedForWrite()) {
            return;
        }

        $orderId = $this->parseId($id);
        $status = trim((string) ($this->requestData()['statut'] ?? ''));
        if ($orderId === null || $status === '') {
            \Flight::json(['error' => 'Identifiant et statut sont obligatoires.'], 422);
            return;
        }

        try {
            $this->commandes->changeStatus($orderId, $status, (int) Auth::id(), (string) Auth::role());
            \Flight::json(['data' => $this->commandes->findById($orderId)]);
        } catch (InvalidArgumentException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 422);
        } catch (OutOfBoundsException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 404);
        } catch (DomainException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 403);
        } catch (UnexpectedValueException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 409);
        } catch (Throwable $exception) {
            $this->respondWithFailure($exception);
        }
    }

    public function cancel(string $id): void
    {
        $this->requireApiRole('ADMINISTRATEUR', 'GESTIONNAIRE');
        if (!$this->requireVerifiedForWrite()) {
            return;
        }

        $orderId = $this->parseId($id);
        if ($orderId === null) {
            \Flight::json(['error' => 'Identifiant de commande invalide.'], 422);
            return;
        }

        try {
            $this->commandes->changeStatus($orderId, 'cancelled', (int) Auth::id(), (string) Auth::role());
            \Flight::json(['data' => $this->commandes->findById($orderId)]);
        } catch (OutOfBoundsException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 404);
        } catch (DomainException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 403);
        } catch (UnexpectedValueException $exception) {
            \Flight::json(['error' => $exception->getMessage()], 409);
        } catch (Throwable $exception) {
            $this->respondWithFailure($exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function requestData(): array
    {
        $data = \Flight::request()->data->getData();
        return is_array($data) ? $data : [];
    }

    private function parseId($value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? (int) $id : null;
    }

    private function requireApiRole(string ...$roles): void
    {
        if (!Auth::check()) {
            \Flight::jsonHalt(['error' => 'Authentification requise.'], 401);
            return;
        }
        if (!Auth::hasRole(...$roles)) {
            \Flight::jsonHalt(['error' => 'Accès refusé. Vous n’avez pas les droits nécessaires.'], 403);
        }
    }

    private function requireVerifiedForWrite(): bool
    {
        if (Auth::emailVerified()) {
            return true;
        }

        \Flight::json([
            'error' => 'Vérifiez votre adresse email avant de modifier des données.',
            'verification_required' => true,
        ], 403);

        return false;
    }

    private function respondWithFailure(Throwable $exception): void
    {
        error_log($exception->__toString());
        \Flight::json(['error' => 'Impossible de traiter la commande pour le moment.'], 500);
    }
}
