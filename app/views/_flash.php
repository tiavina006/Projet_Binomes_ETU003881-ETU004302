<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$flashData = (isset($flash) && is_array($flash)) ? $flash : null;
if ($flashData === null) {
    return;
}
$flashType = isset($flashData['type']) ? (string) $flashData['type'] : 'error';
$flashMessage = isset($flashData['message']) ? (string) $flashData['message'] : '';
if ($flashMessage === '') {
    return;
}
$isSuccess = $flashType === 'success';
?>
<div class="flash <?= $isSuccess ? 'flash-success' : 'flash-error' ?>" role="<?= $isSuccess ? 'status' : 'alert' ?>" aria-live="polite">
    <span class="flash-title"><?= $isSuccess ? 'Succès :' : 'Erreur :' ?></span>
    <span class="flash-message"><?= $e($flashMessage) ?></span>
</div>
