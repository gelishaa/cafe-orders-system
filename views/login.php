<?php $pageTitle = 'Вхід'; require __DIR__ . '/partials/head.php'; ?>
    <h1>Вхід для адміністратора</h1>

    <?php if ($error): ?>
        <div class="alert alert--err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="card login">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label class="field">
            <span>Логін</span>
            <input type="text" name="username" value="<?= e($username) ?>" required autofocus>
        </label>
        <label class="field">
            <span>Пароль</span>
            <input type="password" name="password" required>
        </label>
        <button type="submit">Увійти</button>
    </form>
<?php require __DIR__ . '/partials/foot.php'; ?>