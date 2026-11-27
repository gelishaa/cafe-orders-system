<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Service\OrderService;

$auth = authService();
$isAdmin = $auth->isAdmin();
$adminName = $auth->username();

if (!$isAdmin) {
    redirect('login.php?next=rating.php');
}

$service = orderService();
$period = $service->normalizePeriod($_GET);
$ranking = $service->getDishRanking($period);
$limit = OrderService::RANKING_LIMIT;

$today = date('Y-m-d');
$presets = [
    'Сьогодні' => [$today, $today],
    '7 днів' => [date('Y-m-d', strtotime('-6 days')), $today],
    '30 днів' => [date('Y-m-d', strtotime('-29 days')), $today],
];

require __DIR__ . '/views/rating.php';