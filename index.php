<?php
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);
require __DIR__ . '/db.php';

const MAX_TABLE = 20;
const MAX_QTY = 20;

const STATUS_LABELS = [
    'new' => 'Нове',
    'preparing' => 'Готується',
    'ready' => 'Готове',
    'served' => 'Видано',
    'paid' => 'Оплачено',
];

const STATUS_FLOW = [
    'new' => 'preparing',
    'preparing' => 'ready',
    'ready' => 'served',
];

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

$pdo = db();
$menu = $pdo->query('SELECT id, name, price FROM menu_items ORDER BY id')->fetchAll();
$errors = [];
$table = max(1, min(MAX_TABLE, (int) ($_GET['table'] ?? 1)));
$quantities = [];

$editId = (int) ($_GET['edit'] ?? $_POST['order_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'advance') {
    $id = (int) ($_POST['order_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
    $stmt->execute([$id]);
    $current = $stmt->fetchColumn();
    if ($current !== false && isset(STATUS_FLOW[$current])) {
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?')
            ->execute([STATUS_FLOW[$current], $id, $current]);
    }
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay_table') {
    $t = (int) ($_POST['table_number'] ?? 0);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE table_number = ? AND status NOT IN ('served', 'paid')");
    $stmt->execute([$t]);
    if ((int) $stmt->fetchColumn() === 0) {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE table_number = ? AND status = 'served'");
        $stmt->execute([$t]);
        if ($stmt->rowCount() > 0) {
            header('Location: index.php?paid=' . $t);
            exit;
        }
    }
    header('Location: index.php?payfail=' . $t);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ? AND status <> 'paid'");
    $stmt->execute([(int) ($_POST['order_id'] ?? 0)]);
    header('Location: index.php?cancelled=' . $stmt->rowCount());
    exit;
}

if ($editId && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare("SELECT table_number FROM orders WHERE id = ? AND status = 'new'");
    $stmt->execute([$editId]);
    $found = $stmt->fetchColumn();
    if ($found === false) {
        $editId = 0;
    } else {
        $table = (int) $found;
        $stmt = $pdo->prepare('SELECT menu_item_id, quantity FROM order_items WHERE order_id = ?');
        $stmt->execute([$editId]);
        foreach ($stmt->fetchAll() as $row) {
            $quantities[$row['menu_item_id']] = $row['quantity'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $table = (int) ($_POST['table_number'] ?? 0);
    $quantities = is_array($_POST['items'] ?? null) ? $_POST['items'] : [];

    if ($table < 1 || $table > MAX_TABLE) {
        $errors[] = 'Номер столика має бути від 1 до ' . MAX_TABLE . '.';
    }

    if ($editId) {
        $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
        $stmt->execute([$editId]);
        $status = $stmt->fetchColumn();
        if ($status !== 'new') {
            $errors[] = 'Редагувати можна лише нове замовлення, яке ще не готується. Для додаткових страв створіть нове замовлення.';
        }
    }

    $priceById = array_column($menu, 'price', 'id');
    $lines = [];
    foreach ($quantities as $menuId => $qty) {
        $menuId = (int) $menuId;
        $qty = (int) $qty;
        if ($qty <= 0) {
            continue;
        }
        if ($qty > MAX_QTY) {
            $errors[] = 'Максимальна кількість однієї страви — ' . MAX_QTY . '.';
            break;
        }
        if (!isset($priceById[$menuId])) {
            $errors[] = 'Обрану страву не знайдено в меню.';
            break;
        }
        $lines[] = [$menuId, $qty, $priceById[$menuId]];
    }
    if (!$errors && !$lines) {
        $errors[] = 'Додайте хоча б одну страву до замовлення.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            if ($editId) {
                $pdo->prepare('UPDATE orders SET table_number = ? WHERE id = ?')->execute([$table, $editId]);
                $pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$editId]);
                $orderId = $editId;
            } else {
                $pdo->prepare('INSERT INTO orders (table_number) VALUES (?)')->execute([$table]);
                $orderId = (int) $pdo->lastInsertId();
            }
            $stmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)'
            );
            foreach ($lines as [$menuId, $qty, $price]) {
                $stmt->execute([$orderId, $menuId, $qty, $price]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        header('Location: index.php?' . ($editId ? 'updated=' : 'created=') . $orderId);
        exit;
    }
}

$fDate = $_GET['f_date'] ?? '';
$fStatus = $_GET['f_status'] ?? '';
$fTable = (int) ($_GET['f_table'] ?? 0);

$dateObj = DateTime::createFromFormat('Y-m-d', $fDate);
if (!$dateObj || $dateObj->format('Y-m-d') !== $fDate) {
    $fDate = '';
}
if (!isset(STATUS_LABELS[$fStatus])) {
    $fStatus = '';
}
if ($fTable < 1 || $fTable > MAX_TABLE) {
    $fTable = 0;
}

$where = [];
$params = [];
if ($fDate !== '') {
    $where[] = 'DATE(o.created_at) = ?';
    $params[] = $fDate;
}
if ($fStatus !== '') {
    $where[] = 'o.status = ?';
    $params[] = $fStatus;
}
if ($fTable > 0) {
    $where[] = 'o.table_number = ?';
    $params[] = $fTable;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$filtered = $where !== [];

$ordersStmt = $pdo->prepare("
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
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll();

$bills = $pdo->query("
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
$billMap = [];
foreach ($bills as $b) {
    $billMap[$b['table_number']] = (float) $b['total'];
}
$paidTable = isset($_GET['paid']) ? (int) $_GET['paid'] : null;
$payFail = isset($_GET['payfail']) ? (int) $_GET['payfail'] : null;

$createdId = isset($_GET['created']) ? (int) $_GET['created'] : null;
$updatedId = isset($_GET['updated']) ? (int) $_GET['updated'] : null;
$cancelled = isset($_GET['cancelled']) ? (int) $_GET['cancelled'] : null;
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Cafe Orders</title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #0f1115; --surface: #181b22; --surface-2: #1f232c; --border: #2a303c;
            --text: #e6e8ee; --muted: #9aa3b2; --accent: #e0a458; --danger: #f0716f; --success: #5fd0a0;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text);
               font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; line-height: 1.5; }
        .container { max-width: 980px; margin: 0 auto; padding: 28px 20px 48px; }
        h1 { font-size: 1.7rem; margin: 0 0 20px; }
        h2 { font-size: 1.2rem; margin: 32px 0 12px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 20px; }
        .muted { color: var(--muted); }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; border: 1px solid; }
        .alert--ok  { background: #10281f; border-color: #1f5a41; color: var(--success); }
        .alert--err { background: #2d1717; border-color: #6b2b2b; color: var(--danger); }
        label.field { display: flex; flex-direction: column; gap: 6px; max-width: 220px; margin-bottom: 16px; }
        input[type=number] { background: var(--bg); color: var(--text); border: 1px solid var(--border);
                             border-radius: 8px; padding: 9px 12px; font-size: 1rem; width: 100%; }
        input[type=number]:focus { outline: 2px solid var(--accent); outline-offset: 1px; }
        .row { display: grid; grid-template-columns: 1fr auto 90px; gap: 16px; align-items: center;
               padding: 8px 12px; margin-bottom: 8px; background: var(--surface-2);
               border: 1px solid var(--border); border-radius: 8px; }
        button { background: var(--accent); color: #1a1305; border: 0; border-radius: 8px;
                 padding: 10px 18px; font-size: 0.95rem; font-weight: 600; cursor: pointer; margin-top: 12px; }
        button:hover { filter: brightness(1.08); }
        .table-wrap { padding: 0; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 16px; text-align: left; border-bottom: 1px solid var(--border); }
        th { font-size: 0.8rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); background: var(--surface-2); }
        tbody tr:last-child td { border-bottom: 0; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .8rem; font-weight: 600; }
        .badge--new { background: #1d2a44; color: #7fb0ff; }
        .badge--preparing { background: #3a2c12; color: var(--accent); }
        .badge--ready { background: #12372a; color: var(--success); }
        .badge--served { background: #2a2540; color: #b9a6ff; }
        .badge--paid { background: #262b35; color: var(--muted); }
        .link { color: var(--accent); margin-right: 8px; font-size: .9rem; }
        td.actions { white-space: nowrap; }
        .btn-small { padding: 4px 10px; font-size: .8rem; margin-top: 0; }
        .btn-danger { background: var(--danger); }
        input[type=date], select { background: var(--bg); color: var(--text); border: 1px solid var(--border);
                                   border-radius: 8px; padding: 9px 12px; font-size: 1rem; }
        .filters { display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 16px; }
        .filters label.field { margin-bottom: 0; }
        .filters button { margin-top: 0; }
        .alert--warn { background: #2e2410; border-color: #6b5320; color: var(--accent); }
        .bills { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
        .bill { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px; }
    </style>
</head>
<body>
<div class="container">
    <h1>☕ Cafe Orders</h1>

    <?php if ($createdId): ?>
        <div class="alert alert--ok">Замовлення №<?= e($createdId) ?> успішно створено.</div>
    <?php endif; ?>
    <?php if ($updatedId): ?>
        <div class="alert alert--ok">Замовлення №<?= e($updatedId) ?> оновлено.</div>
    <?php endif; ?>
    <?php if ($cancelled === 1): ?>
        <div class="alert alert--ok">Замовлення скасовано.</div>
    <?php elseif ($cancelled === 0): ?>
        <div class="alert alert--err">Не вдалося скасувати: оплачене замовлення скасувати не можна.</div>
    <?php endif; ?>
    <?php if ($paidTable): ?>
        <div class="alert alert--ok">Рахунок столика <?= e($paidTable) ?> оплачено.</div>
    <?php endif; ?>
    <?php if ($payFail): ?>
        <div class="alert alert--err">Столик <?= e($payFail) ?> оплатити не можна: не всі замовлення видані.</div>
    <?php endif; ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert--err"><?= e($error) ?></div>
    <?php endforeach; ?>

    <h2><?= $editId ? 'Редагування замовлення #' . e($editId) : 'Нове замовлення' ?></h2>
    <form method="post" class="card" id="form">
        <?php if ($editId): ?>
            <input type="hidden" name="order_id" value="<?= e($editId) ?>">
        <?php endif; ?>
        <label class="field">
            <span>Номер столика</span>
            <input type="number" name="table_number" min="1" max="<?= MAX_TABLE ?>" value="<?= e($table) ?>" required>
        </label>
        <div id="bill-warning" class="alert alert--warn" style="display:none"></div>
        <?php foreach ($menu as $item): ?>
            <label class="row">
                <span><?= e($item['name']) ?></span>
                <span class="muted"><?= e(number_format((float) $item['price'], 2, ',', ' ')) ?> грн</span>
                <input type="number" name="items[<?= e($item['id']) ?>]" min="0" max="<?= MAX_QTY ?>"
                       value="<?= e($quantities[$item['id']] ?? 0) ?>">
            </label>
        <?php endforeach; ?>
        <button type="submit"><?= $editId ? 'Зберегти зміни' : 'Створити замовлення' ?></button>
        <?php if ($editId): ?>
            <a class="link" href="index.php">Відмінити</a>
        <?php endif; ?>
    </form>

    <h2>Відкриті рахунки</h2>
    <?php if (!$bills): ?>
        <div class="card muted">Відкритих рахунків немає.</div>
    <?php else: ?>
        <div class="bills">
            <?php foreach ($bills as $b): ?>
                <div class="card bill">
                    <div>
                        <b>Стіл <?= e($b['table_number']) ?></b><br>
                        <span class="muted">Замовлень: <?= e($b['orders_count']) ?> · <?= e(number_format((float) $b['total'], 2, ',', ' ')) ?> грн</span>
                    </div>
                    <?php if ((int) $b['not_served'] === 0): ?>
                        <form method="post" onsubmit="return confirm('Оплатити рахунок столика <?= e($b['table_number']) ?>?')">
                            <input type="hidden" name="action" value="pay_table">
                            <input type="hidden" name="table_number" value="<?= e($b['table_number']) ?>">
                            <button type="submit" class="btn-small">Оплатити</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">Є невидані</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2>Замовлення</h2>
    <form method="get" class="card filters">
        <label class="field">
            <span>Дата</span>
            <input type="date" name="f_date" value="<?= e($fDate) ?>">
        </label>
        <label class="field">
            <span>Статус</span>
            <select name="f_status">
                <option value="">Усі</option>
                <?php foreach (STATUS_LABELS as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $fStatus === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">
            <span>Столик</span>
            <input type="number" name="f_table" min="1" max="<?= MAX_TABLE ?>" value="<?= $fTable ?: '' ?>">
        </label>
        <button type="submit">Знайти</button>
        <?php if ($filtered): ?>
            <a class="link" href="index.php">Скинути</a>
        <?php endif; ?>
    </form>
    <?php if (!$orders): ?>
        <div class="card muted"><?= $filtered ? 'За цими умовами нічого не знайдено.' : 'Замовлень поки немає.' ?></div>
    <?php else: ?>
        <div class="card table-wrap">
            <table>
                <thead>
                    <tr><th>№</th><th>Столик</th><th>Склад</th><th>Статус</th><th>Сума</th><th>Створено</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= e($o['id']) ?></td>
                        <td><?= e($o['table_number']) ?></td>
                        <td><?= e($o['items']) ?></td>
                        <td><span class="badge badge--<?= e($o['status']) ?>"><?= e(STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
                        <td><?= e(number_format((float) $o['total'], 2, ',', ' ')) ?> грн</td>
                        <td class="muted"><?= e($o['created_at']) ?></td>
                        <td class="actions">
                            <?php if ($o['status'] !== 'paid'): ?>
                                <?php if (isset(STATUS_FLOW[$o['status']])): ?>
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="action" value="advance">
                                        <input type="hidden" name="order_id" value="<?= e($o['id']) ?>">
                                        <button type="submit" class="btn-small">→ <?= e(STATUS_LABELS[STATUS_FLOW[$o['status']]]) ?></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($o['status'] === 'new'): ?>
                                    <a class="link" href="index.php?edit=<?= e($o['id']) ?>#form">Редагувати</a>
                                <?php else: ?>
                                    <a class="link" href="index.php?table=<?= e($o['table_number']) ?>#form">+ Дозамовлення</a>
                                <?php endif; ?>
                                <form method="post" style="display:inline" onsubmit="return confirm('Скасувати це замовлення?')">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="order_id" value="<?= e($o['id']) ?>">
                                    <button type="submit" class="btn-small btn-danger">Скасувати</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<script>
    const openBills = <?= json_encode($billMap) ?>;
    const editing = <?= $editId ? 'true' : 'false' ?>;
    const tableInput = document.querySelector('input[name=table_number]');
    const warning = document.getElementById('bill-warning');
    function checkBill() {
        const total = openBills[tableInput.value];
        if (!editing && total !== undefined) {
            warning.textContent = 'За столиком ' + tableInput.value + ' є відкритий рахунок на ' +
                total.toFixed(2).replace('.', ',') + ' грн. Нове замовлення додасться до нього.';
            warning.style.display = 'block';
        } else {
            warning.style.display = 'none';
        }
    }
    tableInput.addEventListener('input', checkBill);
    checkBill();
</script>
</body>
</html>