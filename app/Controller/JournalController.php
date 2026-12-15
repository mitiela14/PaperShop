<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\HistoriqueAction;
use App\Support\Auth;
use DateTimeImmutable;

class JournalController
{
    private const PAGE_SIZE = 25;

    private HistoriqueAction $historique;

    public function __construct()
    {
        $this->historique = new HistoriqueAction();
    }

    public function index(): void
    {
        Auth::requireRole('ADMINISTRATEUR');

        $query = \Flight::request()->query;
        $actions = $this->historique->availableActions();
        $users = $this->historique->availableUsers();
        $hasUnknownUser = $this->historique->hasUnidentifiedUsers();
        $filterError = null;

        $actionValue = $query['action'] ?? '';
        $action = \is_string($actionValue) ? trim($actionValue) : '';
        if (!\is_string($actionValue)) {
            $filterError = 'Le filtre d’action est invalide.';
        } elseif ($action !== '' && !\in_array($action, $actions, true)) {
            $filterError = 'L’action sélectionnée est invalide.';
            $action = '';
        }

        $userValue = $query['user'] ?? '';
        $userFilter = \is_string($userValue) ? trim($userValue) : '';
        $userId = null;
        $unknownUser = false;
        if (!\is_string($userValue)) {
            $filterError = $filterError ?? 'Le filtre utilisateur est invalide.';
            $userFilter = '';
        } elseif ($userFilter === 'unknown') {
            if ($hasUnknownUser) {
                $unknownUser = true;
            } else {
                $filterError = $filterError ?? 'L’utilisateur sélectionné est invalide.';
                $userFilter = '';
            }
        } elseif ($userFilter !== '') {
            $parsedUserId = filter_var($userFilter, FILTER_VALIDATE_INT);
            $availableUserIds = array_column($users, 'id');
            if (
                $parsedUserId === false
                || $parsedUserId < 1
                || !\in_array((int) $parsedUserId, $availableUserIds, true)
            ) {
                $filterError = $filterError ?? 'L’utilisateur sélectionné est invalide.';
                $userFilter = '';
            } else {
                $userId = (int) $parsedUserId;
                $userFilter = (string) $userId;
            }
        }

        $dateFromValue = $query['date_from'] ?? '';
        $dateFrom = \is_string($dateFromValue) ? trim($dateFromValue) : '';
        if (!\is_string($dateFromValue)) {
            $filterError = $filterError ?? 'La date de début est invalide.';
            $dateFrom = '';
        } elseif ($dateFrom !== '' && !$this->isValidDate($dateFrom)) {
            $filterError = $filterError ?? 'La date de début doit être au format AAAA-MM-JJ.';
            $dateFrom = '';
        }

        $dateToValue = $query['date_to'] ?? '';
        $dateTo = \is_string($dateToValue) ? trim($dateToValue) : '';
        if (!\is_string($dateToValue)) {
            $filterError = $filterError ?? 'La date de fin est invalide.';
            $dateTo = '';
        } elseif ($dateTo !== '' && !$this->isValidDate($dateTo)) {
            $filterError = $filterError ?? 'La date de fin doit être au format AAAA-MM-JJ.';
            $dateTo = '';
        }

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            $filterError = $filterError ?? 'La date de début doit précéder ou égaler la date de fin.';
            $dateFrom = '';
            $dateTo = '';
        }

        $pageRaw = $query['page'] ?? '1';
        $page = filter_var($pageRaw, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1) {
            $filterError = $filterError ?? 'Le numéro de page est invalide.';
            $page = 1;
        }

        $filters = [
            'action' => $action !== '' ? $action : null,
            'user_id' => $userId,
            'unknown_user' => $unknownUser,
            'date_from' => $dateFrom !== '' ? $dateFrom . ' 00:00:00' : null,
            'date_to_exclusive' => $dateTo !== ''
                ? (new DateTimeImmutable($dateTo))->modify('+1 day')->format('Y-m-d') . ' 00:00:00'
                : null,
        ];
        $total = $this->historique->countMatching($filters);
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $totalPages);
        $pageQuery = [
            'action' => $action,
            'user' => $userFilter,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        \Flight::render('admin/journal.php', [
            'entries' => $this->historique->searchMatching(
                $filters,
                self::PAGE_SIZE,
                ($page - 1) * self::PAGE_SIZE
            ),
            'actions' => $actions,
            'users' => $users,
            'hasUnknownUser' => $hasUnknownUser,
            'filters' => $pageQuery,
            'filterError' => $filterError,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    private function isValidDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return false;
        }

        return $errors === false || $errors['warning_count'] === 0 && $errors['error_count'] === 0;
    }
}
