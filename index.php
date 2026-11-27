<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Domain\OrderStatus;
use App\Service\OrderService;

$service = orderService();
$auth = authService();
$isAdmin = $auth->isAdmin();
$adminName = $auth->username();
$errors = [];
$table = max(1, min(OrderService::MAX_TABLE, (int) ($_GET['table'] ?? 1)));
$quantities = [];
$editId = (int) ($_GET['edit'] ?? $_POST['order_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';

    if ($action === 'advance') {
        $service->advanceStatus((int) ($_POST['order_id'] ?? 0));
        redirect('index.php');
    }

    if ($action === 'pay_table') {
        $t = (int) ($_POST['table_number'] ?? 0);
        redirect('index.php?' . ($service->payTable($t) ? 'paid=' : 'payfail=') . $t);
    }

    if ($action === 'cancel') {
        $ok = $service->cancelOrder((int) ($_POST['order_id'] ?? 0));
        redirect('index.php?cancelled=' . ($ok ? 1 : 0));
    }

    $table = (int) ($_POST['table_number'] ?? 0);
    $quantities = is_array($_POST['items'] ?? null) ? $_POST['items'] : [];
    try {
        if ($editId) {
            $service->updateOrder($editId, $table, $quantities);
            redirect('index.php?updated=' . $editId);
        }
        redirect('index.php?created=' . $service->createOrder($table, $quantities));
    } catch (InvalidArgumentException $e) {
        $errors[] = $e->getMessage();
    }
} elseif ($editId) {
    $order = $service->getOrderForEdit($editId);
    if ($order === null) {
        $editId = 0;
    } else {
        $table = $order['table'];
        $quantities = $order['quantities'];
    }
}

$menu = $service->getMenu();

$filters = $service->normalizeFilters($_GET);
$fDate = $filters['date'];
$fStatus = $filters['status'];
$fTable = $filters['table'];
$filtered = $fDate !== '' || $fStatus !== '' || $fTable > 0;
$orders = $service->searchOrders($filters);

$bills = $service->getOpenBills();
$billMap = [];
foreach ($bills as $b) {
    $billMap[$b['table_number']] = (float) $b['total'];
}

$createdId = isset($_GET['created']) ? (int) $_GET['created'] : null;
$updatedId = isset($_GET['updated']) ? (int) $_GET['updated'] : null;
$cancelled = isset($_GET['cancelled']) ? (int) $_GET['cancelled'] : null;
$paidTable = isset($_GET['paid']) ? (int) $_GET['paid'] : null;
$payFail = isset($_GET['payfail']) ? (int) $_GET['payfail'] : null;

$maxTable = OrderService::MAX_TABLE;
$maxQty = OrderService::MAX_QUANTITY;
$statusLabels = OrderStatus::LABELS;
$statusFlow = OrderStatus::FLOW;

require __DIR__ . '/views/orders.php';