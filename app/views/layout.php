<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$titleText = isset($title) ? (string) $title : "RideM'lamina";
$base = isset($base_url) ? (string) $base_url : '/';
$nonce = isset($csp_nonce) ? (string) $csp_nonce : '';
$envName = isset($app_env) ? (string) $app_env : 'n/a';
$authData = (isset($auth) && is_array($auth)) ? $auth : ['authenticated' => false];
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$contentHtml = isset($content) ? (string) $content : '';
$flashData = (isset($flash) && is_array($flash)) ? $flash : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($titleText) ?></title>
    <style nonce="<?= $e($nonce) ?>">
        :root {
            --bg: #f5f7fb;
            --surface: #ffffff;
            --surface-alt: #eef3f8;
            --text: #18212b;
            --muted: #5f6f82;
            --primary: #1f6f5c;
            --primary-strong: #165243;
            --danger: #b23a48;
            --danger-bg: #fdebec;
            --success: #1f7a4d;
            --success-bg: #eaf7f0;
            --border: #d7e1ea;
            --focus: #0f5bd8;
            --radius: 10px;
            --space-1: 4px;
            --space-2: 8px;
            --space-3: 16px;
            --space-4: 24px;
            --space-5: 32px;
            --max-width: 1100px;
            --shadow: 0 2px 8px rgba(24, 33, 43, 0.06);
            font-family: "Segoe UI", "Noto Sans", Arial, sans-serif;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); line-height: 1.5; min-height: 100vh; display: flex; flex-direction: column; }
        a { color: var(--primary); text-decoration: none; }
        a:hover { text-decoration: underline; }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
            outline: 3px solid var(--focus);
            outline-offset: 2px;
        }
        .container { width: min(100% - 2rem, var(--max-width)); margin-inline: auto; }
        .site-header { background: var(--surface); border-bottom: 1px solid var(--border); }
        .site-header .container { display: flex; gap: var(--space-4); align-items: center; justify-content: space-between; padding: var(--space-3) 0; flex-wrap: wrap; }
        .brand { font-weight: 700; font-size: 1.25rem; color: var(--primary-strong); letter-spacing: 0.01em; }
        .brand small { display: block; font-size: 0.8rem; color: var(--muted); font-weight: 500; }
        .main-nav { display: flex; gap: var(--space-3); align-items: center; flex-wrap: wrap; }
        .main-nav a { color: var(--text); font-weight: 500; padding: 0.35rem 0.25rem; }
        .main-nav a:hover { color: var(--primary); text-decoration: none; }
        main { flex: 1; padding: var(--space-5) 0; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: var(--space-4); margin-bottom: var(--space-3); box-shadow: var(--shadow); }
        h1, h2, h3 { line-height: 1.2; margin-top: 0; }
        h1 { font-size: 1.8rem; margin-bottom: var(--space-3); }
        h2 { font-size: 1.3rem; margin-bottom: var(--space-2); }
        .muted { color: var(--muted); }
        .stack > * + * { margin-top: var(--space-3); }

        .flash { padding: 0.9rem 1rem; border-radius: var(--radius); border: 1px solid transparent; margin-bottom: var(--space-3); }
        .flash-success { background: var(--success-bg); border-color: #b9dfc9; color: #155b39; }
        .flash-error { background: var(--danger-bg); border-color: #efc2c7; color: #8d2431; }
        .flash-title { font-weight: 700; margin-right: 0.35rem; }

        .btn { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.65rem 1rem; border-radius: 8px; border: 1px solid transparent; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn:hover { text-decoration: none; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-strong); }
        .btn-secondary { background: var(--surface-alt); color: var(--text); border-color: var(--border); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn[disabled], .btn.is-disabled { opacity: 0.55; cursor: not-allowed; pointer-events: none; }
        .actions { display: flex; gap: var(--space-2); flex-wrap: wrap; align-items: center; }

        .field { margin-bottom: var(--space-3); }
        .field label { display: block; font-weight: 600; margin-bottom: 0.35rem; }
        .field input, .field select, .field textarea {
            width: 100%; padding: 0.7rem 0.8rem; border: 1px solid #b9c7d6; border-radius: 8px; font: inherit; color: var(--text); background: #fff;
        }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--focus); }
        .field-hint { color: var(--muted); font-size: 0.9rem; margin-top: 0.3rem; }
        .field-error { color: #8d2431; font-size: 0.9rem; margin-top: 0.3rem; }
        .field.has-error input, .field.has-error select, .field.has-error textarea { border-color: var(--danger); background: #fffafa; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: var(--surface); }
        th, td { padding: 0.75rem 0.8rem; text-align: left; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { background: var(--surface-alt); font-size: 0.9rem; color: #334455; }
        tr:hover td { background: #fafcfe; }
        .empty-state { padding: var(--space-4); text-align: center; color: var(--muted); border: 1px dashed var(--border); border-radius: var(--radius); background: #fcfdff; }

        .page-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: var(--space-3); flex-wrap: wrap; margin-bottom: var(--space-3); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: var(--space-3); }
        .filters { display: flex; gap: var(--space-3); align-items: flex-end; flex-wrap: wrap; margin-bottom: var(--space-3); padding: var(--space-3); background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); }
        .filters .field { flex: 1 1 180px; margin-bottom: 0; }
        .filters-grid { flex-wrap: wrap; }
        .filters-actions { flex: 0 0 auto; }
        .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: var(--space-3); }
        .detail-label { font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.04em; }
        .detail-hint { font-size: 0.9rem; margin-top: 2px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: var(--space-3); margin-bottom: var(--space-3); }
        .stat { padding: var(--space-3); background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); }
        .stat-value { font-size: 1.35rem; font-weight: 700; color: var(--primary-strong); }
        .stat-label { color: var(--muted); font-size: 0.9rem; }

        .badge { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.82rem; font-weight: 600; }
        .badge-success { background: var(--success-bg); color: #155b39; }
        .badge-danger { background: var(--danger-bg); color: #8d2431; }
        .badge-muted { background: var(--surface-alt); color: var(--muted); }

        .pagination-bar { display: flex; justify-content: space-between; align-items: center; gap: var(--space-2); flex-wrap: wrap; margin-top: var(--space-3); }
        .pagination-summary { margin: 0; }
        .pagination { display: flex; gap: var(--space-1); flex-wrap: wrap; align-items: center; }
        .pagination-gap { padding: 0 var(--space-1); }
        .btn-small { padding: 0.35rem 0.7rem; font-size: 0.9rem; }

        .site-footer { border-top: 1px solid var(--border); background: var(--surface); color: var(--muted); padding: var(--space-3) 0; font-size: 0.9rem; }
        .site-footer .container { display: flex; justify-content: space-between; gap: var(--space-2); flex-wrap: wrap; }
        code { background: #f0f4f8; padding: 0.1rem 0.35rem; border-radius: 4px; font-size: 0.92em; }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="brand">
                <a href="<?= $e($base) ?>">RideM'lamina</a>
                <small>Reservation de taxi-brousse</small>
            </div>
            <nav class="main-nav" aria-label="Navigation principale">
                <a href="<?= $e($base) ?>">Accueil</a>
                <a href="<?= $e($base) ?>voyageurs">Voyageurs</a>
                <a href="<?= $e($base) ?>reservations">Réservations</a>
                <a href="<?= $e($base) ?>trajets">Trajets</a>
                <?php if (!empty($authData['authenticated'])): ?>
                    <?php if (in_array(($authData['role'] ?? ''), ['gestionnaire', 'administrateur'], true)): ?>
                        <a href="<?= $e($base) ?>tableau-de-bord">Tableau de bord</a>
                        <a href="<?= $e($base) ?>categories">Catégories</a>
                    <?php endif; ?>
                    <?php if (($authData['role'] ?? '') === 'administrateur'): ?>
                        <a href="<?= $e($base) ?>comptes">Comptes</a>
                        <a href="<?= $e($base) ?>journal">Journal</a>
                        <a href="<?= $e($base) ?>api/posts">API</a>
                    <?php endif; ?>
                    <a href="<?= $e($base) ?>profil">Mon profil</a>
                    <span class="muted"><?= $e($authData['name'] ?? '') ?> (<?= $e($authData['role'] ?? '') ?>)</span>
                    <form method="post" action="<?= $e($base) ?>logout" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                        <button class="btn btn-secondary" type="submit">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="<?= $e($base) ?>login">Connexion</a>
                    <a href="<?= $e($base) ?>register">Inscription</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <?php if ($flashData !== null): ?>
                <?php
                    $flashType = isset($flashData['type']) ? (string) $flashData['type'] : 'error';
                    $flashMessage = isset($flashData['message']) ? (string) $flashData['message'] : '';
                    $isSuccess = $flashType === 'success';
                ?>
                <?php if ($flashMessage !== ''): ?>
                    <div class="flash <?= $isSuccess ? 'flash-success' : 'flash-error' ?>" role="<?= $isSuccess ? 'status' : 'alert' ?>" aria-live="polite">
                        <span class="flash-title"><?= $isSuccess ? 'Succès :' : 'Erreur :' ?></span>
                        <span class="flash-message"><?= $e($flashMessage) ?></span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <?= $contentHtml ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <span>RideM'lamina &middot; Projet binome ETU003881-ETU004302</span>
            <span class="muted">Environnement : <?= $e($envName) ?></span>
        </div>
    </footer>
</body>
</html>
