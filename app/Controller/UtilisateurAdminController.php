<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\HistoriqueAction;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\RequestUrl;
use InvalidArgumentException;
use PDOException;

class UtilisateurAdminController
{
    private Utilisateur $utilisateurs;
    private Role $roles;
    private HistoriqueAction $historique;

    public function __construct()
    {
        $this->utilisateurs = new Utilisateur();
        $this->roles = new Role();
        $this->historique = new HistoriqueAction();
    }

    public function index(): void
    {
        $this->requireAdmin();

        $query = \Flight::request()->query;
        $search = trim((string) $query->q);
        $roleRaw = trim((string) $query->role_id);
        $activeRaw = trim((string) $query->actif);
        $sort = trim((string) ($query->sort ?? 'nom'));
        $direction = strtolower(trim((string) ($query->dir ?? 'asc')));
        $pageRaw = trim((string) ($query->page ?? '1'));
        $roleId = null;
        $active = null;
        $filterError = null;

        if ($roleRaw !== '') {
            $parsedRoleId = filter_var($roleRaw, FILTER_VALIDATE_INT);
            if (
                $parsedRoleId === false
                || $parsedRoleId < 1
                || $this->roles->find((int) $parsedRoleId) === null
            ) {
                $filterError = 'Le rôle sélectionné est invalide.';
                $roleRaw = '';
            } else {
                $roleId = (int) $parsedRoleId;
            }
        }

        if ($activeRaw !== '') {
            if (!in_array($activeRaw, ['0', '1'], true)) {
                $filterError = 'Le filtre d’état sélectionné est invalide.';
                $activeRaw = '';
            } else {
                $active = (int) $activeRaw;
            }
        }

        $allowedSorts = ['nom', 'email', 'role', 'actif', 'date_creation'];
        if (!in_array($sort, $allowedSorts, true)) {
            $filterError = 'La colonne de tri sélectionnée est invalide.';
            $sort = 'nom';
        }
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $filterError = 'Le sens du tri sélectionné est invalide.';
            $direction = 'asc';
        }

        $page = filter_var($pageRaw, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1) {
            $filterError = 'Le numéro de page est invalide.';
            $page = 1;
        }
        $perPage = 10;
        $total = $this->utilisateurs->countWithRoleFilters($search, $roleId, $active);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $flashError = Auth::flash('error');
        \Flight::render('admin/users/index.php', [
            'users' => $this->utilisateurs->searchWithRoles(
                $search,
                $roleId,
                $active,
                $sort,
                $direction,
                $perPage,
                ($page - 1) * $perPage
            ),
            'roles' => $this->roles->getAll('nom', 'ASC'),
            'success' => Auth::flash('success'),
            'error' => $filterError ?? $flashError,
            'search' => $search,
            'roleFilter' => $roleRaw,
            'activeFilter' => $activeRaw,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();
        $this->renderForm(null, [], []);
    }

    public function show(string $id): void
    {
        $this->requireAdmin();
        $user = $this->utilisateurs->findWithRole((int) $id);

        if ($user === null) {
            Auth::flash('error', 'Utilisateur introuvable.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }

        unset($user['mot_de_passe']);
        \Flight::render('admin/users/detail.php', [
            'user' => $user,
            'pendingEmailChange' => $this->utilisateurs->pendingEmailChangeForUser((int) $user['id']),
        ]);
    }

    public function store(): void
    {
        $this->requireAdmin();
        Csrf::requireValid();
        $data = $this->requestData();
        $errors = $this->validate($data, null, true);

        if ($errors !== []) {
            $this->renderForm(null, $data, $errors);
            return;
        }

        try {
            $userData = [
                'nom' => $data['nom'],
                'email' => $data['email'],
                'mot_de_passe' => password_hash($data['mot_de_passe'], PASSWORD_DEFAULT),
                'telephone' => $data['telephone'] !== '' ? $data['telephone'] : null,
                'adresse' => $data['adresse'] !== '' ? $data['adresse'] : null,
                'role_id' => (int) $data['role_id'],
                'actif' => 1,
            ];
            if ($this->utilisateurs->supportsPrenom()) {
                $userData['prenom'] = $data['prenom'] !== '' ? $data['prenom'] : null;
            }
            $this->utilisateurs->create($userData);

            Auth::flash('success', 'Le compte utilisateur a été créé.');
            \Flight::redirect('/admin/utilisateurs');
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            $errors['global'] = 'Impossible de créer ce compte. Vérifiez les informations saisies.';
            $this->renderForm(null, $data, $errors);
        }
    }

    public function edit(string $id): void
    {
        $this->requireAdmin();
        $user = $this->utilisateurs->find((int) $id);

        if ($user === null) {
            Auth::flash('error', 'Utilisateur introuvable.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }

        $this->renderForm($user, [], []);
    }

    public function update(string $id): void
    {
        $this->requireAdmin();
        Csrf::requireValid();
        $userId = (int) $id;
        $user = $this->utilisateurs->findWithRole($userId);

        if ($user === null) {
            Auth::flash('error', 'Utilisateur introuvable.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }

        $data = $this->requestData();
        $errors = $this->validate($data, $userId, false);
        $isSelf = Auth::id() === $userId;
        $willRemainActiveAdmin = (int) $data['actif'] === 1
            && $this->roleName((int) $data['role_id']) === 'ADMINISTRATEUR';

        if ($isSelf && !$willRemainActiveAdmin) {
            $errors['global'] = 'Vous ne pouvez pas désactiver votre compte ni retirer votre propre rôle administrateur.';
        }

        if (
            (int) $user['actif'] === 1
            && $user['role_nom'] === 'ADMINISTRATEUR'
            && !$willRemainActiveAdmin
            && $this->utilisateurs->countActiveAdministrators($userId) === 0
        ) {
            $errors['global'] = 'Le dernier administrateur actif ne peut pas être désactivé ou rétrogradé.';
        }

        if ($errors !== []) {
            $this->renderForm(array_merge($user, $data), $data, $errors);
            return;
        }

        $roleChanged = (int) $user['role_id'] !== (int) $data['role_id'];
        $oldRoleName = (string) $user['role_nom'];
        $newRoleName = $roleChanged ? $this->roleName((int) $data['role_id']) : null;

        $changes = [
            'nom' => $data['nom'],
            'telephone' => $data['telephone'] !== '' ? $data['telephone'] : null,
            'adresse' => $data['adresse'] !== '' ? $data['adresse'] : null,
            'role_id' => (int) $data['role_id'],
            'actif' => (int) $data['actif'],
            'date_modification' => date('Y-m-d H:i:s'),
        ];
        if ($this->utilisateurs->supportsPrenom()) {
            $changes['prenom'] = $data['prenom'] !== '' ? $data['prenom'] : null;
        }

        if ($data['mot_de_passe'] !== '') {
            $changes['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_DEFAULT);
        }

        try {
            $emailChanged = $data['email'] !== (string) $user['email'];
            $pdo = $this->utilisateurs->getPdo();
            $pdo->beginTransaction();
            try {
                $token = $this->utilisateurs->updateWithEmailChange(
                    $userId,
                    $changes,
                    $emailChanged ? $data['email'] : null
                );
                if ($roleChanged) {
                    $this->historique->log(
                        Auth::id(),
                        'changement_role',
                        'utilisateur',
                        $userId,
                        ['ancien_role' => $oldRoleName, 'nouveau_role' => $newRoleName]
                    );
                }
                $pdo->commit();
            } catch (\Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }

            if ($token !== null) {
                $link = RequestUrl::baseUrl() . '/verification-changement-email?token=' . urlencode($token);
                error_log('[PaperShop] Lien de confirmation du changement email pour ' . $data['email'] . ' : ' . $link);
                Auth::flash(
                    'success',
                    'Le compte a été mis à jour. L’adresse actuelle reste active jusqu’à la confirmation du nouveau lien (lien de démo dans les logs serveur).'
                );
            } else {
                Auth::flash('success', 'Le compte utilisateur a été mis à jour.');
            }
            \Flight::redirect('/admin/utilisateurs');
        } catch (InvalidArgumentException $exception) {
            $errors['email'] = $exception->getMessage();
            $this->renderForm(array_merge($user, $data), $data, $errors);
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            $errors['global'] = 'Impossible de modifier ce compte. Vérifiez les informations saisies.';
            $this->renderForm(array_merge($user, $data), $data, $errors);
        }
    }

    public function toggleActive(string $id): void
    {
        $this->requireAdmin();
        Csrf::requireValid();
        $userId = (int) $id;
        $user = $this->utilisateurs->findWithRole($userId);

        if ($user === null) {
            Auth::flash('error', 'Utilisateur introuvable.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }

        $willBeActive = (int) $user['actif'] !== 1;
        if (Auth::id() === $userId && !$willBeActive) {
            Auth::flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }

        if (
            !$willBeActive
            && $user['role_nom'] === 'ADMINISTRATEUR'
            && $this->utilisateurs->countActiveAdministrators($userId) === 0
        ) {
            Auth::flash('error', 'Le dernier administrateur actif ne peut pas être désactivé.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }

        $this->utilisateurs->update($userId, [
            'actif' => $willBeActive ? 1 : 0,
            'date_modification' => date('Y-m-d H:i:s'),
        ]);
        $this->historique->log(
            Auth::id(),
            $willBeActive ? 'reactiver' : 'desactiver',
            'utilisateur',
            $userId,
            ['email' => $user['email'] ?? null, 'role' => $user['role_nom'] ?? null]
        );

        Auth::flash('success', $willBeActive ? 'Compte réactivé.' : 'Compte désactivé.');
        \Flight::redirect('/admin/utilisateurs');
    }

    public function delete(string $id): void
    {
        $this->requireAdmin();
        Csrf::requireValid();
        $userId = (int) $id;
        $user = $this->utilisateurs->findWithRole($userId);

        if ($user === null) {
            Auth::flash('error', 'Utilisateur introuvable.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }
        if (Auth::id() === $userId) {
            Auth::flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }
        if ($user['role_nom'] === 'ADMINISTRATEUR' && $this->utilisateurs->countActiveAdministrators($userId) === 0) {
            Auth::flash('error', 'Le dernier administrateur actif ne peut pas être supprimé.');
            \Flight::redirect('/admin/utilisateurs');
            return;
        }

        try {
            $this->utilisateurs->softDelete($userId);
            $this->historique->log(Auth::id(), 'supprimer_logique', 'utilisateur', $userId, ['email' => $user['email'] ?? null]);
            Auth::flash('success', 'Utilisateur supprimé (suppression logique).');
        } catch (\Throwable $exception) {
            error_log($exception->__toString());
            Auth::flash('error', 'Suppression impossible.');
        }

        \Flight::redirect('/admin/utilisateurs');
    }

    /**
     * @param array<string, mixed>|null $user
     * @param array<string, string> $data
     * @param array<string, string> $errors
     */
    private function renderForm(?array $user, array $data, array $errors): void
    {
        $flashError = Auth::flash('error');
        if ($flashError !== null && !isset($errors['global'])) {
            $errors['global'] = $flashError;
        }

        \Flight::render('admin/users/form.php', [
            'user' => $user,
            'data' => $data,
            'errors' => $errors,
            'roles' => $this->roles->getAll('nom', 'ASC'),
            'hasPrenom' => $this->utilisateurs->supportsPrenom(),
            'pendingEmailChange' => $user !== null
                ? $this->utilisateurs->pendingEmailChangeForUser((int) $user['id'])
                : null,
            'action' => $user === null
                ? '/admin/utilisateurs/nouveau'
                : '/admin/utilisateurs/' . (int) $user['id'] . '/modifier',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function requestData(): array
    {
        $request = \Flight::request()->data;

        return [
            'nom' => trim((string) $request->nom),
            'prenom' => trim((string) $request->prenom),
            'email' => trim((string) $request->email),
            'telephone' => trim((string) $request->telephone),
            'adresse' => trim((string) $request->adresse),
            'role_id' => trim((string) $request->role_id),
            'actif' => trim((string) ($request->actif ?? '1')),
            'mot_de_passe' => (string) $request->mot_de_passe,
            'mot_de_passe_confirmation' => (string) $request->mot_de_passe_confirmation,
        ];
    }

    /**
     * @param array<string, string> $data
     * @return array<string, string>
     */
    private function validate(array $data, ?int $ignoreId, bool $passwordRequired): array
    {
        $errors = [];

        if (mb_strlen($data['nom']) < 2) {
            $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom ne peut pas dépasser 100 caractères.';
        }
        if ($data['prenom'] !== '' && mb_strlen($data['prenom']) < 2) {
            $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($data['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom ne peut pas dépasser 100 caractères.';
        }

        if (mb_strlen($data['email']) > 150 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Veuillez saisir une adresse email valide.';
        } elseif (!$this->utilisateurs->emailAvailableForChange($data['email'], $ignoreId)) {
            $errors['email'] = 'Cette adresse email est déjà utilisée ou en attente de confirmation.';
        }

        if (mb_strlen($data['telephone']) > 30) {
            $errors['telephone'] = 'Le téléphone ne peut pas dépasser 30 caractères.';
        }
        if (mb_strlen($data['adresse']) > 255) {
            $errors['adresse'] = 'L’adresse ne peut pas dépasser 255 caractères.';
        }

        $roleId = filter_var($data['role_id'], FILTER_VALIDATE_INT);
        if ($roleId === false || $this->roles->find((int) $roleId) === null) {
            $errors['role_id'] = 'Veuillez sélectionner un rôle valide.';
        }

        if (!in_array($data['actif'], ['0', '1'], true)) {
            $errors['actif'] = 'Veuillez sélectionner un état valide.';
        }

        if ($passwordRequired && $data['mot_de_passe'] === '') {
            $errors['mot_de_passe'] = 'Le mot de passe est obligatoire.';
        }
        if ($data['mot_de_passe'] !== '' && mb_strlen($data['mot_de_passe']) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($data['mot_de_passe'] !== $data['mot_de_passe_confirmation']) {
            $errors['mot_de_passe_confirmation'] = 'La confirmation ne correspond pas au mot de passe.';
        }

        return $errors;
    }

    private function roleName(int $roleId): ?string
    {
        $role = $this->roles->find($roleId);
        return $role === null ? null : (string) $role['nom'];
    }

    private function requireAdmin(): void
    {
        Auth::requireRole('ADMINISTRATEUR');

        $user = $this->utilisateurs->findWithRole((int) Auth::id());
        if ($user === null || (int) $user['actif'] !== 1 || $user['role_nom'] !== 'ADMINISTRATEUR') {
            \Flight::halt(403, 'Accès refusé.');
            exit;
        }
    }
}
