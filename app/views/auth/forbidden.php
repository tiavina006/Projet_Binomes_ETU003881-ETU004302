<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Accès refusé — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
?>
<div class="card" style="max-width: 620px; margin-inline: auto; text-align: center;">
  <h1>Accès refusé</h1>
  <p>Votre compte n'a pas les permissions nécessaires pour cette page.</p>
  <a class="btn btn-secondary" href="<?= $e($base) ?>">Retour à l'accueil</a>
</div>
