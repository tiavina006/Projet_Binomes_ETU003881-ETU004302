<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Nouveau mot de passe — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$errorText = isset($error) ? (string) $error : '';
$noticeText = isset($notice) ? (string) $notice : '';
$valuesData = (isset($values) && is_array($values)) ? $values : [];
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$token = isset($valuesData['token']) ? (string) $valuesData['token'] : '';
$tokenValid = (bool) ($valuesData['tokenValid'] ?? false);
?>
<div class="card" style="max-width: 560px; margin-inline: auto;">
  <h1>Nouveau mot de passe</h1>

  <?php if ($errorText !== ''): ?>
    <div class="flash flash-error" role="alert"><?= $e($errorText) ?></div>
  <?php endif; ?>

  <?php if ($noticeText !== ''): ?>
    <div class="flash flash-success" role="status"><?= $e($noticeText) ?></div>
  <?php endif; ?>

  <?php if ($tokenValid): ?>
    <p class="muted">Choisissez un nouveau mot de passe de 10 caractères minimum.</p>
    <form method="post" action="<?= $e($base) ?>reinitialiser-mot-de-passe" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
      <input type="hidden" name="token" value="<?= $e($token) ?>">
      <div class="field">
        <label for="password">Nouveau mot de passe *</label>
        <input id="password" name="password" type="password" minlength="10" maxlength="200" autocomplete="new-password" required>
      </div>
      <div class="field">
        <label for="password_confirmation">Confirmation *</label>
        <input id="password_confirmation" name="password_confirmation" type="password" minlength="10" maxlength="200" autocomplete="new-password" required>
      </div>
      <div class="actions">
        <button class="btn btn-primary" type="submit">Réinitialiser le mot de passe</button>
      </div>
    </form>
  <?php else: ?>
    <p>Ce lien de réinitialisation n'est plus utilisable.</p>
    <div class="actions">
      <a class="btn btn-primary" href="<?= $e($base) ?>mot-de-passe-oublie">Demander un nouveau lien</a>
      <a class="btn btn-secondary" href="<?= $e($base) ?>login">Retour à la connexion</a>
    </div>
  <?php endif; ?>
</div>
