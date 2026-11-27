<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$auth = authService();
$isAdmin = $auth->isAdmin();
$adminName = $auth->username();

$next = $_GET['next'] ?? $_POST['next'] ?? 'index.php';
if (!is_string($next) || !in_array($next, ['index.php', 'rating.php', 'menu.php'], true)) {
    $next = 'index.php';
}

if ($isAdmin) {
    redirect($next);
}

$error = null;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    if ($auth->attempt($username, $password)) {
        redirect($next);
    }
    $error = 'Невірний логін або пароль.';
}

require __DIR__ . '/views/login.php';