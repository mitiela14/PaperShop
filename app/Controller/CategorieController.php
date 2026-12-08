<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Categorie;
use App\Models\HistoriqueAction;
use App\Support\Auth;
use App\Support\Csrf;
use Throwable;

class CategorieController
{
    private Categorie $model;
    private HistoriqueAction $historique;

    public function __construct()
    {
        $this->model = new Categorie();
        $this->historique = new HistoriqueAction();
    }

    public function index(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR');

        $query = \Flight::request()->query;
        $search = trim((string) $query->q);
        $activeRaw = trim((string) $query->actif);
        $sort = trim((string) ($query->sort ?? 'nom'));
        $direction = strtolower(trim((string) ($query->dir ?? 'asc')));
        $pageRaw = trim((string) ($query->page ?? '1'));
        $active = null;
        $filterError = null;

        if ($activeRaw !== '') {
            if (!in_array($activeRaw, ['0', '1'], true)) {
                $filterError = 'Le filtre d’état sélectionné est invalide.';
                $activeRaw = '';
            } else {
                $active = (int) $activeRaw;
            }
        }

        $allowedSorts = ['id', 'nom', 'date_creation', 'actif'];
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
        $total = $this->model->countWithFilters($search, $active);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $flashError = Auth::flash('error');
        \Flight::render('categories/index.php', [
            'categories' => $this->model->search($search, $active, $sort, $direction, $perPage, ($page - 1) * $perPage),
            'canManage' => Auth::hasRole('ADMINISTRATEUR', 'GESTIONNAIRE'),
            'search' => $search,
            'activeFilter' => $activeRaw,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'error' => $filterError ?? $flashError,
            'success' => Auth::flash('success'),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');

        $this->renderForm(null, '/categories', []);
    }

    public function store(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');
        Csrf::requireValid();

        $data = [
            'nom' => trim((string) \Flight::request()->data->nom),
            'description' => trim((string) \Flight::request()->data->description),
        ];
        $errors = $this->validate($data);

        if ($errors !== []) {
            $this->renderForm($data, '/categories', $errors);
            return;
        }

        try {
            $this->model->create([
                'nom' => $data['nom'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'actif' => 1,
            ]);
            Auth::flash('success', 'Catégorie ajoutée avec succès.');
            \Flight::redirect('/categories');
        } catch (Throwable $exception) {
            $errors['global'] = $this->errorMessage($exception);
            $this->renderForm($data, '/categories', $errors);
        }
    }

    public function edit(string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');

        $categorie = $this->model->find((int) $id);
        if ($categorie === null) {
            Auth::flash('error', 'Catégorie introuvable.');
            \Flight::redirect('/categories');
            return;
        }

        $this->renderForm($categorie, '/categories/' . (int) $id . '/modifier', []);
    }

    public function update(string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');
        Csrf::requireValid();

        $categoryId = (int) $id;
        $data = [
            'id' => $categoryId,
            'nom' => trim((string) \Flight::request()->data->nom),
            'description' => trim((string) \Flight::request()->data->description),
            'actif' => (string) (\Flight::request()->data->actif ?? '1'),
        ];
        $errors = $this->validate($data, $categoryId);
        if (!in_array($data['actif'], ['0', '1'], true)) {
            $errors['actif'] = 'Veuillez sélectionner un état valide.';
        }

        if ($errors !== []) {
            $this->renderForm($data, '/categories/' . $categoryId . '/modifier', $errors);
            return;
        }

        try {
            $this->model->update($categoryId, [
                'nom' => $data['nom'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'actif' => (int) $data['actif'],
            ]);
            Auth::flash('success', 'Catégorie modifiée avec succès.');
            \Flight::redirect('/categories');
        } catch (Throwable $exception) {
            $errors['global'] = $this->errorMessage($exception);
            $this->renderForm($data, '/categories/' . $categoryId . '/modifier', $errors);
        }
    }

    public function toggleActive(string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');
        Csrf::requireValid();

        $categoryId = (int) $id;
        $categorie = $this->model->find($categoryId);
        if ($categorie === null) {
            Auth::flash('error', 'Catégorie introuvable.');
            \Flight::redirect('/categories');
            return;
        }

        $activate = (int) ($categorie['actif'] ?? 0) !== 1;
        $this->model->update($categoryId, ['actif' => $activate ? 1 : 0]);
        $this->historique->log(
            Auth::id(),
            $activate ? 'reactiver' : 'desactiver',
            'categorie',
            $categoryId,
            ['nom' => $categorie['nom'] ?? null]
        );

        Auth::flash('success', $activate ? 'Catégorie réactivée.' : 'Catégorie désactivée.');
        \Flight::redirect('/categories');
    }

    public function delete(string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');
        Csrf::requireValid();

        $categoryId = (int) $id;
        $categorie = $this->model->find($categoryId);
        if ($categorie === null) {
            Auth::flash('error', 'Catégorie introuvable.');
            \Flight::redirect('/categories');
            return;
        }
        if (!empty($categorie['deleted_at'])) {
            Auth::flash('error', 'Cette catégorie est déjà supprimée.');
            \Flight::redirect('/categories');
            return;
        }

        $linkedProducts = $this->model->countProduits($categoryId);
        if ($linkedProducts > 0) {
            Auth::flash('error', "Suppression impossible : cette catégorie est utilisée par {$linkedProducts} produit(s). Désactivez-la à la place.");
            \Flight::redirect('/categories');
            return;
        }

        try {
            $this->model->softDelete($categoryId);
            $this->historique->log(Auth::id(), 'supprimer_logique', 'categorie', $categoryId, ['nom' => $categorie['nom'] ?? null]);
            Auth::flash('success', 'Catégorie supprimée (suppression logique).');
        } catch (Throwable $exception) {
            Auth::flash('error', 'Suppression impossible.');
        }

        \Flight::redirect('/categories');
    }

    public function forceDelete(string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR');
        Csrf::requireValid();

        $categoryId = (int) $id;
        $categorie = $this->model->find($categoryId);
        if ($categorie === null) {
            Auth::flash('error', 'Catégorie introuvable.');
            \Flight::redirect('/categories');
            return;
        }

        $linkedProducts = $this->model->countProduits($categoryId);
        if ($linkedProducts > 0) {
            Auth::flash('error', "Suppression définitive impossible : cette catégorie est utilisée par {$linkedProducts} produit(s).");
            \Flight::redirect('/categories');
            return;
        }

        try {
            $this->model->delete($categoryId);
            $this->historique->log(Auth::id(), 'supprimer_definitif', 'categorie', $categoryId, ['nom' => $categorie['nom'] ?? null]);
            Auth::flash('success', 'Catégorie supprimée définitivement.');
        } catch (Throwable $exception) {
            Auth::flash('error', 'Suppression définitive impossible.');
        }

        \Flight::redirect('/categories');
    }

    /**
     * @param array<string, mixed>|null $categorie
     * @param array<string, string> $errors
     */
    private function renderForm(?array $categorie, string $action, array $errors): void
    {
        $flashError = Auth::flash('error');
        if ($flashError !== null && !isset($errors['global'])) {
            $errors['global'] = $flashError;
        }

        \Flight::render('categories/form.php', [
            'categorie' => $categorie,
            'action' => $action,
            'errors' => $errors,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validate(array $data, ?int $ignoreId = null): array
    {
        $errors = [];

        if ($data['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['nom']) > 255) {
            $errors['nom'] = 'Le nom ne peut pas dépasser 255 caractères.';
        } elseif ($this->model->nomExists($data['nom'], $ignoreId)) {
            $errors['nom'] = 'Cette catégorie existe déjà.';
        }

        if (mb_strlen($data['description']) > 1000) {
            $errors['description'] = 'La description ne peut pas dépasser 1000 caractères.';
        }

        return $errors;
    }

    private function errorMessage(Throwable $exception): string
    {
        if (str_contains($exception->getMessage(), 'UNIQUE constraint')) {
            return 'Cette catégorie existe déjà.';
        }

        return 'Impossible d\'enregistrer la catégorie.';
    }
}
