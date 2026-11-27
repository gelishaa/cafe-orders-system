<?php $pageTitle = 'Керування меню'; require __DIR__ . '/partials/head.php'; ?>
    <h1>Керування меню</h1>

    <?php if ($added): ?>
        <div class="alert alert--ok">Страву додано.</div>
    <?php endif; ?>
    <?php if ($updated): ?>
        <div class="alert alert--ok">Зміни збережено.</div>
    <?php endif; ?>
    <?php if ($deleted): ?>
        <div class="alert alert--ok">Страву видалено.</div>
    <?php endif; ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert--err"><?= e($error) ?></div>
    <?php endforeach; ?>

    <h2><?= $editId ? 'Редагування страви' : 'Нова страва' ?></h2>
    <form method="post" action="menu.php<?= $editId ? '?edit=' . e($editId) : '' ?>" class="card">
        <?php if ($editId): ?>
            <input type="hidden" name="item_id" value="<?= e($editId) ?>">
        <?php endif; ?>
        <label class="field" style="max-width: 420px">
            <span>Назва</span>
            <input type="text" name="name" value="<?= e($form['name']) ?>" maxlength="100" required>
        </label>
        <label class="field">
            <span>Ціна, грн</span>
            <input type="text" name="price" inputmode="decimal" value="<?= e($form['price']) ?>" required>
        </label>
        <button type="submit"><?= $editId ? 'Зберегти зміни' : 'Додати страву' ?></button>
        <?php if ($editId): ?>
            <a class="link" href="menu.php">Відмінити</a>
        <?php endif; ?>
    </form>

    <h2>Меню</h2>
    <?php if (!$items): ?>
        <div class="card muted">Меню порожнє.</div>
    <?php else: ?>
        <div class="card table-wrap">
            <table>
                <thead>
                    <tr><th>Назва</th><th>Ціна</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= e(number_format($item['price'], 2, ',', ' ')) ?> грн</td>
                        <td class="actions">
                            <a class="link" href="menu.php?edit=<?= e($item['id']) ?>">Редагувати</a>
                            <form method="post" action="menu.php" style="display:inline" onsubmit="return confirm('Видалити цю страву?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="item_id" value="<?= e($item['id']) ?>">
                                <button type="submit" class="btn-small btn-danger">Видалити</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php require __DIR__ . '/partials/foot.php'; ?>