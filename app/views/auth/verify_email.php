<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Vérification de l'adresse e-mail — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$errorText = isset($error) ? (string) $error : '';
$noticeText = isset($notice) ? (string) $notice : '';
?>
<div class="card" style="max-width: 560px; margin-inline: auto; text-align: center;">
  <h1>Vérification de l'adresse e-mail</h1>

  <?php if ($errorText !== ''): ?>
    <div class="flash flash-error" role="alert"><?= $e($errorText) ?></div>
  <?php endif; ?>

  <?php if ($noticeText !== ''): ?>
    <div class="flash flash-success" role="status"><?= $e($noticeText) ?></div>
  <?php endif; ?>

  <div class="actions" style="justify-content: center;">
    <a class="btn btn-primary" href="<?= $e($base) ?>login">Se connecter</a>
    <a class="btn btn-secondary" href="<?= $e($base) ?>">Retour à l'accueil</a>
  </div>
</div>
