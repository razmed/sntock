<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/assets_inline.php';
require_once __DIR__ . '/auth.php';
require_login();

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'cancel_decharge') {
        $id = (int) ($_POST['decharge_id'] ?? 0);
        [$ok, $msg] = cancel_decharge($id);
        $_SESSION['flash'] = ['ok' => $ok, 'msg' => $msg];
        header('Location: decharges.php');
        exit;
    }

    if ($action === 'restore_mouvement') {
        $id = (int) ($_POST['mouvement_id'] ?? 0);
        $dechargeId = (int) ($_POST['decharge_id'] ?? 0);
        [$ok, $msg] = restore_single_mouvement($id);
        $_SESSION['flash'] = ['ok' => $ok, 'msg' => $msg];
        header('Location: decharges.php?voir=' . $dechargeId);
        exit;
    }
}

if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$voirId = isset($_GET['voir']) ? (int) $_GET['voir'] : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Historique des Decharges - SNTP</title>
<style><?php echo app_css(); ?></style>
</head>
<body>
<div class="dash">
    <?= render_sidebar('decharges') ?>

    <div class="dash-main">
        <?= render_dashboard_header('Historique des Decharges', 'Decharges / Liste') ?>

        <div class="dash-body">
            <?php if ($flash): ?>
                <div class="alert <?= $flash['ok'] ? 'success' : '' ?>"><?= htmlspecialchars($flash['msg']) ?></div>
            <?php endif; ?>

            <?= render_stat_cards() ?>

            <div class="card">
                <div class="card-header">Toutes les decharges</div>
                <div class="card-body">
                    <div class="table-toolbar">
                        <div class="table-search">
                            <input type="text" placeholder="Rechercher lieu, entite, N..." data-table-search data-target="#table-decharges">
                        </div>
                        <div class="table-filters" data-filter-group data-target="#table-decharges">
                            <span class="filter-chip active" data-filter-value="">Toutes</span>
                            <span class="filter-chip" data-filter-value="active">Actives</span>
                            <span class="filter-chip" data-filter-value="annulee">Annulees</span>
                        </div>
                        <span class="table-count"><span data-table-count><?= count(get_decharges_list()) ?></span> decharge(s)</span>
                    </div>

                    <table class="data-table" id="table-decharges">
                        <thead>
                            <tr>
                                <th>N</th><th>Date</th><th>Lieu</th><th>Entite</th><th>Fichier PDF</th><th>Statut</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $decharges = get_decharges_list(); foreach ($decharges as $d): ?>
                            <tr data-row data-status="<?= htmlspecialchars($d['statut']) ?>" data-search="<?= htmlspecialchars($d['lieu'] . ' ' . $d['entity_type'] . ' ' . $d['entity_name'] . ' #' . $d['id']) ?>">
                                <td>#<?= (int) $d['id'] ?></td>
                                <td><?= htmlspecialchars($d['date_creation']) ?></td>
                                <td><?= htmlspecialchars($d['lieu']) ?></td>
                                <td><?= htmlspecialchars($d['entity_type'] . ' : ' . $d['entity_name']) ?></td>
                                <td>
                                    <?php
                                    $pdfPath = PDF_OUTPUT_DIR . '/' . $d['fichier'];
                                    if ($d['fichier'] && file_exists($pdfPath)):
                                    ?>
                                        <a href="download_decharge.php?id=<?= (int) $d['id'] ?>" class="btn btn-gray btn-sm">Telecharger</a>
                                    <?php else: ?>
                                        <span class="muted small">Fichier indisponible</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($d['statut'] === 'active'): ?>
                                        <span class="badge badge-green">active</span>
                                    <?php else: ?>
                                        <span class="badge badge-red">annulee</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a class="btn btn-blue btn-sm" href="decharges.php?voir=<?= (int) $d['id'] ?>">Voir le detail</a>
                                    <?php if ($d['statut'] === 'active'): ?>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Annuler entierement cette decharge ? Tous les articles issus du stock redeviendront disponibles.');">
                                            <input type="hidden" name="action" value="cancel_decharge">
                                            <input type="hidden" name="decharge_id" value="<?= (int) $d['id'] ?>">
                                            <button type="submit" class="btn btn-red btn-sm">Annuler la decharge</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($decharges)): ?>
                            <tr><td colspan="7" class="table-empty-row">Aucune decharge generee pour le moment.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($voirId): ?>
                <?php
                $decharge = get_decharge($voirId);
                $mouvements = $decharge ? get_mouvements_by_decharge($voirId) : [];
                ?>
                <div class="card">
                    <div class="card-header">
                        Detail de la decharge #<?= (int) $voirId ?>
                        <a href="decharges.php" class="btn btn-gray btn-sm">&larr; Retour a la liste</a>
                    </div>
                    <div class="card-body">
                        <?php if (!$decharge): ?>
                            <p class="warning">Decharge introuvable.</p>
                        <?php else: ?>
                            <div class="recap-block" style="margin-bottom:20px;">
                                <div class="recap-block-head">Informations</div>
                                <div class="recap-row"><span class="recap-row-label">Lieu</span><span class="recap-row-value"><?= htmlspecialchars($decharge['lieu']) ?></span></div>
                                <div class="recap-row"><span class="recap-row-label">Date</span><span class="recap-row-value"><?= htmlspecialchars($decharge['date_creation']) ?></span></div>
                                <div class="recap-row"><span class="recap-row-label">Entite</span><span class="recap-row-value"><?= htmlspecialchars($decharge['entity_type'] . ' : ' . $decharge['entity_name']) ?></span></div>
                                <div class="recap-row"><span class="recap-row-label">Statut</span><span class="recap-row-value">
                                    <?php if ($decharge['statut'] === 'active'): ?>
                                        <span class="badge badge-green">active</span>
                                    <?php else: ?>
                                        <span class="badge badge-red">annulee</span>
                                    <?php endif; ?>
                                </span></div>
                            </div>

                            <table class="data-table">
                                <thead>
                                    <tr><th>Designation</th><th>N serie</th><th>Source</th><th>Date sortie</th><th>Statut</th><th>Actions</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($mouvements as $m): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($m['designation']) ?></td>
                                        <td><?= htmlspecialchars($m['numero_serie']) ?></td>
                                        <td><?= $m['source'] === 'stock' ? 'Stock' : 'Manuel' ?></td>
                                        <td><?= htmlspecialchars($m['date_sortie']) ?></td>
                                        <td>
                                            <?php if ($m['statut'] === 'active'): ?>
                                                <span class="badge badge-orange">sorti</span>
                                            <?php else: ?>
                                                <span class="badge badge-gray">restaure</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($m['statut'] === 'active'): ?>
                                                <form method="post" style="display:inline;" onsubmit="return confirm('Restaurer cet article dans le stock disponible ?');">
                                                    <input type="hidden" name="action" value="restore_mouvement">
                                                    <input type="hidden" name="mouvement_id" value="<?= (int) $m['id'] ?>">
                                                    <input type="hidden" name="decharge_id" value="<?= (int) $voirId ?>">
                                                    <button type="submit" class="btn btn-blue btn-sm">Restaurer cet article</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="muted small">Deja restaure</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($mouvements)): ?>
                                    <tr><td colspan="6" class="table-empty-row">Aucun mouvement associe.</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script><?php echo app_shell_js(); ?></script>
</body>
</html>
