<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Categorie;
use App\Support\Auth;

class HomeController
{
    public function index(): void
    {
        \Flight::render('welcome.php', [
            'message' => 'Hello FlightPHP !',
        ]);
    }

    public function testPdo(): void
    {
        Auth::requireRole('ADMINISTRATEUR');

        try {
            $pdo = \Flight::app()->get('db');
            if (!$pdo instanceof \PDO) {
                throw new \RuntimeException('Connexion PDO non enregistrée.');
            }

            $pdo->query('SELECT 1')->fetchColumn();
            $categories = (new Categorie($pdo))->getAll('id', 'ASC');

            \Flight::json([
                'success' => true,
                'message' => 'Connexion PDO SQLite fonctionnelle',
                'categorie_count' => count($categories),
                'categories' => $categories,
            ]);
        } catch (\Throwable $exception) {
            \Flight::json([
                'success' => false,
                'message' => 'Erreur PDO',
                'error' => $exception->getMessage(),
            ], 500);
        }
    }
}
