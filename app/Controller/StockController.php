<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\DetailMouvementStock;
use App\Models\MouvementStock;
use App\Models\PointVente;
use App\Models\Produit;
use App\Support\Auth;
use App\Support\Csrf;
use InvalidArgumentException;
use PDOException;
use RuntimeException;
use Throwable;

class StockController
{
    private Produit $produits;
    private PointVente $pointsVente;
    private MouvementStock $mouvements;
    private DetailMouvementStock $detailsMouvement;

    public function __construct()
    {
        $this->produits = new Produit();
        $this->pointsVente = new PointVente();
        $this->mouvements = new MouvementStock();
        $this->detailsMouvement = new DetailMouvementStock();
    }

    public function index(): void
    {
        $this->requireStockManager();

        $query = \Flight::request()->query;
        $sort = trim((string) ($query->sort ?? 'date_mouvement'));
        $direction = strtolower(trim((string) ($query->dir ?? 'desc')));
        $filterError = null;
        $allowedSorts = [
            'numero_mouvement',
            'type_mouvement',
            'produit',
            'point_vente',
            'utilisateur',
            'date_mouvement',
            'statut',
        ];
        if (!in_array($sort, $allowedSorts, true)) {
            $filterError = 'La colonne de tri sélectionnée est invalide.';
            $sort = 'date_mouvement';
        }
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $filterError = 'Le sens du tri sélectionné est invalide.';
            $direction = 'desc';
        }

        \Flight::render('stock/index.php', [
            'mouvements' => $this->mouvements->getAllWithProducts(100, $sort, $direction),
            'sort' => $sort,
            'direction' => $direction,
            'filterError' => $filterError,
            'success' => Auth::flash('success'),
            'error' => Auth::flash('error'),
        ]);
    }

    public function create(): void
    {
        $this->requireStockManager();
        $this->renderForm([], []);
    }

    public function store(): void
    {
        $this->requireStockManager();
        Csrf::requireValid();

        $request = \Flight::request()->data;
        $productIds = is_array($request->produit_id) ? array_values($request->produit_id) : [];
        $quantities = is_array($request->quantite) ? array_values($request->quantite) : [];
        $pointVenteId = filter_var($request->point_vente_id, FILTER_VALIDATE_INT);
        $type = trim((string) $request->type_mouvement);
        $motif = trim((string) $request->motif);
        $data = [
            'produit_id' => $productIds,
            'quantite' => $quantities,
            'point_vente_id' => (string) $request->point_vente_id,
            'type_mouvement' => $type,
            'motif' => $motif,
        ];

        $errors = $this->validateStockInput($productIds, $quantities, $pointVenteId, $type, $motif);
        if ($errors !== []) {
            $this->renderForm($data, $errors);
            return;
        }

        try {
            $movementId = $this->mouvementStock(
                $productIds,
                $quantities,
                $pointVenteId,
                $motif,
                $type
            );
            Auth::flash('success', 'Mouvement ' . $this->movementNumber($movementId) . ' enregistré.');
            \Flight::redirect('/mouvements-stock');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            $this->renderForm($data, ['global' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            error_log($exception->__toString());
            $this->renderForm($data, ['global' => 'Impossible d’enregistrer le mouvement de stock.']);
        }
    }

    public function show(string $id): void
    {
        $this->requireStockManager();

        $movement = $this->mouvements->findWithProducts((int) $id);
        if ($movement === null) {
            Auth::flash('error', 'Mouvement de stock introuvable.');
            \Flight::redirect('/mouvements-stock');
            return;
        }

        \Flight::render('stock/detail.php', [
            'movement' => $movement,
        ]);
    }

    /**
     * Enregistre une entrée, une sortie ou un ajustement de stock en une seule transaction.
     *
     * Pour AJUSTEMENT, chaque quantité indique le nouveau stock cible.
     *
     * @param array<int, mixed> $productIds
     * @param array<int, mixed> $quantities
     */
    public function mouvementStock(
        array $productIds,
        array $quantities,
        int $pointVenteId,
        string $motif,
        string $typeMouvement = 'ENTREE'
    ): int {
        $this->requireStockManager();

        if (!in_array($typeMouvement, ['ENTREE', 'SORTIE', 'AJUSTEMENT'], true)) {
            throw new InvalidArgumentException('Le type de mouvement est invalide.');
        }
        if ($pointVenteId < 1 || count($productIds) === 0 || count($productIds) !== count($quantities)) {
            throw new InvalidArgumentException('Sélectionnez un point de vente et au moins un produit avec sa quantité.');
        }

        $utilisateurId = Auth::id();
        if ($utilisateurId === null) {
            throw new RuntimeException('Utilisateur non authentifié.');
        }

        $pdo = $this->produits->getPdo();
        $pdo->beginTransaction();

        try {
            $pointVente = $pdo->prepare('SELECT id FROM points_vente WHERE id = :id AND actif = 1');
            $pointVente->execute(['id' => $pointVenteId]);
            if ($pointVente->fetchColumn() === false) {
                throw new InvalidArgumentException('Le point de vente sélectionné est introuvable ou inactif.');
            }

            $lines = [];
            $seenProducts = [];
            $adjustmentDetails = [];
            foreach ($productIds as $index => $rawProductId) {
                $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantities[$index], FILTER_VALIDATE_INT);
                if ($productId === false || $productId < 1 || $quantity === false) {
                    throw new InvalidArgumentException('Chaque ligne doit contenir un produit et une quantité entière.');
                }
                if (isset($seenProducts[$productId])) {
                    throw new InvalidArgumentException('Un produit ne peut apparaître qu’une seule fois dans le mouvement.');
                }
                $seenProducts[$productId] = true;

                if ($quantity < 0 || ($typeMouvement !== 'AJUSTEMENT' && $quantity === 0)) {
                    throw new InvalidArgumentException(
                        $typeMouvement === 'AJUSTEMENT'
                            ? 'La quantité cible doit être positive ou nulle.'
                            : 'La quantité du mouvement doit être supérieure à zéro.'
                    );
                }

                $product = $this->produits->find((int) $productId);
                if ($product === null || (int) $product['actif'] !== 1) {
                    throw new InvalidArgumentException('Un produit sélectionné est introuvable ou inactif.');
                }

                $currentStock = (int) $product['quantite_stock'];
                if ($typeMouvement === 'AJUSTEMENT') {
                    $difference = $quantity - $currentStock;
                    if ($difference === 0) {
                        continue;
                    }
                    $lines[] = [
                        'product_id' => (int) $productId,
                        'quantity' => abs($difference),
                        'stock_after' => $quantity,
                    ];
                    $adjustmentDetails[] = sprintf(
                        '%s : %d vers %d',
                        $product['nom'],
                        $currentStock,
                        $quantity
                    );
                    continue;
                }

                if ($typeMouvement === 'SORTIE' && $quantity > $currentStock) {
                    throw new InvalidArgumentException(
                        sprintf('Stock insuffisant pour %s (stock disponible : %d).', $product['nom'], $currentStock)
                    );
                }
                if ($typeMouvement === 'ENTREE' && $quantity > PHP_INT_MAX - $currentStock) {
                    throw new InvalidArgumentException('La quantité dépasse la limite autorisée.');
                }

                $lines[] = [
                    'product_id' => (int) $productId,
                    'quantity' => $quantity,
                    'stock_after' => $typeMouvement === 'ENTREE'
                        ? $currentStock + $quantity
                        : $currentStock - $quantity,
                ];
            }

            if ($lines === []) {
                throw new InvalidArgumentException('Aucune quantité ne nécessite de mouvement.');
            }

            if ($typeMouvement === 'AJUSTEMENT' && $adjustmentDetails !== []) {
                $motif = trim($motif . ' — ' . implode('; ', $adjustmentDetails), ' —');
            }

            $date = date('Y-m-d H:i:s');
            $movementId = $this->mouvements->create([
                'numero_mouvement' => 'MVT-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(5))),
                'point_vente_id' => $pointVenteId,
                'type_mouvement' => $typeMouvement,
                'motif' => $motif !== '' ? $motif : null,
                'utilisateur_id' => $utilisateurId,
                'date_mouvement' => $date,
                'statut' => 'VALIDE',
            ]);

            foreach ($lines as $line) {
                $this->detailsMouvement->create([
                    'mouvement_id' => $movementId,
                    'produit_id' => $line['product_id'],
                    'quantite' => $line['quantity'],
                ]);
                $this->produits->update($line['product_id'], [
                    'quantite_stock' => $line['stock_after'],
                    'date_modification' => $date,
                ]);
            }

            $pdo->commit();
            return $movementId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function ajusterStock(int $productId, int $quantite, int $pointVenteId): ?int
    {
        $product = $this->produits->find($productId);
        if ($product === null) {
            throw new RuntimeException('Produit introuvable.');
        }

        $currentStock = (int) $product['quantite_stock'];
        if ($currentStock === $quantite) {
            return null;
        }

        return $this->mouvementStock(
            [$productId],
            [$quantite],
            $pointVenteId,
            'Ajustement du stock',
            'AJUSTEMENT'
        );
    }

    /**
     * Valide les champs du formulaire pour afficher les erreurs près des champs.
     * Les règles métier (stock insuffisant, produit inactif) restent vérifiées
     * dans mouvementStock().
     *
     * @param array<int, mixed> $productIds
     * @param array<int, mixed> $quantities
     * @return array<string, mixed>
     */
    private function validateStockInput(
        array $productIds,
        array $quantities,
        $pointVenteId,
        string $type,
        string $motif
    ): array {
        $errors = [];

        if ($pointVenteId === false || $pointVenteId < 1) {
            $errors['point_vente_id'] = 'Sélectionnez un point de vente valide.';
        }

        if (!in_array($type, ['ENTREE', 'SORTIE', 'AJUSTEMENT'], true)) {
            $errors['type_mouvement'] = 'Sélectionnez un type de mouvement valide.';
        }

        if (mb_strlen($motif) > 500) {
            $errors['motif'] = 'Le motif ne peut pas dépasser 500 caractères.';
        }

        if ($productIds === [] || count($productIds) !== count($quantities)) {
            $errors['global'] = 'Ajoutez au moins un produit avec sa quantité.';
            return $errors;
        }

        $seenProducts = [];
        foreach ($productIds as $index => $rawProductId) {
            $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1) {
                $errors['produit_id'][$index] = 'Choisissez un produit.';
            } elseif (isset($seenProducts[$productId])) {
                $errors['produit_id'][$index] = 'Ce produit est déjà présent dans le mouvement.';
            } else {
                $seenProducts[$productId] = true;
            }

            $quantity = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT);
            if ($quantity === false) {
                $errors['quantite'][$index] = 'Saisissez une quantité entière.';
            } elseif ($type === 'AJUSTEMENT' && $quantity < 0) {
                $errors['quantite'][$index] = 'La quantité cible doit être positive ou nulle.';
            } elseif ($type !== 'AJUSTEMENT' && $quantity < 1) {
                $errors['quantite'][$index] = 'La quantité doit être supérieure à zéro.';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $errors
     */
    private function renderForm(array $data, array $errors): void
    {
        $flashError = Auth::flash('error');
        if ($flashError !== null && !isset($errors['global'])) {
            $errors['global'] = $flashError;
        }

        $products = array_values(array_filter(
            $this->produits->getAll('nom', 'ASC'),
            static fn(array $product): bool => (int) $product['actif'] === 1 && empty($product['deleted_at'])
        ));

        \Flight::render('stock/form.php', [
            'data' => $data,
            'errors' => $errors,
            'products' => $products,
            'pointsVente' => $this->pointsVente->getActive(),
        ]);
    }

    private function movementNumber(int $movementId): string
    {
        $movement = $this->mouvements->find($movementId);
        return (string) ($movement['numero_mouvement'] ?? $movementId);
    }

    private function requireStockManager(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');
    }
}
