<?php
declare(strict_types=1);

namespace App\Domain;

class OrderStatus
{
    public const NEW = 'new';
    public const PREPARING = 'preparing';
    public const READY = 'ready';
    public const SERVED = 'served';
    public const PAID = 'paid';

    public const LABELS = [
        self::NEW => 'Нове',
        self::PREPARING => 'Готується',
        self::READY => 'Готове',
        self::SERVED => 'Видано',
        self::PAID => 'Оплачено',
    ];

    public const FLOW = [
        self::NEW => self::PREPARING,
        self::PREPARING => self::READY,
        self::READY => self::SERVED,
    ];

    public static function next(string $status): ?string
    {
        return self::FLOW[$status] ?? null;
    }

    public static function isValid(string $status): bool
    {
        return isset(self::LABELS[$status]);
    }
}