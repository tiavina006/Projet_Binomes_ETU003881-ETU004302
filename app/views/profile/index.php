<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$user = (isset($user) && is_array($user)) ? $user : [];
$values = (isset($values) && is_array($values)) ? $values : [];
$infoErrors = (isset($infoErrors) && is_array($infoErrors)) ? $infoErrors : [];
$emailErrors = (isset($emailErrors) && is_array($emailErrors)) ? $emailErrors : [];
$passwordErrors = (isset($passwordErrors) && is_array($passwordErrors)) ? $passwordErrors : [];
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$infoToken = isset($infoFormToken) ? (string) $infoFormToken : '';
$emailToken = isset($emailFormToken) ? (string) $emailFormToken : '';
$passwordToken = isset($passwordFormToken) ? (string) $passwordFormToken : '';

$nom = isset($values['nom']) ? (string) $values['nom'] : (string) ($user['nom'] ?? '');
$email = isset($values['email']) ? (string) $values['email'] : (string) ($user['email'] ?? '');
$roleLabels = [
    'guichetier' => 'Guichetier',
    'gestionnaire' => 'Gestionnaire',
    'administrateur' => 'Administrateur',
];
$role = (string) ($user['role'] ?? '');
$roleLabel = $roleLabels[$role] ?? $role;
$isActive = (int) ($user['actif'] ?? 0) === 1;
$emailVerified = (int) ($user['email_verifie'] ?? 1) === 1;
$title = "Mon profil — RideM'lamina";

$hasError = function (array $errors, string $name): bool {
    return !empty($errors[$name]);
};
$errorText = function (array $errors, string $name): string {
    return isset($errors[$name]) ? (string) $errors[$name] : '';
};
?>
<div class="card">
    <h1 style="margin-bottom:4px;">Mon profil</h1>
    <p class="muted">Gérez vos informations personnelles et la sécurité de votre compte.</p>

    <div class="detail-grid">
        <div>
            <div class="muted detail-label">Rôle</div>
            <div><strong><?= $e($roleLabel) ?></strong></div>
        </div>
        <div>
            <div class="muted detail-label">Statut</div>
            <div>
                <?php if ($isActive): ?>
                    <span class="badge badge-success">Compte actif</span>
                <?php else: ?>
                    <span class="badge badge-danger">Compte désactivé</span>
                <?php endif; ?>
            </div>
        </div>
        <div>
            <div class="muted detail-label">Compte créé le</div>
            <div><?= $e((string) ($user['cree_le'] ?? '—')) ?></div>
        </div>
        <div>
            <div class="muted detail-label">Adresse e-mail</div>
            <div>
                <?php if ($emailVerified): ?>
                    <span class="badge badge-success">Vérifiée</span>
                <?php else: ?>
                    <span class="badge badge-muted">Non vérifiée</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <h2>Informations personnelles</h2>
    <p class="muted">Votre rôle ne peut pas être modifié depuis cette page ; seul un administrateur peut le faire.</p>

    <?php if (count($infoErrors) > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Erreur :</span>
            <span class="flash-message">Veuillez corriger les champs indiqués ci-dessous.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($base) ?>profil" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
        <input type="hidden" name="form_token" value="<?= $e($infoToken) ?>">

        <div class="field <?= $hasError($infoErrors, 'nom') ? 'has-error' : '' ?>" style="max-width: 520px;">
            <label for="nom">Nom complet *</label>
            <input id="nom" name="nom" type="text" maxlength="100" required value="<?= $e($nom) ?>">
            <?php if ($hasError($infoErrors, 'nom')): ?><div class="field-error"><?= $e($errorText($infoErrors, 'nom')) ?></div><?php endif; ?>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>Adresse e-mail</h2>
    <p class="muted">
        Le changement d'adresse e-mail est une opération sensible : il est demandé de confirmer
        votre mot de passe actuel. La vérification par e-mail est proposée à l'inscription ;
        après un changement d'adresse, celle-ci est marquée « non vérifiée ».
    </p>

    <?php if (count($emailErrors) > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Erreur :</span>
            <span class="flash-message">Veuillez corriger les champs indiqués ci-dessous.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($base) ?>profil/email" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
        <input type="hidden" name="form_token" value="<?= $e($emailToken) ?>">

        <div class="form-grid" style="max-width: 760px;">
            <div class="field <?= $hasError($emailErrors, 'email') ? 'has-error' : '' ?>">
                <label for="email">Nouvelle adresse e-mail *</label>
                <input id="email" name="email" type="email" maxlength="150" required value="<?= $e($email) ?>">
                <?php if ($hasError($emailErrors, 'email')): ?><div class="field-error"><?= $e($errorText($emailErrors, 'email')) ?></div><?php endif; ?>
            </div>

            <div class="field <?= $hasError($emailErrors, 'current_password') ? 'has-error' : '' ?>">
                <label for="email_current_password">Mot de passe actuel *</label>
                <input id="email_current_password" name="current_password" type="password" required autocomplete="current-password">
                <?php if ($hasError($emailErrors, 'current_password')): ?><div class="field-error"><?= $e($errorText($emailErrors, 'current_password')) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Changer l'adresse e-mail</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>Mot de passe</h2>
    <p class="muted">Le nouveau mot de passe doit contenir au moins 10 caractères.</p>

    <?php if (count($passwordErrors) > 0): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Erreur :</span>
            <span class="flash-message">Veuillez corriger les champs indiqués ci-dessous.</span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $e($base) ?>profil/mot-de-passe" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
        <input type="hidden" name="form_token" value="<?= $e($passwordToken) ?>">

        <div class="form-grid" style="max-width: 760px;">
            <div class="field <?= $hasError($passwordErrors, 'current_password') ? 'has-error' : '' ?>" style="grid-column: 1 / -1;">
                <label for="password_current">Mot de passe actuel *</label>
                <input id="password_current" name="current_password" type="password" required autocomplete="current-password">
                <?php if ($hasError($passwordErrors, 'current_password')): ?><div class="field-error"><?= $e($errorText($passwordErrors, 'current_password')) ?></div><?php endif; ?>
            </div>

            <div class="field <?= $hasError($passwordErrors, 'new_password') ? 'has-error' : '' ?>">
                <label for="new_password">Nouveau mot de passe *</label>
                <input id="new_password" name="new_password" type="password" minlength="10" required autocomplete="new-password">
                <?php if ($hasError($passwordErrors, 'new_password')): ?><div class="field-error"><?= $e($errorText($passwordErrors, 'new_password')) ?></div><?php endif; ?>
            </div>

            <div class="field <?= $hasError($passwordErrors, 'new_password_confirmation') ? 'has-error' : '' ?>">
                <label for="new_password_confirmation">Confirmation *</label>
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" minlength="10" required autocomplete="new-password">
                <?php if ($hasError($passwordErrors, 'new_password_confirmation')): ?><div class="field-error"><?= $e($errorText($passwordErrors, 'new_password_confirmation')) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Changer le mot de passe</button>
        </div>
    </form>
</div>
