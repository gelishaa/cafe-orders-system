<?php $pageTitle = 'Замовлення'; require __DIR__ . '/partials/head.php'; ?>
    <h1>Замовлення</h1>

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
            <input type="number" name="table_number" min="1" max="<?= $maxTable ?>" value="<?= e($table) ?>" required>
        </label>
        <div id="bill-warning" class="alert alert--warn" style="display:none"></div>
        <?php foreach ($menu as $item): ?>
            <label class="row">
                <span><?= e($item['name']) ?></span>
                <span class="muted"><?= e(number_format((float) $item['price'], 2, ',', ' ')) ?> грн</span>
                <input type="number" name="items[<?= e($item['id']) ?>]" min="0" max="<?= $maxQty ?>"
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
                <?php foreach ($statusLabels as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $fStatus === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">
            <span>Столик</span>
            <input type="number" name="f_table" min="1" max="<?= $maxTable ?>" value="<?= $fTable ?: '' ?>">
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
                        <td><span class="badge badge--<?= e($o['status']) ?>"><?= e($statusLabels[$o['status']] ?? $o['status']) ?></span></td>
                        <td><?= e(number_format((float) $o['total'], 2, ',', ' ')) ?> грн</td>
                        <td class="muted"><?= e($o['created_at']) ?></td>
                        <td class="actions">
                            <?php if ($o['status'] !== 'paid'): ?>
                                <?php if (isset($statusFlow[$o['status']])): ?>
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="action" value="advance">
                                        <input type="hidden" name="order_id" value="<?= e($o['id']) ?>">
                                        <button type="submit" class="btn-small">→ <?= e($statusLabels[$statusFlow[$o['status']]]) ?></button>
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
<?php require __DIR__ . '/partials/foot.php'; ?>