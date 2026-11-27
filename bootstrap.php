<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

date_default_timezone_set('Europe/Kiev');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/src/helpers.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

function orderService(): \App\Service\OrderService
{
    static $service = null;
    if ($service === null) {
        $pdo = db();
        $service = new \App\Service\OrderService(
            new \App\Repository\MenuRepository($pdo),
            new \App\Repository\OrderRepository($pdo)
        );
    }
    return $service;
}

function authService(): \App\Service\AuthService
{
    static $auth = null;
    if ($auth === null) {
        $auth = new \App\Service\AuthService(new \App\Repository\UserRepository(db()));
    }
    return $auth;
}

function menuService(): \App\Service\MenuService
{
    static $service = null;
    if ($service === null) {
        $service = new \App\Service\MenuService(new \App\Repository\MenuRepository(db()));
    }
    return $service;
}