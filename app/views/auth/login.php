<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Connexion — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$errorText = isset($error) ? (string) $error : '';
$valuesData = (isset($values) && is_array($values)) ? $values : [];
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$email = isset($valuesData['email']) ? (string) $valuesData['email'] : '';
?>
<div class="card" style="max-width: 520px; margin-inline: auto;">
  <h1>Connexion</h1>
  <?php if ($errorText !== ''): ?><div class="flash flash-error" role="alert"><?= $e($errorText) ?></div><?php endif; ?>
  <form method="post" action="<?= $e($base) ?>login">
    <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
    <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" autocomplete="username" required value="<?= $e($email) ?>"></div>
    <div class="field"><label for="password">Mot de passe</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-primary" type="submit">Se connecter</button>
  </form>
  <p class="muted"><a href="<?= $e($base) ?>mot-de-passe-oublie">Mot de passe oublié ?</a></p>
  <p class="muted">Pas encore de compte ? <a href="<?= $e($base) ?>register">Créer un compte</a></p>
</div>
