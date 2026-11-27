<?php $pageTitle = 'Рейтинг страв'; require __DIR__ . '/partials/head.php'; ?>
    <h1>Рейтинг страв</h1>

    <form method="get" class="card filters">
        <label class="field">
            <span>Від</span>
            <input type="date" name="from" value="<?= e($period['from']) ?>">
        </label>
        <label class="field">
            <span>До</span>
            <input type="date" name="to" value="<?= e($period['to']) ?>">
        </label>
        <button type="submit">Показати</button>
        <?php foreach ($presets as $label => [$f, $t]): ?>
            <a class="link" href="rating.php?from=<?= e($f) ?>&amp;to=<?= e($t) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <a class="link" href="rating.php">Весь час</a>
    </form>

    <p class="muted">Топ-<?= e($limit) ?> страв за кількістю порцій; за однакової кількості — за виручкою.</p>

    <?php if (!$ranking): ?>
        <div class="card muted">За цей період замовлень немає.</div>
    <?php else: ?>
        <div class="card table-wrap">
            <table>
                <thead>
                    <tr><th>Місце</th><th>Страва</th><th>Порцій</th><th>Виручка</th></tr>
                </thead>
                <tbody>
                <?php foreach ($ranking as $r): ?>
                    <tr>
                        <td class="place"><?= e($r['place']) ?></td>
                        <td><?= e($r['name']) ?></td>
                        <td><?= e($r['portions']) ?></td>
                        <td><?= e(number_format($r['revenue'], 2, ',', ' ')) ?> грн</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php require __DIR__ . '/partials/foot.php'; ?>