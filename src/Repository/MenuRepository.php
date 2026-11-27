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
            $result[] = $this->toItem($row);
        }
        return $result;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, price FROM menu_items WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->toItem($row);
    }

    public function existsByName(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM menu_items WHERE LOWER(name) = LOWER(?)';
        $params = [$name];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(string $name, float $price): int
    {
        $this->pdo->prepare('INSERT INTO menu_items (name, price) VALUES (?, ?)')->execute([$name, $price]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, float $price): void
    {
        $this->pdo->prepare('UPDATE menu_items SET name = ?, price = ? WHERE id = ?')->execute([$name, $price, $id]);
    }

    public function isUsed(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM order_items WHERE menu_item_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM menu_items WHERE id = ?')->execute([$id]);
    }

    private function toItem(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'price' => (float) $row['price'],
        ];
    }
}