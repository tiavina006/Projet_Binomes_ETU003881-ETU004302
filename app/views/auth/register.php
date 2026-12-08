<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Inscription — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$errorText = isset($error) ? (string) $error : '';
$valuesData = (isset($values) && is_array($values)) ? $values : [];
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$nom = isset($valuesData['nom']) ? (string) $valuesData['nom'] : '';
$email = isset($valuesData['email']) ? (string) $valuesData['email'] : '';
?>
<div class="card" style="max-width: 520px; margin-inline: auto;">
  <h1>Créer un compte</h1>
  <?php if ($errorText !== ''): ?><div class="flash flash-error" role="alert"><?= $e($errorText) ?></div><?php endif; ?>
  <form method="post" action="<?= $e($base) ?>register">
    <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
    <div class="field"><label for="nom">Nom</label><input id="nom" name="nom" type="text" autocomplete="name" maxlength="100" required value="<?= $e($nom) ?>"></div>
    <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= $e($email) ?>"></div>
    <div class="field"><label for="password">Mot de passe</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="10" required><div class="field-hint">10 caractères minimum.</div></div>
    <button class="btn btn-primary" type="submit">S'inscrire</button>
  </form>
  <p class="muted">Déjà inscrit ? <a href="<?= $e($base) ?>login">Se connecter</a></p>
</div>
