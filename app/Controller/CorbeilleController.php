<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Categorie;
use App\Models\HistoriqueAction;
use App\Models\Produit;
use App\Models\Utilisateur;
use App\Support\Auth;
use App\Support\Csrf;
use Throwable;

class CorbeilleController
{
    private Produit $produits;
    private Categorie $categories;
    private Utilisateur $utilisateurs;
    private HistoriqueAction $historique;

    /** @var array<string, array{label:string, article:string}> */
    private const TYPES = [
        'produits' => ['label' => 'Produit', 'article' => 'le'],
        'categories' => ['label' => 'Catégorie', 'article' => 'la'],
        'utilisateurs' => ['label' => 'Utilisateur', 'article' => "l'"],
    ];

    public function __construct()
    {
        $this->produits = new Produit();
        $this->categories = new Categorie();
        $this->utilisateurs = new Utilisateur();
        $this->historique = new HistoriqueAction();
    }

    public function index(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');

        \Flight::render('corbeille/index.php', [
            'produits' => $this->produits->trashed(),
            'categories' => $this->categories->trashed(),
            'utilisateurs' => $this->utilisateurs->trashed(),
            'canPurge' => Auth::hasRole('ADMINISTRATEUR'),
            'flashSuccess' => Auth::flash('success'),
            'flashError' => Auth::flash('error'),
        ]);
    }

    public function restore(string $type, string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');
        Csrf::requireValid();

        [$model, $table, $label] = $this->resolveType($type);
        $itemId = (int) $id;
        $item = $model->findWithDeleted($itemId);

        if ($item === null) {
            Auth::flash('error', $label . ' introuvable.');
            \Flight::redirect('/corbeille');
            return;
        }
        if (empty($item['deleted_at'])) {
            Auth::flash('error', $label . ' n\'est pas dans la corbeille.');
            \Flight::redirect('/corbeille');
            return;
        }

        $check = $this->canRestore($type, $item);
        if ($check !== null) {
            Auth::flash('error', $check);
            \Flight::redirect('/corbeille');
            return;
        }

        try {
            $model->restore($itemId);
            $this->historique->log(
                Auth::id(),
                'restaurer',
                $table,
                $itemId,
                $this->detailsFor($type, $item)
            );
            Auth::flash('success', $label . ' restauré(e) avec succès.');
        } catch (Throwable $exception) {
            error_log($exception->__toString());
            Auth::flash('error', 'Restauration impossible.');
        }

        \Flight::redirect('/corbeille');
    }

    public function forceDelete(string $type, string $id): void
    {
        Auth::requireRole('ADMINISTRATEUR');
        Csrf::requireValid();

        [$model, $table, $label] = $this->resolveType($type);
        $itemId = (int) $id;
        $item = $model->findWithDeleted($itemId);

        if ($item === null) {
            Auth::flash('error', $label . ' introuvable.');
            \Flight::redirect('/corbeille');
            return;
        }
        if (empty($item['deleted_at'])) {
            Auth::flash('error', $label . ' doit être dans la corbeille avant la suppression définitive.');
            \Flight::redirect('/corbeille');
            return;
        }

        $check = $this->canForceDelete($type, $item);
        if ($check !== null) {
            Auth::flash('error', $check);
            \Flight::redirect('/corbeille');
            return;
        }

        try {
            $model->delete($itemId);
            $this->historique->log(
                Auth::id(),
                'supprimer_definitif',
                $table,
                $itemId,
                $this->detailsFor($type, $item)
            );
            Auth::flash('success', $label . ' supprimé(e) définitivement.');
        } catch (Throwable $exception) {
            error_log($exception->__toString());
            Auth::flash('error', 'Suppression définitive impossible : cet élément est encore référencé par des données liées.');
        }

        \Flight::redirect('/corbeille');
    }

    /**
     * @return array{0: Categorie|Produit|Utilisateur, 1: string, 2: string}
     */
    private function resolveType(string $type): array
    {
        $type = trim($type);
        if (!array_key_exists($type, self::TYPES)) {
            Auth::flash('error', 'Type d\'élément invalide.');
            \Flight::redirect('/corbeille');
            exit;
        }

        $model = match ($type) {
            'categories' => $this->categories,
            'produits' => $this->produits,
            'utilisateurs' => $this->utilisateurs,
        };

        return [$model, $type, self::TYPES[$type]['label']];
    }

    /**
     * @param array<string,mixed> $item
     */
    private function canRestore(string $type, array $item): ?string
    {
        if ($type === 'produits') {
            $categorie = $this->categories->findWithDeleted((int) $item['categorie_id']);
            if ($categorie === null || !empty($categorie['deleted_at'])) {
                return 'Restauration impossible : la catégorie du produit est supprimée. Restaurez d\'abord la catégorie.';
            }
        }

        return null;
    }

    /**
     * @param array<string,mixed> $item
     */
    private function canForceDelete(string $type, array $item): ?string
    {
        if ($type === 'categories') {
            $linked = $this->categories->countProduits((int) $item['id']);
            if ($linked > 0) {
                return "Suppression définitive impossible : cette catégorie est encore utilisée par {$linked} produit(s) non supprimé(s).";
            }
            $linkedAny = $this->categories->countProduitsIncludingDeleted((int) $item['id']);
            if ($linkedAny > 0) {
                return "Suppression définitive impossible : cette catégorie est encore référencée par {$linkedAny} produit(s) (y compris dans la corbeille). Supprimez ou réaffectez ces produits d'abord.";
            }
        }

        if ($type === 'utilisateurs') {
            $userId = (int) $item['id'];
            if (Auth::id() === $userId) {
                return 'Vous ne pouvez pas supprimer définitivement votre propre compte.';
            }
            if (($item['role_nom'] ?? '') === 'ADMINISTRATEUR' && $this->utilisateurs->countActiveAdministrators($userId) === 0) {
                return 'Suppression définitive impossible : il s\'agit du dernier administrateur actif.';
            }
        }

        return null;
    }

    /**
     * @param array<string,mixed> $item
     * @return array<string,mixed>
     */
    private function detailsFor(string $type, array $item): array
    {
        return match ($type) {
            'produits' => ['reference' => $item['reference'] ?? null, 'nom' => $item['nom'] ?? null],
            'categories' => ['nom' => $item['nom'] ?? null],
            'utilisateurs' => ['email_hash' => hash('sha256', (string) ($item['email'] ?? '')), 'role' => $item['role_nom'] ?? null],
            default => [],
        };
    }
}
