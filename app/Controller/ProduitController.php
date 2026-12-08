<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Categorie;
use App\Models\HistoriqueAction;
use App\Models\Produit;
use App\Support\Auth;
use App\Support\Csrf;
use PDOException;

class ProduitController
{
    private Produit $produits;
    private Categorie $categories;
    private HistoriqueAction $historique;

    public function __construct()
    {
        $this->produits = new Produit();
        $this->categories = new Categorie();
        $this->historique = new HistoriqueAction();
    }

    public function index(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');

        $query = \Flight::request()->query;
        $search = trim((string) $query->q);
        $categoryRaw = trim((string) $query->categorie);
        $activeRaw = trim((string) $query->actif);
        $lowStockRaw = trim((string) $query->stock_bas);
        $sort = trim((string) ($query->sort ?? 'nom'));
        $direction = strtolower(trim((string) ($query->dir ?? 'asc')));
        $pageRaw = trim((string) ($query->page ?? '1'));
        $categoryId = null;
        $active = null;
        $filterError = null;

        if ($categoryRaw !== '') {
            $parsedCategoryId = filter_var($categoryRaw, FILTER_VALIDATE_INT);
            if (
                $parsedCategoryId === false
                || $parsedCategoryId < 1
                || $this->categories->find((int) $parsedCategoryId) === null
            ) {
                $filterError = 'La catégorie sélectionnée est invalide.';
                $categoryRaw = '';
            } else {
                $categoryId = (int) $parsedCategoryId;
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

        if ($lowStockRaw !== '' && $lowStockRaw !== '1') {
            $filterError = 'Le filtre de stock sélectionné est invalide.';
            $lowStockRaw = '';
        }

        $allowedSorts = ['reference', 'nom', 'categorie', 'prix_vente', 'quantite_stock', 'actif'];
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
        $total = $this->produits->countWithCategoryFilters(
            $search,
            $categoryId,
            $active,
            $lowStockRaw === '1',
            false
        );
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        $flashError = Auth::flash('error');
        \Flight::render('produits/index.php', [
            'produits' => $this->produits->searchWithCategory(
                $search,
                $categoryId,
                $active,
                $lowStockRaw === '1',
                $sort,
                $direction,
                $perPage,
                ($page - 1) * $perPage,
                false
            ),
            'categories' => $this->categories->getAll('nom', 'ASC'),
            'canManage' => Auth::hasRole('ADMINISTRATEUR', 'GESTIONNAIRE'),
            'success' => Auth::flash('success'),
            'error' => $filterError ?? $flashError,
            'search' => $search,
            'categoryFilter' => $categoryRaw,
            'activeFilter' => $activeRaw,
            'lowStockFilter' => $lowStockRaw,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    public function create(): void
    {
        $this->requireManager();
        $this->renderForm(null, [], []);
    }

    public function show(string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT');

        $product = $this->produits->findWithCategory((int) $id);
        if ($product === null) {
            Auth::flash('error', 'Produit introuvable.');
            \Flight::redirect('/produits');
            return;
        }

        \Flight::render('produits/detail.php', [
            'product' => $product,
            'canManage' => Auth::hasRole('ADMINISTRATEUR', 'GESTIONNAIRE'),
        ]);
    }

    public function store(): void
    {
        $this->requireManager();
        Csrf::requireValid();
        $data = $this->requestData();
        $errors = $this->validate($data);

        if ($errors !== []) {
            $this->renderForm(null, $data, $errors);
            return;
        }

        try {
            $this->produits->createWithPriceHistory([
                'reference' => $data['reference'],
                'nom' => $data['nom'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'prix_vente' => (int) $data['prix_vente'],
                'quantite_stock' => (int) $data['quantite_stock'],
                'seuil_alerte' => (int) $data['seuil_alerte'],
                'categorie_id' => (int) $data['categorie_id'],
                'actif' => 1,
            ], (int) Auth::id());

            Auth::flash('success', 'Le produit a été créé.');
            \Flight::redirect('/produits');
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            $errors['global'] = 'Impossible de créer le produit. Vérifiez la référence et les informations saisies.';
            $this->renderForm(null, $data, $errors);
        }
    }

    public function edit(string $id): void
    {
        $this->requireManager();
        $product = $this->produits->find((int) $id);

        if ($product === null) {
            Auth::flash('error', 'Produit introuvable.');
            \Flight::redirect('/produits');
            return;
        }

        $this->renderForm($product, [], []);
    }

    public function update(string $id): void
    {
        $this->requireManager();
        Csrf::requireValid();
        $productId = (int) $id;
        $product = $this->produits->find($productId);

        if ($product === null) {
            Auth::flash('error', 'Produit introuvable.');
            \Flight::redirect('/produits');
            return;
        }

        $data = $this->requestData();
        $errors = $this->validate($data, $productId);
        if (!in_array($data['actif'], ['0', '1'], true)) {
            $errors['actif'] = 'Veuillez sélectionner un état valide.';
        }

        if ($errors !== []) {
            $this->renderForm(array_merge($product, $data), $data, $errors);
            return;
        }

        try {
            $this->produits->updateWithPriceHistory($productId, [
                'reference' => $data['reference'],
                'nom' => $data['nom'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'prix_vente' => (int) $data['prix_vente'],
                'quantite_stock' => (int) $data['quantite_stock'],
                'seuil_alerte' => (int) $data['seuil_alerte'],
                'categorie_id' => (int) $data['categorie_id'],
                'actif' => (int) $data['actif'],
                'date_modification' => date('Y-m-d H:i:s'),
            ], (int) Auth::id(), trim($data['motif']) ?: 'Modification du prix via la gestion des produits');

            Auth::flash('success', 'Le produit a été modifié.');
            \Flight::redirect('/produits');
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            $errors['global'] = 'Impossible de modifier le produit. Vérifiez la référence et les informations saisies.';
            $this->renderForm(array_merge($product, $data), $data, $errors);
        }
    }

    public function toggleActive(string $id): void
    {
        $this->requireManager();
        Csrf::requireValid();
        $product = $this->produits->find((int) $id);

        if ($product === null) {
            Auth::flash('error', 'Produit introuvable.');
            \Flight::redirect('/produits');
            return;
        }
        if (!empty($product['deleted_at'])) {
            Auth::flash('error', 'Produit supprimé : impossible de changer son état.');
            \Flight::redirect('/produits');
            return;
        }

        $activate = (int) $product['actif'] !== 1;
        $this->produits->update((int) $id, [
            'actif' => $activate ? 1 : 0,
            'date_modification' => date('Y-m-d H:i:s'),
        ]);
        $this->historique->log(
            Auth::id(),
            $activate ? 'reactiver' : 'desactiver',
            'produit',
            (int) $id,
            ['reference' => $product['reference'] ?? null, 'nom' => $product['nom'] ?? null]
        );

        Auth::flash('success', $activate ? 'Produit réactivé.' : 'Produit désactivé.');
        \Flight::redirect('/produits');
    }

    public function delete(string $id): void
    {
        $this->requireManager();
        Csrf::requireValid();
        $productId = (int) $id;
        $product = $this->produits->find($productId);

        if ($product === null) {
            Auth::flash('error', 'Produit introuvable.');
            \Flight::redirect('/produits');
            return;
        }
        if (!empty($product['deleted_at'])) {
            Auth::flash('error', 'Ce produit est déjà supprimé.');
            \Flight::redirect('/produits');
            return;
        }

        try {
            $this->produits->softDelete($productId);
            $this->historique->log(
                Auth::id(),
                'supprimer_logique',
                'produit',
                $productId,
                ['reference' => $product['reference'] ?? null, 'nom' => $product['nom'] ?? null]
            );
            Auth::flash('success', 'Produit supprimé (suppression logique).');
        } catch (\Throwable $exception) {
            error_log($exception->__toString());
            Auth::flash('error', 'Suppression impossible.');
        }

        \Flight::redirect('/produits');
    }

    /**
     * @param array<string, mixed>|null $product
     * @param array<string, string> $data
     * @param array<string, string> $errors
     */
    private function renderForm(?array $product, array $data, array $errors): void
    {
        $flashError = Auth::flash('error');
        if ($flashError !== null && !isset($errors['global'])) {
            $errors['global'] = $flashError;
        }

        \Flight::render('produits/form.php', [
            'product' => $product,
            'data' => $data,
            'errors' => $errors,
            'categories' => $this->categories->getAll('nom', 'ASC'),
            'action' => $product === null
                ? '/produits/nouveau'
                : '/produits/' . (int) $product['id'] . '/modifier',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function requestData(): array
    {
        $request = \Flight::request()->data;

        return [
            'reference' => trim((string) $request->reference),
            'nom' => trim((string) $request->nom),
            'description' => trim((string) $request->description),
            'prix_vente' => trim((string) $request->prix_vente),
            'quantite_stock' => trim((string) $request->quantite_stock),
            'seuil_alerte' => trim((string) $request->seuil_alerte),
            'categorie_id' => trim((string) $request->categorie_id),
            'actif' => trim((string) ($request->actif ?? '1')),
            'motif' => trim((string) $request->motif),
        ];
    }

    /**
     * @param array<string, string> $data
     * @return array<string, string>
     */
    private function validate(array $data, ?int $ignoreId = null): array
    {
        $errors = [];

        if ($data['reference'] === '') {
            $errors['reference'] = 'La référence est obligatoire.';
        } elseif (mb_strlen($data['reference']) > 100) {
            $errors['reference'] = 'La référence ne peut pas dépasser 100 caractères.';
        } elseif ($this->produits->referenceExists($data['reference'], $ignoreId)) {
            $errors['reference'] = 'Cette référence est déjà utilisée.';
        }

        if ($data['nom'] === '') {
            $errors['nom'] = 'Le nom du produit est obligatoire.';
        } elseif (mb_strlen($data['nom']) > 150) {
            $errors['nom'] = 'Le nom ne peut pas dépasser 150 caractères.';
        }

        if (mb_strlen($data['description']) > 1000) {
            $errors['description'] = 'La description ne peut pas dépasser 1000 caractères.';
        }

        if (mb_strlen($data['motif']) > 255) {
            $errors['motif'] = 'Le motif ne peut pas dépasser 255 caractères.';
        }

        foreach (['prix_vente' => 'Le prix', 'quantite_stock' => 'Le stock', 'seuil_alerte' => 'Le seuil d’alerte'] as $field => $label) {
            $value = filter_var($data[$field], FILTER_VALIDATE_INT);
            if ($value === false || $value < 0) {
                $errors[$field] = $label . ' doit être un entier positif ou nul.';
            }
        }

        $categoryId = filter_var($data['categorie_id'], FILTER_VALIDATE_INT);
        if ($categoryId === false || $this->categories->find((int) $categoryId) === null) {
            $errors['categorie_id'] = 'Veuillez sélectionner une catégorie valide.';
        }

        return $errors;
    }

    private function requireManager(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');
    }
}
