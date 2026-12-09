<?php
$e = function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$base = isset($base_url) ? (string) $base_url : '/';
$r = (isset($reservation) && is_array($reservation)) ? $reservation : [];
$lines = (isset($lines) && is_array($lines) && $lines !== []) ? array_values($lines) : [['trajet_id' => '', 'quantite' => '']];
$clients = (isset($clients) && is_array($clients)) ? $clients : [];
$trips = (isset($trips) && is_array($trips)) ? $trips : [];
$errs = (isset($errors) && is_array($errors)) ? $errors : [];
$action = isset($formAction) ? (string) $formAction : ($base . 'reservations');
$csrf = isset($csrf_token) ? (string) $csrf_token : '';
$formToken = isset($formToken) ? (string) $formToken : '';
$returnTo = isset($returnTo) ? (string) $returnTo : '';
$nonce = isset($csp_nonce) ? (string) $csp_nonce : '';
$title = "Nouvelle réservation — RideM'lamina";

$selectedClient = (string) ($r['client_id'] ?? '');
$notes = (string) ($r['notes'] ?? '');
$err = function (string $name) use ($errs): string {
    return isset($errs[$name]) ? (string) $errs[$name] : '';
};
$hasErr = function (string $name) use ($errs): bool {
    return !empty($errs[$name]);
};
$formatMoney = function (int $cents): string {
    return number_format($cents / 100, 0, ',', ' ') . ' Ar';
};
$tripLabel = function (array $trip): string {
    $date = (string) ($trip['date_depart'] ?? '');
    $ts = strtotime(str_replace('T', ' ', $date));
    $dateLabel = $ts === false ? $date : date('d/m/Y H:i', $ts);
    $price = number_format(((int) ($trip['prix_centimes'] ?? 0)) / 100, 0, ',', ' ') . ' Ar';
    $available = (int) ($trip['places_disponibles'] ?? 0);
    $total = (int) ($trip['places_total'] ?? 0);

    return $dateLabel
        . ' — ' . (string) ($trip['origine'] ?? '') . ' → ' . (string) ($trip['destination'] ?? '')
        . ' (' . $price . ', ' . $available . '/' . $total . ' places)';
};
$listUrl = $base . 'reservations' . ($returnTo !== '' ? '?' . $returnTo : '');
?>
<div class="card" style="max-width: 980px;">
    <p class="muted"><a href="<?= $e($listUrl) ?>">← Retour à la liste des réservations</a></p>
    <h1>Nouvelle réservation</h1>

    <?php if ($errs !== []): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Formulaire incomplet :</span>
            <span class="flash-message">corrigez les champs indiqués ci-dessous.</span>
        </div>
    <?php endif; ?>

    <?php if ($clients === []): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Aucun voyageur :</span>
            <span class="flash-message">créez d'abord un voyageur avant d'enregistrer une réservation.</span>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="<?= $e($base) ?>voyageurs/nouveau">Créer un voyageur</a>
            <a class="btn btn-secondary" href="<?= $e($listUrl) ?>">Annuler</a>
        </div>
    <?php elseif ($trips === []): ?>
        <div class="flash flash-error" role="alert">
            <span class="flash-title">Aucun trajet :</span>
            <span class="flash-message">créez d'abord un trajet avant d'enregistrer une réservation.</span>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="<?= $e($base) ?>trajets/nouveau">Créer un trajet</a>
            <a class="btn btn-secondary" href="<?= $e($listUrl) ?>">Annuler</a>
        </div>
    <?php else: ?>
        <form method="post" action="<?= $e($action) ?>" id="reservation-form">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="form_token" value="<?= $e($formToken) ?>">
            <input type="hidden" name="return_to" value="<?= $e($returnTo) ?>">

            <div class="form-grid">
                <div class="field <?= $hasErr('client_id') ? 'has-error' : '' ?>">
                    <label for="client_id">Voyageur *</label>
                    <select id="client_id" name="client_id" required>
                        <option value="">— Sélectionner —</option>
                        <?php foreach ($clients as $client): ?>
                            <?php
                            $clientId = (string) ($client['id'] ?? '');
                            $clientName = trim((string) ($client['prenom'] ?? '') . ' ' . (string) ($client['nom'] ?? ''));
                            $clientPhone = (string) ($client['telephone'] ?? '');
                            ?>
                            <option value="<?= $e($clientId) ?>" <?= $selectedClient === $clientId ? 'selected' : '' ?>>
                                <?= $e($clientName . ($clientPhone !== '' ? ' — ' . $clientPhone : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($hasErr('client_id')): ?><div class="field-error"><?= $e($err('client_id')) ?></div><?php endif; ?>
                </div>

                <div class="field <?= $hasErr('notes') ? 'has-error' : '' ?>">
                    <label for="notes">Notes</label>
                    <input id="notes" name="notes" type="text" maxlength="1000" value="<?= $e($notes) ?>" placeholder="Facultatif">
                    <?php if ($hasErr('notes')): ?><div class="field-error"><?= $e($err('notes')) ?></div><?php endif; ?>
                </div>
            </div>

            <h2>Lignes de réservation</h2>
            <p class="muted" style="margin-top:0;">Ajoutez un trajet par ligne et indiquez le nombre de places souhaité.</p>
            <?php if ($hasErr('lignes')): ?>
                <div class="field-error" style="margin-bottom:8px;"><?= $e($err('lignes')) ?></div>
            <?php endif; ?>

            <div id="lignes">
                <?php foreach ($lines as $index => $line): ?>
                    <?php
                    $lineTrajet = (string) ($line['trajet_id'] ?? '');
                    $lineQty = (string) ($line['quantite'] ?? '');
                    $trajetError = $err('ligne_' . $index . '_trajet_id');
                    $qtyError = $err('ligne_' . $index . '_quantite');
                    ?>
                    <div class="ligne-row" data-ligne style="display:grid; grid-template-columns: minmax(0, 1fr) 130px auto; gap:12px; align-items:start; padding:12px 0; border-bottom:1px solid var(--border);">
                        <div class="field <?= $trajetError !== '' ? 'has-error' : '' ?>" style="margin-bottom:0;">
                            <label for="ligne-<?= $e((string) $index) ?>-trajet">Trajet *</label>
                            <select id="ligne-<?= $e((string) $index) ?>-trajet" name="lignes[<?= $e((string) $index) ?>][trajet_id]" data-trajet>
                                <option value="">— Sélectionner —</option>
                                <?php foreach ($trips as $trip): ?>
                                    <?php
                                    $tripId = (string) ($trip['id'] ?? '');
                                    $isFull = ((int) ($trip['places_disponibles'] ?? 0)) === 0;
                                    ?>
                                    <option
                                        value="<?= $e($tripId) ?>"
                                        data-prix="<?= $e((string) ((int) ($trip['prix_centimes'] ?? 0))) ?>"
                                        <?= $lineTrajet === $tripId ? 'selected' : '' ?>
                                    ><?= $e($tripLabel($trip)) ?><?= $isFull ? ' — complet' : '' ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($trajetError !== ''): ?><div class="field-error"><?= $e($trajetError) ?></div><?php endif; ?>
                        </div>

                        <div class="field <?= $qtyError !== '' ? 'has-error' : '' ?>" style="margin-bottom:0;">
                            <label for="ligne-<?= $e((string) $index) ?>-quantite">Places *</label>
                            <input id="ligne-<?= $e((string) $index) ?>-quantite" name="lignes[<?= $e((string) $index) ?>][quantite]" type="number" min="1" step="1" value="<?= $e($lineQty) ?>" data-quantite>
                            <?php if ($qtyError !== ''): ?><div class="field-error"><?= $e($qtyError) ?></div><?php endif; ?>
                        </div>

                        <div class="field" style="margin-bottom:0;">
                            <label aria-hidden="true">&nbsp;</label>
                            <button type="button" class="btn btn-secondary" data-remove-ligne>Retirer</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="actions" style="margin-top:12px;">
                <button type="button" class="btn btn-secondary" id="add-ligne">+ Ajouter une ligne</button>
                <span class="muted">Total estimé : <strong id="total-preview">—</strong></span>
            </div>

            <div class="actions" style="margin-top:24px;">
                <button class="btn btn-primary" type="submit">Créer la réservation</button>
                <a class="btn btn-secondary" href="<?= $e($listUrl) ?>">Annuler</a>
            </div>
        </form>

        <template id="ligne-template">
            <div class="ligne-row" data-ligne style="display:grid; grid-template-columns: minmax(0, 1fr) 130px auto; gap:12px; align-items:start; padding:12px 0; border-bottom:1px solid var(--border);">
                <div class="field" style="margin-bottom:0;">
                    <label for="ligne-__INDEX__-trajet">Trajet *</label>
                    <select id="ligne-__INDEX__-trajet" name="lignes[__INDEX__][trajet_id]" data-trajet>
                        <option value="">— Sélectionner —</option>
                        <?php foreach ($trips as $trip): ?>
                            <?php $isFull = ((int) ($trip['places_disponibles'] ?? 0)) === 0; ?>
                            <option value="<?= $e((string) ($trip['id'] ?? '')) ?>" data-prix="<?= $e((string) ((int) ($trip['prix_centimes'] ?? 0))) ?>"><?= $e($tripLabel($trip)) ?><?= $isFull ? ' — complet' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label for="ligne-__INDEX__-quantite">Places *</label>
                    <input id="ligne-__INDEX__-quantite" name="lignes[__INDEX__][quantite]" type="number" min="1" step="1" data-quantite>
                </div>
                <div class="field" style="margin-bottom:0;">
                    <label aria-hidden="true">&nbsp;</label>
                    <button type="button" class="btn btn-secondary" data-remove-ligne>Retirer</button>
                </div>
            </div>
        </template>

        <script nonce="<?= $e($nonce) ?>">
        (function () {
            var container = document.getElementById('lignes');
            var template = document.getElementById('ligne-template');
            var addButton = document.getElementById('add-ligne');
            var totalPreview = document.getElementById('total-preview');
            var nextIndex = <?= count($lines) ?>;

            function formatMoney(cents) {
                return (Math.round(cents / 100)).toLocaleString('fr-FR') + ' Ar';
            }

            function updateRemoveButtons() {
                var rows = container.querySelectorAll('[data-ligne]');
                rows.forEach(function (row) {
                    var button = row.querySelector('[data-remove-ligne]');
                    if (button) {
                        button.disabled = rows.length <= 1;
                    }
                });
            }

            function updateTotal() {
                var total = 0;
                container.querySelectorAll('[data-ligne]').forEach(function (row) {
                    var select = row.querySelector('[data-trajet]');
                    var qty = row.querySelector('[data-quantite]');
                    if (!select || !qty || select.value === '') {
                        return;
                    }
                    var option = select.options[select.selectedIndex];
                    var price = parseInt(option.getAttribute('data-prix') || '0', 10);
                    var quantity = parseInt(qty.value || '0', 10);
                    if (!isNaN(price) && !isNaN(quantity) && quantity > 0) {
                        total += price * quantity;
                    }
                });
                totalPreview.textContent = total > 0 ? formatMoney(total) : '—';
            }

            addButton.addEventListener('click', function () {
                var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
                nextIndex++;
                var wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();
                container.appendChild(wrapper.firstElementChild);
                updateRemoveButtons();
                updateTotal();
            });

            container.addEventListener('click', function (event) {
                var button = event.target.closest('[data-remove-ligne]');
                if (!button) {
                    return;
                }
                var rows = container.querySelectorAll('[data-ligne]');
                if (rows.length <= 1) {
                    return;
                }
                var row = button.closest('[data-ligne]');
                if (row) {
                    row.remove();
                }
                updateRemoveButtons();
                updateTotal();
            });

            container.addEventListener('change', updateTotal);
            container.addEventListener('input', updateTotal);

            updateRemoveButtons();
            updateTotal();
        })();
        </script>
    <?php endif; ?>
</div>
