<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/assets_inline.php';
$today = today_str();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Generateur de Decharge SNTP</title>
<style><?php echo app_css(); ?></style>
</head>
<body>
<div class="dash">
    <?= render_sidebar('form') ?>

    <div class="dash-main">
        <?= render_dashboard_header('Generateur de Decharge', 'Decharge / Nouvelle') ?>

        <div class="dash-body">
    <header class="page-header" style="border:none;">
        <h1>Generateur de Decharge SNTP</h1>
        <p>Creez facilement vos decharges de materiel informatique, etape par etape</p>
    </header>

    <div id="alert-box" class="alert" style="display:none;"></div>

    <nav class="stepper-nav" id="stepper-nav">
        <div class="stepper-item current" data-step-nav="1">
            <div class="stepper-num">01</div>
            <div class="stepper-label">
                <div class="stepper-title">Informations</div>
                <div class="stepper-sub">Lieu, date, entite</div>
            </div>
        </div>
        <div class="stepper-item" data-step-nav="2">
            <div class="stepper-num">02</div>
            <div class="stepper-label">
                <div class="stepper-title">Designations</div>
                <div class="stepper-sub">Materiel et numeros de serie</div>
            </div>
        </div>
        <div class="stepper-item" data-step-nav="3">
            <div class="stepper-num">03</div>
            <div class="stepper-label">
                <div class="stepper-title">Recapitulatif</div>
                <div class="stepper-sub">Verification et generation</div>
            </div>
        </div>
    </nav>

    <form id="decharge-form" method="post" action="generate_decharge.php" novalidate>

        <!-- ETAPE 1 : INFORMATIONS -->
        <div class="wizard-step active" data-step="1">
            <div class="grid">
                <div class="col">
                    <div class="card">
                        <div class="card-header">Informations de base</div>
                        <div class="card-body">
                            <div class="field">
                                <label>Lieu *</label>
                                <input type="text" name="lieu" id="f-lieu" value="EL HAMIZ">
                            </div>
                            <div class="field">
                                <label>Date *</label>
                                <input type="text" name="date" id="f-date" value="<?= htmlspecialchars($today) ?>" placeholder="jj/mm/aaaa">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card">
                        <div class="card-header">Type d'entite</div>
                        <div class="card-body">
                            <label class="radio-inline"><input type="radio" name="entity_type" value="Direction" id="f-entity-direction"> Direction</label>
                            <label class="radio-inline"><input type="radio" name="entity_type" value="Projet"> Projet</label>
                            <div class="field" style="margin-top:15px;">
                                <label>Nom de l'entite *</label>
                                <input type="text" name="entity_name" id="f-entity-name">
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header">Option Chauffeur</div>
                        <div class="card-body">
                            <p class="muted">Ajoutez une section dediee au chauffeur dans le document PDF.</p>
                            <label class="switch-label">
                                <input type="checkbox" name="include_driver" value="1" id="f-driver"> Inclure section chauffeur
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="wizard-actions">
                <span class="muted small">Etape 1 sur 3</span>
                <div class="wizard-actions-right">
                    <button type="button" class="btn btn-blue" data-step-next="2">Suivant : Designations</button>
                </div>
            </div>
        </div>

        <!-- ETAPE 2 : DESIGNATIONS -->
        <div class="wizard-step" data-step="2">
            <div class="section-title-row">
                <h2>Designations</h2>
                <span id="count-label" class="muted">Total : 0 designation</span>
            </div>
            <div id="designations-container"></div>
            <button type="button" id="btn-add-designation" class="btn btn-green">+ Ajouter une designation</button>

            <div class="wizard-actions">
                <button type="button" class="btn btn-gray" data-step-prev="1">Retour</button>
                <span class="muted small">Etape 2 sur 3</span>
                <div class="wizard-actions-right">
                    <button type="button" class="btn btn-blue" data-step-next="3">Suivant : Recapitulatif</button>
                </div>
            </div>
        </div>

        <!-- ETAPE 3 : RECAPITULATIF -->
        <div class="wizard-step" data-step="3">
            <div id="recap-container"></div>

            <div class="actions">
                <button type="submit" class="btn btn-blue">Generer le PDF</button>
                <button type="reset" class="btn btn-gray" id="btn-reset">Reinitialiser</button>
            </div>
            <div class="wizard-actions" style="justify-content:flex-start;">
                <button type="button" class="btn btn-gray" data-step-prev="2">Retour aux designations</button>
            </div>
        </div>
    </form>
        </div>
    </div>
</div>

<template id="designation-template">
    <div class="card designation-card">
        <div class="card-header">
            <span class="designation-title">Designation N __NUM__</span>
            <button type="button" class="btn btn-red btn-remove">Supprimer</button>
        </div>
        <div class="card-body">
            <label class="radio-inline"><input type="radio" name="designations[__IDX__][source]" value="manuel" checked class="source-radio"> Manuel</label>
            <label class="radio-inline"><input type="radio" name="designations[__IDX__][source]" value="stock" class="source-radio"> Depuis le stock</label>

            <div class="manual-block">
                <div class="field">
                    <label>Designation *</label>
                    <input type="text" name="designations[__IDX__][manual_designation]" class="manual-designation">
                </div>
                <div class="field">
                    <label>Quantite *</label>
                    <input type="number" min="1" value="1" name="designations[__IDX__][manual_quantite]" class="manual-quantite">
                </div>
                <label class="switch-label">
                    <input type="checkbox" name="designations[__IDX__][manual_include_series]" value="1" checked class="manual-include-series"> Inclure numeros de serie
                </label>
                <div class="series-fields"></div>
            </div>

            <div class="stock-block" style="display:none;">
                <div class="field">
                    <label>Designation (stock)</label>
                    <select name="designations[__IDX__][stock_designation]" class="stock-designation">
                        <option value="">-- Choisir --</option>
                    </select>
                </div>
                <p class="dispo-label muted">Disponible : -</p>
                <div class="field">
                    <label>Quantite a choisir *</label>
                    <input type="number" min="1" value="1" name="designations[__IDX__][stock_quantite]" class="stock-quantite">
                </div>
                <p class="muted">Numeros de serie disponibles a inclure :</p>
                <div class="stock-serials"></div>
            </div>
        </div>
    </div>
</template>

<script><?php echo app_js(); ?></script>
<script>
(function () {
    // --- Navigation entre etapes -------------------------------------------------
    const steps = Array.from(document.querySelectorAll('.wizard-step'));
    const navItems = Array.from(document.querySelectorAll('[data-step-nav]'));
    const alertBox = document.getElementById('alert-box');

    function showStep(n) {
        steps.forEach(s => s.classList.toggle('active', s.dataset.step === String(n)));
        navItems.forEach(item => {
            const step = parseInt(item.dataset.stepNav, 10);
            item.classList.remove('current', 'done');
            if (step === n) item.classList.add('current');
            else if (step < n) item.classList.add('done');
        });
        if (n === 3) buildRecap();
        window.scrollTo({ top: document.getElementById('stepper-nav').offsetTop - 20, behavior: 'smooth' });
    }

    function showFieldError(message) {
        alertBox.style.display = 'block';
        alertBox.textContent = message;
    }
    function clearFieldError() {
        alertBox.style.display = 'none';
        alertBox.textContent = '';
    }

    function validateStep1() {
        const lieu = document.getElementById('f-lieu').value.trim();
        const date = document.getElementById('f-date').value.trim();
        const entityType = document.querySelector('input[name=entity_type]:checked');
        const entityName = document.getElementById('f-entity-name').value.trim();
        if (!lieu) return "Veuillez indiquer le lieu.";
        if (!date) return "Veuillez indiquer la date.";
        if (!entityType) return "Veuillez choisir le type d'entite (Direction ou Projet).";
        if (!entityName) return "Veuillez indiquer le nom de l'entite.";
        return null;
    }

    function validateStep2() {
        const container = document.getElementById('designations-container');
        const cards = container.querySelectorAll('.designation-card');
        if (cards.length === 0) return "Ajoutez au moins une designation avant de continuer.";
        for (const card of cards) {
            const isManual = card.querySelector('.source-radio[value=manuel]').checked;
            if (isManual) {
                const name = card.querySelector('.manual-designation').value.trim();
                if (!name) return "Chaque designation manuelle doit avoir un nom.";
            } else {
                const designation = card.querySelector('.stock-designation').value;
                if (!designation) return "Choisissez une designation dans le stock pour chaque ligne \"Depuis le stock\".";
            }
        }
        return null;
    }

    document.querySelectorAll('[data-step-next]').forEach(btn => {
        btn.addEventListener('click', () => {
            clearFieldError();
            const current = btn.closest('.wizard-step').dataset.step;
            let error = null;
            if (current === '1') error = validateStep1();
            if (current === '2') error = validateStep2();
            if (error) { showFieldError(error); return; }
            showStep(parseInt(btn.dataset.stepNext, 10));
        });
    });
    document.querySelectorAll('[data-step-prev]').forEach(btn => {
        btn.addEventListener('click', () => {
            clearFieldError();
            showStep(parseInt(btn.dataset.stepPrev, 10));
        });
    });
    navItems.forEach(item => {
        item.addEventListener('click', () => {
            const target = parseInt(item.dataset.stepNav, 10);
            if (target <= 1) { showStep(1); return; }
            if (target === 2) {
                const err = validateStep1();
                if (err) { showFieldError(err); return; }
            }
            if (target === 3) {
                const err1 = validateStep1();
                if (err1) { showFieldError(err1); return; }
                const err2 = validateStep2();
                if (err2) { showFieldError(err2); return; }
            }
            clearFieldError();
            showStep(target);
        });
        item.style.cursor = 'pointer';
    });

    // --- Recapitulatif (lecture seule, genere depuis les valeurs saisies) --------
    function buildRecap() {
        const wrap = document.getElementById('recap-container');
        wrap.innerHTML = '';

        const lieu = document.getElementById('f-lieu').value.trim() || '-';
        const date = document.getElementById('f-date').value.trim() || '-';
        const entityType = document.querySelector('input[name=entity_type]:checked');
        const entityName = document.getElementById('f-entity-name').value.trim() || '-';
        const driver = document.getElementById('f-driver').checked;

        const infoBlock = document.createElement('div');
        infoBlock.className = 'recap-block';
        infoBlock.innerHTML = `
            <div class="recap-block-head">Informations generales</div>
            <div class="recap-row"><span class="recap-row-label">Lieu</span><span class="recap-row-value"></span></div>
            <div class="recap-row"><span class="recap-row-label">Date</span><span class="recap-row-value"></span></div>
            <div class="recap-row"><span class="recap-row-label">Entite</span><span class="recap-row-value"></span></div>
            <div class="recap-row"><span class="recap-row-label">Section chauffeur</span><span class="recap-row-value"></span></div>
        `;
        const vals = infoBlock.querySelectorAll('.recap-row-value');
        vals[0].textContent = lieu;
        vals[1].textContent = date;
        vals[2].textContent = (entityType ? entityType.value : '-') + ' : ' + entityName;
        vals[3].textContent = driver ? 'Incluse' : 'Non incluse';
        wrap.appendChild(infoBlock);

        const cards = document.querySelectorAll('#designations-container .designation-card');
        const desigBlock = document.createElement('div');
        desigBlock.className = 'recap-block';
        let rows = '<div class="recap-block-head">Designations (' + cards.length + ')</div>';
        if (cards.length === 0) {
            rows += '<div class="recap-row"><span class="recap-row-label">Aucune designation ajoutee</span></div>';
        } else {
            cards.forEach((card, i) => {
                const isManual = card.querySelector('.source-radio[value=manuel]').checked;
                let label, qty;
                if (isManual) {
                    label = card.querySelector('.manual-designation').value.trim() || '(sans nom)';
                    qty = card.querySelector('.manual-quantite').value || '0';
                } else {
                    label = card.querySelector('.stock-designation').value || '(non choisi)';
                    qty = card.querySelector('.stock-quantite').value || '0';
                }
                rows += `<div class="recap-row"><span class="recap-row-label">${i + 1}. ${label} <span class="badge badge-gray">${isManual ? 'Manuel' : 'Stock'}</span></span><span class="recap-row-value">Qte : ${qty}</span></div>`;
            });
        }
        desigBlock.innerHTML = rows;
        wrap.appendChild(desigBlock);
    }
})();
</script>
<script><?php echo app_shell_js(); ?></script>
</body>
</html>
