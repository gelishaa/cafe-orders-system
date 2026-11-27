<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

class OrderRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, table_number, status FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'table_number' => (int) $row['table_number'],
            'status' => (string) $row['status'],
        ];
    }

    public function findStatus(int $id): ?string
    {
        $order = $this->find($id);
        return $order['status'] ?? null;
    }

    public function itemQuantities(int $orderId): array
    {
        $stmt = $this->pdo->prepare('SELECT menu_item_id, quantity FROM order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(int) $row['menu_item_id']] = (int) $row['quantity'];
        }
        return $result;
    }

    public function create(int $tableNumber, array $lines): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO orders (table_number) VALUES (?)')->execute([$tableNumber]);
            $orderId = (int) $this->pdo->lastInsertId();
            $this->insertLines($orderId, $lines);
            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $orderId, int $tableNumber, array $lines): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE orders SET table_number = ? WHERE id = ?')->execute([$tableNumber, $orderId]);
            $this->pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$orderId]);
            $this->insertLines($orderId, $lines);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function updateStatus(int $id, string $from, string $to): bool
    {
        $stmt = $this->pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
        $stmt->execute([$to, $id, $from]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function countUnfinished(int $tableNumber): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM orders WHERE table_number = ? AND status NOT IN ('served', 'paid')"
        );
        $stmt->execute([$tableNumber]);
        return (int) $stmt->fetchColumn();
    }

    public function markTablePaid(int $tableNumber): int
    {
        $stmt = $this->pdo->prepare(
            "UPDATE orders SET status = 'paid' WHERE table_number = ? AND status = 'served'"
        );
        $stmt->execute([$tableNumber]);
        return $stmt->rowCount();
    }

    public function search(array $filters): array
    {
        $where = [];
        $params = [];
        if (($filters['date'] ?? '') !== '') {
            $where[] = 'DATE(o.created_at) = ?';
            $params[] = $filters['date'];
        }
        if (($filters['status'] ?? '') !== '') {
            $where[] = 'o.status = ?';
            $params[] = $filters['status'];
        }
        if ((int) ($filters['table'] ?? 0) > 0) {
            $where[] = 'o.table_number = ?';
            $params[] = (int) $filters['table'];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->pdo->prepare("
            SELECT o.id, o.table_number, o.status, o.created_at,
                   COALESCE(SUM(oi.quantity * oi.price), 0) AS total,
                   GROUP_CONCAT(CONCAT(m.name, ' × ', oi.quantity) SEPARATOR ', ') AS items
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            LEFT JOIN menu_items m ON m.id = oi.menu_item_id
            {$whereSql}
            GROUP BY o.id
            ORDER BY o.id DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function dishRanking(string $from = '', string $to = ''): array
    {
        $where = [];
        $params = [];
        if ($from !== '') {
            $where[] = 'DATE(o.created_at) >= ?';
            $params[] = $from;
        }
        if ($to !== '') {
            $where[] = 'DATE(o.created_at) <= ?';
            $params[] = $to;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->pdo->prepare("
            SELECT m.id, m.name,
                   SUM(oi.quantity) AS portions,
                   SUM(oi.quantity * oi.price) AS revenue
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN menu_items m ON m.id = oi.menu_item_id
            {$whereSql}
            GROUP BY m.id, m.name
            ORDER BY portions DESC, revenue DESC, m.name ASC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function openBills(): array
    {
        return $this->pdo->query("
            SELECT o.table_number,
                   COUNT(DISTINCT o.id) AS orders_count,
                   SUM(oi.quantity * oi.price) AS total,
                   SUM(o.status <> 'served') AS not_served
            FROM orders o
            JOIN order_items oi ON oi.order_id = o.id
            WHERE o.status <> 'paid'
            GROUP BY o.table_number
            ORDER BY o.table_number
        ")->fetchAll();
    }

    private function insertLines(int $orderId, array $lines): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)'
        );
        foreach ($lines as $line) {
            $stmt->execute([$orderId, $line['menu_item_id'], $line['quantity'], $line['price']]);
        }
    }
}