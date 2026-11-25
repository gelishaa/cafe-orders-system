<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;

class MenuRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        $rows = $this->pdo->query('SELECT id, name, price FROM menu_items ORDER BY id')->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'price' => (float) $row['price'],
            ];
        }
        return $result;
    }
}