<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Categorie;
use App\Models\HistoriqueAction;
use App\Support\Auth;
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

        \Flight::render('categories/form.php', [
            'categorie' => null,
            'action' => '/categories',
            'error' => null,
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');

        $nom = trim((string) \Flight::request()->data->nom);
        $description = trim((string) \Flight::request()->data->description);

        if ($nom === '') {
            $this->renderForm(null, '/categories', 'Le nom est obligatoire.');
            return;
        }

        try {
            $this->model->create([
                'nom' => $nom,
                'description' => $description !== '' ? $description : null,
                'actif' => 1,
            ]);
            Auth::flash('success', 'Catégorie ajoutée avec succès.');
            \Flight::redirect('/categories');
        } catch (Throwable $exception) {
            $this->renderForm(
                ['nom' => $nom, 'description' => $description],
                '/categories',
                $this->errorMessage($exception)
            );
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

        $this->renderForm($categorie, '/categories/' . (int) $id . '/modifier', null);
    }

    public function update(string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');

        $categoryId = (int) $id;
        $nom = trim((string) \Flight::request()->data->nom);
        $description = trim((string) \Flight::request()->data->description);
        $actif = \Flight::request()->data->actif === '1' ? 1 : 0;

        if ($nom === '') {
            $this->renderForm(
                ['id' => $categoryId, 'nom' => $nom, 'description' => $description, 'actif' => $actif],
                '/categories/' . $categoryId . '/modifier',
                'Le nom est obligatoire.'
            );
            return;
        }

        try {
            $this->model->update($categoryId, [
                'nom' => $nom,
                'description' => $description !== '' ? $description : null,
                'actif' => $actif,
            ]);
            Auth::flash('success', 'Catégorie modifiée avec succès.');
            \Flight::redirect('/categories');
        } catch (Throwable $exception) {
            $this->renderForm(
                ['id' => $categoryId, 'nom' => $nom, 'description' => $description, 'actif' => $actif],
                '/categories/' . $categoryId . '/modifier',
                $this->errorMessage($exception)
            );
        }
    }

    public function toggleActive(string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');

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

        $categoryId = (int) $id;
        $categorie = $this->model->find($categoryId);
        if ($categorie === null) {
            Auth::flash('error', 'Catégorie introuvable.');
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
            $this->model->delete($categoryId);
            $this->historique->log(Auth::id(), 'supprimer', 'categorie', $categoryId, ['nom' => $categorie['nom'] ?? null]);
            Auth::flash('success', 'Catégorie supprimée définitivement.');
        } catch (Throwable $exception) {
            Auth::flash('error', 'Suppression impossible (catégorie peut-être utilisée).');
        }

        \Flight::redirect('/categories');
    }

    private function renderForm(?array $categorie, string $action, ?string $error): void
    {
        \Flight::render('categories/form.php', [
            'categorie' => $categorie,
            'action' => $action,
            'error' => $error,
        ]);
    }

    private function errorMessage(Throwable $exception): string
    {
        if (str_contains($exception->getMessage(), 'UNIQUE constraint')) {
            return 'Cette catégorie existe déjà.';
        }

        return 'Impossible d\'enregistrer la catégorie.';
    }
}
