<?php /** @var string $mode @var string $title @var ?string $error */ ?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · HomeLab</title>
<link rel="icon" href="assets/img/favicon.ico?v=<?= ASSET_VER ?>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon-32.png?v=<?= ASSET_VER ?>">
<link rel="icon" type="image/png" sizes="16x16" href="assets/img/favicon-16.png?v=<?= ASSET_VER ?>">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png?v=<?= ASSET_VER ?>">
<link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VER ?>">
</head>
<body class="auth-body">
<main class="auth-card">
    <img class="auth-logo" src="assets/img/logo.png?v=<?= ASSET_VER ?>" alt="Address Manager">
    <h1><?= $mode === 'setup' ? 'Benvenuto' : 'Bentornato' ?></h1>
    <p class="auth-sub">
        <?= $mode === 'setup'
            ? 'Imposta la password amministratore per proteggere il pannello.'
            : 'Inserisci la password per gestire i servizi.' ?>
    </p>

    <?php if ($error): ?>
        <div class="auth-error"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

        <label>Password
            <input type="password" name="password" required autofocus
                   minlength="<?= $mode === 'setup' ? 8 : 1 ?>"
                   placeholder="••••••••">
        </label>

        <?php if ($mode === 'setup'): ?>
            <label>Conferma password
                <input type="password" name="password2" required minlength="8"
                       placeholder="••••••••">
            </label>
            <p class="auth-hint">Minimo 8 caratteri. Verrà salvata come hash bcrypt.</p>
        <?php endif; ?>

        <button type="submit" class="btn-primary">
            <?= $mode === 'setup' ? 'Crea password' : 'Accedi' ?>
        </button>
    </form>

    <a class="auth-back" href="index.php">← Torna alla vista servizi</a>
</main>
</body>
</html>
