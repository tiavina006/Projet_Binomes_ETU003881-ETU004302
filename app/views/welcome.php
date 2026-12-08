<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$title = "Accueil — RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$messageText = isset($message) ? (string) $message : '';
$envName = isset($env) ? (string) $env : 'n/a';
$isDebug = !empty($debug);
?>
<div class="card">
    <h1>Bienvenue sur RideM'lamina</h1>
    <?php if ($messageText !== ''): ?>
        <p><?= $e($messageText) ?></p>
    <?php endif; ?>
    <p class="muted">
        Environnement : <code><?= $e($envName) ?></code>
        · Débogage : <code><?= $isDebug ? 'actif' : 'inactif' ?></code>
    </p>
</div>
<div class="card">
    <h2>Prochaines étapes</h2>
    <ol>
        <li>Lire <code>AGENTS.md</code> pour les conventions du projet.</li>
        <li>Exécuter <code>php runway migrate</code> pour appliquer les migrations.</li>
        <li>Exécuter <code>php scripts/init_db.php</code> pour initialiser le schéma et les données de test.</li>
        <li>Ouvrir <a href="<?= $e($base) ?>posts">/posts</a> pour l'exemple de démonstration.</li>
    </ol>
</div>
