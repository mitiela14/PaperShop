<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Categorie;
use Throwable;

class CategorieController
{
    private Categorie $model;

    public function __construct()
    {
        $this->model = new Categorie();
    }

    public function index(): void
    {
        \Flight::render('categories/index.php', [
            'categories' => $this->model->getAll('nom', 'ASC'),
            'error' => null,
            'success' => null,
        ]);
    }

    public function create(): void
    {
        \Flight::render('categories/form.php', [
            'categorie' => null,
            'action' => '/categories',
            'error' => null,
        ]);
    }

    public function store(): void
    {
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
        $categorie = $this->model->find((int) $id);
        if ($categorie === null) {
            \Flight::redirect('/categories');
            return;
        }

        $this->renderForm($categorie, '/categories/' . (int) $id . '/modifier', null);
    }

    public function update(string $id): void
    {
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
            \Flight::redirect('/categories');
        } catch (Throwable $exception) {
            $this->renderForm(
                ['id' => $categoryId, 'nom' => $nom, 'description' => $description, 'actif' => $actif],
                '/categories/' . $categoryId . '/modifier',
                $this->errorMessage($exception)
            );
        }
    }

    public function delete(string $id): void
    {
        try {
            $this->model->delete((int) $id);
        } catch (Throwable $exception) {
            // La suppression est bloquee si des produits utilisent cette categorie.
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
            return 'Cette categorie existe deja.';
        }

        return 'Impossible d\'enregistrer la categorie.';
    }
}
