<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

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