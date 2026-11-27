<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\MenuRepository;
use InvalidArgumentException;

class MenuService
{
    public const MAX_NAME_LENGTH = 100;
    public const MAX_PRICE = 10000;

    public function __construct(private MenuRepository $menu)
    {
    }

    public function getMenu(): array
    {
        return $this->menu->all();
    }

    /** @return array{id:int,name:string,price:float}|null */
    public function getItem(int $id): ?array
    {
        return $this->menu->find($id);
    }

    public function addItem(string $name, string $price): int
    {
        [$name, $value] = $this->validate($name, $price, null);
        return $this->menu->create($name, $value);
    }

    public function updateItem(int $id, string $name, string $price): void
    {
        if ($this->menu->find($id) === null) {
            throw new InvalidArgumentException('Страву не знайдено.');
        }
        [$name, $value] = $this->validate($name, $price, $id);
        $this->menu->update($id, $name, $value);
    }

    public function deleteItem(int $id): void
    {
        if ($this->menu->find($id) === null) {
            throw new InvalidArgumentException('Страву не знайдено.');
        }
        if ($this->menu->isUsed($id)) {
            throw new InvalidArgumentException(
                'Цю страву вже замовляли, тому видалити її не можна. Змініть її назву або ціну.'
            );
        }
        $this->menu->delete($id);
    }

    private function validate(string $name, string $price, ?int $excludeId): array
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        if ($name === '') {
            throw new InvalidArgumentException('Вкажіть назву страви.');
        }
        if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            throw new InvalidArgumentException('Назва задовга (максимум ' . self::MAX_NAME_LENGTH . ' символів).');
        }

        $normalized = str_replace(',', '.', trim($price));
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
            throw new InvalidArgumentException('Ціна має бути числом, наприклад 65 або 65,50.');
        }
        $value = round((float) $normalized, 2);
        if ($value <= 0 || $value > self::MAX_PRICE) {
            throw new InvalidArgumentException('Ціна має бути більшою за 0 і не більшою за ' . self::MAX_PRICE . '.');
        }

        if ($this->menu->existsByName($name, $excludeId)) {
            throw new InvalidArgumentException('Страва з такою назвою вже є в меню.');
        }
        return [$name, $value];
    }
}