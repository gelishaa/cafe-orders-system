<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$auth = authService();
$isAdmin = $auth->isAdmin();
$adminName = $auth->username();

if (!$isAdmin) {
    redirect('login.php?next=menu.php');
}

$menuService = menuService();
$errors = [];
$form = ['name' => '', 'price' => ''];
$action = $_POST['action'] ?? 'save';
$editId = (int) ($_GET['edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'save') {
        $editId = (int) ($_POST['item_id'] ?? 0);
    }
    try {
        if ($action === 'delete') {
            $menuService->deleteItem((int) ($_POST['item_id'] ?? 0));
            redirect('menu.php?deleted=1');
        }

        $form = [
            'name' => (string) ($_POST['name'] ?? ''),
            'price' => (string) ($_POST['price'] ?? ''),
        ];
        if ($editId) {
            $menuService->updateItem($editId, $form['name'], $form['price']);
            redirect('menu.php?updated=1');
        }
        $menuService->addItem($form['name'], $form['price']);
        redirect('menu.php?added=1');
    } catch (InvalidArgumentException $e) {
        $errors[] = $e->getMessage();
        if ($action === 'delete') {
            $editId = 0;
        }
    }
} elseif ($editId) {
    $item = $menuService->getItem($editId);
    if ($item === null) {
        $editId = 0;
    } else {
        $form = ['name' => $item['name'], 'price' => number_format($item['price'], 2, '.', '')];
    }
}

$items = $menuService->getMenu();
$added = isset($_GET['added']);
$updated = isset($_GET['updated']);
$deleted = isset($_GET['deleted']);

require __DIR__ . '/views/menu.php';