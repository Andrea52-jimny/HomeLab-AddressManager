<?php
/** @var string $mode @var string $title @var ?string $error */
require_once __DIR__ . '/layout.php';
$setup = $mode === 'setup';
page_head($title);
?>
<main class="login">
  <form class="panel" method="post">
    <img class="login-logo" src="assets/img/logo.png?v=<?= ASSET_VER ?>" alt="" width="72" height="72">
    <h1>Indirizzi</h1>
    <p class="muted"><?= $setup
        ? 'Primo avvio: scegli la password con cui gestirai i servizi.'
        : 'Accedi per gestire i servizi.' ?></p>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label class="field"><span>Password</span>
      <input type="password" name="password" required autofocus minlength="<?= $setup ? 8 : 1 ?>"
             autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>">
      <?php if ($setup): ?><small>Almeno 8 caratteri.</small><?php endif; ?></label>
    <?php if ($setup): ?>
    <label class="field"><span>Ripeti la password</span>
      <input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
    <?php endif; ?>
    <?php if ($error): ?><p class="form-error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <button type="submit" class="btn btn-primary"><?= $setup ? 'Crea password' : 'Accedi' ?></button>
    <?php if (!$setup && !view_is_private()): ?>
    <a class="login-back" href="index.php">Torna ai servizi</a>
    <?php endif; ?>
  </form>
</main>
</body>
</html>
