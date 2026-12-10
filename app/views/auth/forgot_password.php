<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Mot de passe oublié — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$errorText = isset($error) ? (string) $error : '';
$noticeText = isset($notice) ? (string) $notice : '';
$valuesData = (isset($values) && is_array($values)) ? $values : [];
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$email = isset($valuesData['email']) ? (string) $valuesData['email'] : '';
?>
<div class="card" style="max-width: 560px; margin-inline: auto;">
  <h1>Mot de passe oublié</h1>
  <p class="muted">
    Indiquez l'adresse e-mail associée à votre compte. Nous vous enverrons un lien
    à durée limitée pour choisir un nouveau mot de passe.
  </p>

  <?php if ($errorText !== ''): ?>
    <div class="flash flash-error" role="alert"><?= $e($errorText) ?></div>
  <?php endif; ?>

  <?php if ($noticeText !== ''): ?>
    <div class="flash flash-success" role="status"><?= $e($noticeText) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= $e($base) ?>mot-de-passe-oublie" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
    <div class="field">
      <label for="email">E-mail</label>
      <input id="email" name="email" type="email" autocomplete="email" maxlength="150" required value="<?= $e($email) ?>">
    </div>
    <div class="actions">
      <button class="btn btn-primary" type="submit">Envoyer le lien</button>
      <a class="btn btn-secondary" href="<?= $e($base) ?>login">Retour à la connexion</a>
    </div>
  </form>
</div>
