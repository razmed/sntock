<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/assets_inline.php';
require_once __DIR__ . '/auth.php';
require_login();

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_articles') {
        $designation = trim($_POST['designation'] ?? '');
        $seriesInput = $_POST['series'] ?? [];
        if (is_array($seriesInput)) {
            $series = array_values(array_filter(array_map('trim', $seriesInput), fn($s) => $s !== ''));
        } else {
            $series = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', trim($seriesInput))), fn($s) => $s !== ''));
        }
        [$ok, $msg] = add_articles($designation, $series);
        $_SESSION['flash'] = ['ok' => $ok, 'msg' => $msg];
        $redirectTab = $_POST['redirect_tab'] ?? 'ajouter';
        if ($redirectTab === 'detail') {
            header('Location: stock.php?tab=detail&designation=' . urlencode($designation));
        } else {
            header('Location: stock.php?tab=ajouter');
        }
        exit;
    }

    if ($action === 'archive_designation') {
        $designation = trim($_POST['designation'] ?? '');
        [$ok, $msg, $nb] = archive_designation($designation);
        $_SESSION['flash'] = ['ok' => $ok, 'msg' => $msg];
        header('Location: stock.php?tab=resume');
        exit;
    }

    if ($action === 'rename_designation') {
        $old = trim($_POST['old_designation'] ?? '');
        $new = trim($_POST['new_designation'] ?? '');
        [$ok, $msg] = rename_designation($old, $new);
        $_SESSION['flash'] = ['ok' => $ok, 'msg' => $msg];
        header('Location: stock.php?tab=resume');
        exit;
    }

    if ($action === 'detail_bulk') {
        $designation = trim($_POST['designation'] ?? '');
        $bulkAction = $_POST['bulk_action'] ?? '';

        if ($bulkAction === 'archive_selected') {
            $ids = array_map('intval', $_POST['article_ids'] ?? []);
            $okCount = 0;
            $errors = [];
            foreach ($ids as $id) {
                [$ok, $msg] = archive_article($id);
                if ($ok) $okCount++; else $errors[] = $msg;
            }
            $msg = "$okCount article(s) archive(s).";
            if ($errors) $msg .= ' Erreurs : ' . implode(' ', array_unique($errors));
            $_SESSION['flash'] = ['ok' => empty($errors), 'msg' => $msg];
        }

        if ($bulkAction === 'save_edits') {
            $newSerials = $_POST['serials'] ?? [];
            $originalSerials = $_POST['original_serials'] ?? [];
            $updated = 0;
            $errors = [];
            foreach ($newSerials as $id => $newVal) {
                $newVal = trim($newVal);
                $orig = trim($originalSerials[$id] ?? '');
                if ($newVal === '' || $newVal === $orig) continue;
                [$ok, $msg] = update_article((int) $id, null, $newVal);
                if ($ok) $updated++; else $errors[] = $msg;
            }
            $msg = $updated > 0 ? "$updated numero(s) de serie mis a jour." : "Aucune modification detectee.";
            if ($errors) $msg .= ' Erreurs : ' . implode(' ', array_unique($errors));
            $_SESSION['flash'] = ['ok' => empty($errors), 'msg' => $msg];
        }

        header('Location: stock.php?tab=detail&designation=' . urlencode($designation));
        exit;
    }

    if ($action === 'archives_bulk') {
        $bulkAction = $_POST['bulk_action'] ?? '';
        $ids = array_map('intval', $_POST['article_ids'] ?? []);

        if ($bulkAction === 'restore_selected') {
            $okCount = 0; $errors = [];
            foreach ($ids as $id) {
                [$ok, $msg] = restore_article_from_archive($id);
                if ($ok) $okCount++; else $errors[] = $msg;
            }
            $msg = "$okCount article(s) restaure(s) dans le stock disponible.";
            if ($errors) $msg .= ' Erreurs : ' . implode(' ', array_unique($errors));
            $_SESSION['flash'] = ['ok' => empty($errors), 'msg' => $msg];
        }

        if ($bulkAction === 'delete_selected') {
            $okCount = 0; $errors = [];
            foreach ($ids as $id) {
                [$ok, $msg] = delete_article_permanent($id);
                if ($ok) $okCount++; else $errors[] = $msg;
            }
            $msg = "$okCount article(s) supprime(s) definitivement.";
            if ($errors) $msg .= ' Erreurs : ' . implode(' ', array_unique($errors));
            $_SESSION['flash'] = ['ok' => empty($errors), 'msg' => $msg];
        }

        header('Location: stock.php?tab=archives');
        exit;
    }
}

if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

/**
 * Pagination generique : decoupe un tableau en pages de $perPage elements.
 * Retourne [items_de_la_page, totalPages, currentPageClampee].
 */
function paginate_array(array $items, int $page, int $perPage = 10): array {
    $total = count($items);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    return [array_slice($items, $offset, $perPage), $totalPages, $page, $total];
}

/** Construit l'URL de l'onglet Export en conservant les pages des AUTRES tableaux. */
function export_page_url(int $pe, int $pd, int $ps, string $which, int $newPage): string {
    if ($which === 'entrees') $pe = $newPage;
    if ($which === 'disponibles') $pd = $newPage;
    if ($which === 'sorties') $ps = $newPage;
    return "stock.php?tab=export&pe=$pe&pd=$pd&ps=$ps#$which";
}

/** Affiche les liens de pagination (Precedent / numeros / Suivant). */
function render_pagination(int $currentPage, int $totalPages, int $pe, int $pd, int $ps, string $which): void {
    if ($totalPages <= 1) return;
    echo '<div class="pagination-bar">';
    echo '<div class="pagination-links">';
    if ($currentPage > 1) {
        echo '<a class="btn btn-gray btn-sm" href="' . export_page_url($pe, $pd, $ps, $which, $currentPage - 1) . '">&laquo; Precedent</a> ';
    }
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    for ($p = $start; $p <= $end; $p++) {
        $cls = $p === $currentPage ? 'btn-blue' : 'btn-gray';
        echo '<a class="btn ' . $cls . ' btn-sm" href="' . export_page_url($pe, $pd, $ps, $which, $p) . '">' . $p . '</a> ';
    }
    if ($currentPage < $totalPages) {
        echo '<a class="btn btn-gray btn-sm" href="' . export_page_url($pe, $pd, $ps, $which, $currentPage + 1) . '">Suivant &raquo;</a>';
    }
    echo '</div>';
    echo '<span class="muted small">Page ' . $currentPage . ' / ' . $totalPages . '</span>';
    echo '</div>';
}

$tab = $_GET['tab'] ?? 'resume';
$sidebarKey = 'stock-' . $tab;
if (!in_array($tab, ['resume', 'ajouter', 'archives', 'export'], true)) {
    $sidebarKey = 'stock-resume'; // ex: tab=detail reste rattache a "Resume du stock"
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gestion du Stock - SNTP</title>
<style><?php echo app_css(); ?></style>
</head>
<body>
<div class="dash">
    <?= render_sidebar($sidebarKey) ?>

    <div class="dash-main">
        <?= render_dashboard_header('Gestion du Stock', 'Stock / ' . ucfirst($tab)) ?>

        <div class="dash-body">
            <?php if ($flash): ?>
                <div class="alert <?= $flash['ok'] ? 'success' : '' ?>"><?= htmlspecialchars($flash['msg']) ?></div>
            <?php endif; ?>

            <?= render_stat_cards() ?>

            <div class="tabs">
                <a href="stock.php?tab=resume" class="tab-link <?= $tab === 'resume' ? 'active' : '' ?>">Resume du stock</a>
                <a href="stock.php?tab=ajouter" class="tab-link <?= $tab === 'ajouter' ? 'active' : '' ?>">Ajouter des articles</a>
                <a href="stock.php?tab=archives" class="tab-link <?= $tab === 'archives' ? 'active' : '' ?>">Articles archives</a>
                <a href="stock.php?tab=export" class="tab-link <?= $tab === 'export' ? 'active' : '' ?>">Exports CSV</a>
            </div>

            <?php if ($tab === 'resume'): ?>

                <div class="card">
                    <div class="card-header">Resume par designation</div>
                    <div class="card-body">
                        <div class="table-toolbar">
                            <div class="table-search">
                                <input type="text" placeholder="Rechercher une designation..." data-table-search data-target="#table-resume">
                            </div>
                            <span class="table-count"><span data-table-count><?= count(get_designations_summary()) ?></span> designation(s)</span>
                        </div>
                        <table class="data-table" id="table-resume">
                            <thead>
                                <tr><th>Designation</th><th>Total</th><th>Disponible</th><th>Sorti</th><th>Archive</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                            <?php $summary = get_designations_summary(); foreach ($summary as $row): ?>
                                <tr data-row data-search="<?= htmlspecialchars($row['designation']) ?>">
                                    <td><?= htmlspecialchars($row['designation']) ?></td>
                                    <td><?= (int) $row['total'] ?></td>
                                    <td><span class="badge badge-green"><?= (int) $row['disponible'] ?></span></td>
                                    <td><span class="badge badge-orange"><?= (int) $row['sorti'] ?></span></td>
                                    <td><span class="badge badge-gray"><?= (int) $row['archive'] ?></span></td>
                                    <td>
                                        <a class="btn btn-blue btn-sm" href="stock.php?tab=detail&designation=<?= urlencode($row['designation']) ?>">Details</a>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Archiver tous les articles disponibles de cette designation ?');">
                                            <input type="hidden" name="action" value="archive_designation">
                                            <input type="hidden" name="designation" value="<?= htmlspecialchars($row['designation']) ?>">
                                            <button type="submit" class="btn btn-gray btn-sm">Archiver tout</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($summary)): ?>
                                <tr><td colspan="6" class="table-empty-row">Aucun article en stock pour le moment.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Renommer une designation</div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="action" value="rename_designation">
                            <div class="grid">
                                <div class="field"><label>Ancienne designation *</label><input type="text" name="old_designation" required></div>
                                <div class="field"><label>Nouvelle designation *</label><input type="text" name="new_designation" required></div>
                            </div>
                            <button type="submit" class="btn btn-purple">Renommer</button>
                        </form>
                    </div>
                </div>

            <?php elseif ($tab === 'detail'): ?>

                <?php
                $designation = trim($_GET['designation'] ?? '');
                $articles = $designation !== '' ? get_articles_by_designation($designation) : [];
                ?>
                <div class="card">
                    <div class="card-header">
                        Articles de &laquo; <?= htmlspecialchars($designation) ?> &raquo;
                        <a href="stock.php?tab=resume" class="btn btn-gray btn-sm">&larr; Retour au resume</a>
                    </div>
                    <div class="card-body">
                        <p class="muted">Cochez plusieurs articles pour les archiver en une seule fois, ou modifiez directement les numeros de serie puis cliquez sur &laquo; Enregistrer les modifications &raquo;. Le caractere &laquo; / &raquo; (sans numero de serie) peut etre saisi un nombre illimite de fois sans erreur de doublon.</p>

                        <form method="post" id="detail-form">
                            <input type="hidden" name="action" value="detail_bulk">
                            <input type="hidden" name="designation" value="<?= htmlspecialchars($designation) ?>">

                            <div class="toolbar">
                                <label class="radio-inline">
                                    <input type="checkbox" id="select-all-detail" data-select-all data-scope="#detail-form"> Tout selectionner (articles disponibles)
                                </label>
                                <div>
                                    <button type="submit" name="bulk_action" value="save_edits" class="btn btn-purple btn-sm">Enregistrer les modifications</button>
                                    <button type="submit" name="bulk_action" value="archive_selected" class="btn btn-gray btn-sm" onclick="return confirm('Archiver tous les articles selectionnes ?');">Archiver la selection</button>
                                </div>
                            </div>

                            <div class="table-toolbar">
                                <div class="table-search">
                                    <input type="text" placeholder="Rechercher un numero de serie..." data-table-search data-target="#table-detail">
                                </div>
                                <span class="table-count"><span data-table-count><?= count($articles) ?></span> article(s)</span>
                            </div>

                            <table class="data-table" id="table-detail">
                                <thead>
                                    <tr><th style="width:36px;"></th><th>N serie</th><th>Date entree</th><th>Statut</th><th>Date sortie</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($articles as $a): ?>
                                    <tr data-row data-search="<?= htmlspecialchars($a['numero_serie'] . ' ' . $a['statut']) ?>" data-status="<?= htmlspecialchars($a['statut']) ?>">
                                        <td>
                                            <?php if ($a['statut'] === 'disponible'): ?>
                                                <input type="checkbox" class="row-check-detail" data-row-check name="article_ids[]" value="<?= (int) $a['id'] ?>">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <input type="text" name="serials[<?= (int) $a['id'] ?>]" value="<?= htmlspecialchars($a['numero_serie']) ?>">
                                            <input type="hidden" name="original_serials[<?= (int) $a['id'] ?>]" value="<?= htmlspecialchars($a['numero_serie']) ?>">
                                        </td>
                                        <td><?= htmlspecialchars($a['date_entree']) ?></td>
                                        <td>
                                            <?php
                                            $badgeClass = $a['statut'] === 'disponible' ? 'badge-green' : ($a['statut'] === 'sorti' ? 'badge-orange' : 'badge-gray');
                                            ?>
                                            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($a['statut']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($a['date_sortie'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($articles)): ?>
                                    <tr><td colspan="5" class="table-empty-row">Aucun article trouve pour cette designation.</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Ajouter des numeros de serie a cette designation</div>
                    <div class="card-body">
                        <p class="muted small">Choisissez d'abord la quantite : le nombre de champs &laquo; Numero de serie &raquo; s'ajuste automatiquement. Le caractere &laquo; / &raquo; est autorise un nombre illimite de fois.</p>
                        <form method="post" id="add-serials-detail-form">
                            <input type="hidden" name="action" value="add_articles">
                            <input type="hidden" name="redirect_tab" value="detail">
                            <input type="hidden" name="designation" value="<?= htmlspecialchars($designation) ?>">
                            <div class="field">
                                <label>Quantite de numeros de serie a ajouter *</label>
                                <input type="number" id="add-quantite-detail" min="1" value="1" required>
                            </div>
                            <div class="field">
                                <label>Numeros de serie</label>
                                <div id="serial-fields-detail"></div>
                            </div>
                            <button type="submit" class="btn btn-green">Ajouter</button>
                        </form>
                    </div>
                </div>

                <script>
                (function(){
                    const qtyInput = document.getElementById('add-quantite-detail');
                    const wrap = document.getElementById('serial-fields-detail');
                    if (!qtyInput || !wrap) return;

                    function rebuild() {
                        const qty = parseInt(qtyInput.value, 10) || 0;
                        const existing = Array.from(wrap.querySelectorAll('input')).map(i => i.value);
                        wrap.innerHTML = '';
                        for (let i = 0; i < qty; i++) {
                            const field = document.createElement('div');
                            field.className = 'field';
                            const label = document.createElement('label');
                            label.textContent = qty > 1 ? `Numero de serie ${i + 1} *` : 'Numero de serie *';
                            const input = document.createElement('input');
                            input.type = 'text';
                            input.name = 'series[]';
                            input.required = true;
                            input.value = existing[i] || '';
                            field.appendChild(label);
                            field.appendChild(input);
                            wrap.appendChild(field);
                        }
                    }

                    qtyInput.addEventListener('input', rebuild);
                    rebuild();
                })();
                </script>

            <?php elseif ($tab === 'ajouter'): ?>

                <div class="card">
                    <div class="card-header">Ajouter des articles au stock</div>
                    <div class="card-body">
                        <p class="muted small">Le numero de serie &laquo; / &raquo; (aucun numero disponible) peut etre saisi pour un nombre illimite d'articles a la fois sans provoquer d'erreur de doublon.</p>
                        <form method="post" id="add-articles-form">
                            <input type="hidden" name="action" value="add_articles">
                            <input type="hidden" name="redirect_tab" value="ajouter">
                            <div class="field">
                                <label>Designation (nouvelle ou existante) *</label>
                                <input type="text" name="designation" list="designations-list" required>
                                <datalist id="designations-list">
                                    <?php foreach (get_all_designations_names(false) as $d): ?>
                                        <option value="<?= htmlspecialchars($d) ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            <div class="field">
                                <label>Quantite d'articles a ajouter *</label>
                                <input type="number" id="add-quantite" min="1" value="1" required>
                                <p class="muted small">Le nombre de champs &laquo; Numero de serie &raquo; ci-dessous s'ajuste automatiquement selon la quantite saisie.</p>
                            </div>
                            <div class="field">
                                <label>Numeros de serie</label>
                                <div id="serial-fields"></div>
                            </div>
                            <button type="submit" class="btn btn-green">Ajouter au stock</button>
                        </form>
                    </div>
                </div>

                <script>
                (function () {
                    const qtyInput = document.getElementById('add-quantite');
                    const wrap = document.getElementById('serial-fields');

                    function rebuild() {
                        const qty = parseInt(qtyInput.value, 10) || 0;
                        const existing = Array.from(wrap.querySelectorAll('input')).map(i => i.value);
                        wrap.innerHTML = '';
                        for (let i = 0; i < qty; i++) {
                            const field = document.createElement('div');
                            field.className = 'field';
                            const label = document.createElement('label');
                            label.textContent = qty > 1 ? `Numero de serie ${i + 1} *` : 'Numero de serie *';
                            const input = document.createElement('input');
                            input.type = 'text';
                            input.name = 'series[]';
                            input.required = true;
                            input.value = existing[i] || '';
                            field.appendChild(label);
                            field.appendChild(input);
                            wrap.appendChild(field);
                        }
                    }

                    qtyInput.addEventListener('input', rebuild);
                    rebuild();
                })();
                </script>

            <?php elseif ($tab === 'archives'): ?>

                <div class="card">
                    <div class="card-header">Articles archives</div>
                    <div class="card-body">
                        <p class="muted">Selectionnez un ou plusieurs articles pour les restaurer dans le stock disponible ou les supprimer definitivement en une seule action.</p>

                        <form method="post" id="archives-form">
                            <input type="hidden" name="action" value="archives_bulk">

                            <div class="toolbar">
                                <label class="radio-inline">
                                    <input type="checkbox" id="select-all-archives" data-select-all data-scope="#archives-form"> Tout selectionner
                                </label>
                                <div>
                                    <button type="submit" name="bulk_action" value="restore_selected" class="btn btn-blue btn-sm" onclick="return confirm('Restaurer les articles selectionnes dans le stock disponible ?');">Restaurer la selection</button>
                                    <button type="submit" name="bulk_action" value="delete_selected" class="btn btn-red btn-sm" onclick="return confirm('Supprimer definitivement les articles selectionnes ? Cette action est irreversible.');">Supprimer la selection</button>
                                </div>
                            </div>

                            <div class="table-toolbar">
                                <div class="table-search">
                                    <input type="text" placeholder="Rechercher designation ou numero de serie..." data-table-search data-target="#table-archives">
                                </div>
                                <span class="table-count"><span data-table-count><?= count(get_archived_articles()) ?></span> article(s)</span>
                            </div>

                            <table class="data-table" id="table-archives">
                                <thead>
                                    <tr><th style="width:36px;"></th><th>Designation</th><th>N serie</th><th>Date archivage</th></tr>
                                </thead>
                                <tbody>
                                <?php $archived = get_archived_articles(); foreach ($archived as $a): ?>
                                    <tr data-row data-search="<?= htmlspecialchars($a['designation'] . ' ' . $a['numero_serie']) ?>">
                                        <td><input type="checkbox" class="row-check-archives" data-row-check name="article_ids[]" value="<?= (int) $a['id'] ?>"></td>
                                        <td><?= htmlspecialchars($a['designation']) ?></td>
                                        <td><?= htmlspecialchars($a['numero_serie']) ?></td>
                                        <td><?= htmlspecialchars($a['date_archivage'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($archived)): ?>
                                    <tr><td colspan="4" class="table-empty-row">Aucun article archive.</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </form>
                    </div>
                </div>

            <?php elseif ($tab === 'export'):
                $pe = max(1, (int) ($_GET['pe'] ?? 1));
                $pd = max(1, (int) ($_GET['pd'] ?? 1));
                $ps = max(1, (int) ($_GET['ps'] ?? 1));
                $perPage = 10;

                [$entreesPage, $entreesTotalPages, $pe, $entreesTotal] = paginate_array(get_all_articles_entries(), $pe, $perPage);
                [$disposPage, $disposTotalPages, $pd, $disposTotal] = paginate_array(get_all_available_articles(), $pd, $perPage);
                [$sortiesPage, $sortiesTotalPages, $ps, $sortiesTotal] = paginate_array(get_sortie_mouvements(true), $ps, $perPage);
            ?>

                <div class="card" id="entrees">
                    <div class="card-header">
                        Toutes les entrees (<?= $entreesTotal ?> article(s))
                        <a href="export.php?type=entrees" class="btn btn-blue btn-sm">Telecharger le CSV</a>
                    </div>
                    <div class="card-body">
                        <table class="data-table">
                            <thead><tr><th>Designation</th><th>N serie</th><th>Date d'entree</th><th>Statut</th></tr></thead>
                            <tbody>
                            <?php foreach ($entreesPage as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['designation']) ?></td>
                                    <td><?= htmlspecialchars($r['numero_serie']) ?></td>
                                    <td><?= htmlspecialchars($r['date_entree']) ?></td>
                                    <td>
                                        <?php
                                        $bc = $r['statut'] === 'disponible' ? 'badge-green' : ($r['statut'] === 'sorti' ? 'badge-orange' : 'badge-gray');
                                        ?>
                                        <span class="badge <?= $bc ?>"><?= htmlspecialchars($r['statut']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($entreesPage)): ?>
                                <tr><td colspan="4" class="table-empty-row">Aucune entree.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                        <?php render_pagination($pe, $entreesTotalPages, $pe, $pd, $ps, 'entrees'); ?>
                    </div>
                </div>

                <div class="card" id="disponibles">
                    <div class="card-header">
                        Articles disponibles (<?= $disposTotal ?> article(s))
                        <a href="export.php?type=disponibles" class="btn btn-green btn-sm">Telecharger le CSV</a>
                    </div>
                    <div class="card-body">
                        <table class="data-table">
                            <thead><tr><th>Designation</th><th>N serie</th><th>Date d'entree</th></tr></thead>
                            <tbody>
                            <?php foreach ($disposPage as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['designation']) ?></td>
                                    <td><?= htmlspecialchars($r['numero_serie']) ?></td>
                                    <td><?= htmlspecialchars($r['date_entree']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($disposPage)): ?>
                                <tr><td colspan="3" class="table-empty-row">Aucun article disponible.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                        <?php render_pagination($pd, $disposTotalPages, $pe, $pd, $ps, 'disponibles'); ?>
                    </div>
                </div>

                <div class="card" id="sorties">
                    <div class="card-header">
                        Mouvements de sortie (<?= $sortiesTotal ?> mouvement(s))
                        <a href="export.php?type=sorties" class="btn btn-purple btn-sm">Telecharger le CSV</a>
                    </div>
                    <div class="card-body">
                        <table class="data-table">
                            <thead><tr><th>Designation</th><th>N serie</th><th>Date de sortie</th><th>Source</th><th>N Decharge</th></tr></thead>
                            <tbody>
                            <?php foreach ($sortiesPage as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['designation']) ?></td>
                                    <td><?= htmlspecialchars($r['numero_serie']) ?></td>
                                    <td><?= htmlspecialchars($r['date_sortie']) ?></td>
                                    <td><?= $r['source'] === 'stock' ? 'Stock' : 'Manuel' ?></td>
                                    <td><?= $r['decharge_id'] ?: '/' ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($sortiesPage)): ?>
                                <tr><td colspan="5" class="table-empty-row">Aucun mouvement de sortie.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                        <?php render_pagination($ps, $sortiesTotalPages, $pe, $pd, $ps, 'sorties'); ?>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>
<script><?php echo app_shell_js(); ?></script>
</body>
</html>
