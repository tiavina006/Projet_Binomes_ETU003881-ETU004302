<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = isset($title) ? (string) $title : "Page introuvable — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$messageText = isset($message) ? (string) $message : "La page demandée n'existe pas ou a été déplacée.";
?>
<div class="card" style="max-width: 620px; margin-inline: auto; text-align: center;">
  <h1>Page introuvable</h1>
  <p><?= $e($messageText) ?></p>
  <a class="btn btn-secondary" href="<?= $e($base) ?>">Retour à l'accueil</a>
</div>
