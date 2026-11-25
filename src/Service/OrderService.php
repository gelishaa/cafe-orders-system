<?php
declare(strict_types=1);

namespace App\Service;

use App\Domain\OrderStatus;
use App\Repository\MenuRepository;
use App\Repository\OrderRepository;
use DateTime;
use InvalidArgumentException;

class OrderService
{
    public const MAX_TABLE = 20;
    public const MAX_QUANTITY = 20;

    public function __construct(
        private MenuRepository $menu,
        private OrderRepository $orders
    ) {
    }

    public function getMenu(): array
    {
        return $this->menu->all();
    }

    public function createOrder(int $tableNumber, array $quantities): int
    {
        $lines = $this->buildLines($tableNumber, $quantities);
        return $this->orders->create($tableNumber, $lines);
    }

    public function updateOrder(int $orderId, int $tableNumber, array $quantities): void
    {
        if ($this->orders->findStatus($orderId) !== OrderStatus::NEW) {
            throw new InvalidArgumentException(
                'Редагувати можна лише нове замовлення, яке ще не готується. Для додаткових страв створіть нове замовлення.'
            );
        }
        $lines = $this->buildLines($tableNumber, $quantities);
        $this->orders->update($orderId, $tableNumber, $lines);
    }

    public function getOrderForEdit(int $orderId): ?array
    {
        $order = $this->orders->find($orderId);
        if ($order === null || $order['status'] !== OrderStatus::NEW) {
            return null;
        }
        return [
            'table' => $order['table_number'],
            'quantities' => $this->orders->itemQuantities($orderId),
        ];
    }

    public function advanceStatus(int $orderId): bool
    {
        $current = $this->orders->findStatus($orderId);
        if ($current === null) {
            return false;
        }
        $next = OrderStatus::next($current);
        if ($next === null) {
            return false;
        }
        return $this->orders->updateStatus($orderId, $current, $next);
    }

    public function cancelOrder(int $orderId): bool
    {
        $status = $this->orders->findStatus($orderId);
        if ($status === null || $status === OrderStatus::PAID) {
            return false;
        }
        return $this->orders->delete($orderId);
    }

    public function payTable(int $tableNumber): bool
    {
        if ($this->orders->countUnfinished($tableNumber) > 0) {
            return false;
        }
        return $this->orders->markTablePaid($tableNumber) > 0;
    }

    public function normalizeFilters(array $input): array
    {
        $date = is_string($input['f_date'] ?? null) ? $input['f_date'] : '';
        $dateObj = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
            $date = '';
        }

        $status = is_string($input['f_status'] ?? null) ? $input['f_status'] : '';
        if (!OrderStatus::isValid($status)) {
            $status = '';
        }

        $table = (int) ($input['f_table'] ?? 0);
        if ($table < 1 || $table > self::MAX_TABLE) {
            $table = 0;
        }

        return ['date' => $date, 'status' => $status, 'table' => $table];
    }

    public function searchOrders(array $filters): array
    {
        return $this->orders->search($filters);
    }

    public function getOpenBills(): array
    {
        return $this->orders->openBills();
    }

    private function buildLines(int $tableNumber, array $quantities): array
    {
        if ($tableNumber < 1 || $tableNumber > self::MAX_TABLE) {
            throw new InvalidArgumentException('Номер столика має бути від 1 до ' . self::MAX_TABLE . '.');
        }

        $prices = [];
        foreach ($this->menu->all() as $item) {
            $prices[$item['id']] = $item['price'];
        }

        $lines = [];
        foreach ($quantities as $menuId => $qty) {
            $menuId = (int) $menuId;
            $qty = (int) $qty;
            if ($qty <= 0) {
                continue;
            }
            if ($qty > self::MAX_QUANTITY) {
                throw new InvalidArgumentException('Максимальна кількість однієї страви — ' . self::MAX_QUANTITY . '.');
            }
            if (!isset($prices[$menuId])) {
                throw new InvalidArgumentException('Обрану страву не знайдено в меню.');
            }
            $lines[] = ['menu_item_id' => $menuId, 'quantity' => $qty, 'price' => $prices[$menuId]];
        }

        if ($lines === []) {
            throw new InvalidArgumentException('Додайте хоча б одну страву до замовлення.');
        }
        return $lines;
    }
}