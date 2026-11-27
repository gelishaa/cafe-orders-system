<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= e($pageTitle ?? 'Cafe Orders') ?> — Cafe Orders</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">
    <nav class="topnav">
        <div class="topnav__links">
            <a class="brand" href="index.php">☕ Cafe Orders</a>
            <a href="rating.php">Рейтинг страв</a>
            <?php if (!empty($isAdmin)): ?>
                <a href="menu.php">Меню</a>
            <?php endif; ?>
        </div>
        <div class="topnav__user">
            <?php if (!empty($isAdmin)): ?>
                <span class="muted">Адміністратор: <?= e($adminName) ?></span>
                <form method="post" action="logout.php" style="display:inline">
                    <button type="submit" class="btn-small">Вийти</button>
                </form>
            <?php else: ?>
                <a href="login.php">Увійти</a>
            <?php endif; ?>
        </div>
    </nav>