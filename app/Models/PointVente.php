<?php
declare(strict_types=1);
namespace App\Models;
class PointVente extends BaseModel
{
    protected string $table = 'points_vente';

    public function getActive(): array
    {
        $statement = $this->pdo->query('SELECT * FROM points_vente WHERE actif = 1 ORDER BY nom ASC');
        return $statement->fetchAll();
    }
}
