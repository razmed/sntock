<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/assets_inline.php';

/* --- Preparation des donnees des graphiques (aucune requete SQL ajoutee : ---
   --- uniquement des agregations en PHP sur les fonctions existantes) --- */

// 1) Barres : top designations par quantite disponible
$summary = get_designations_summary();
usort($summary, fn($a, $b) => (int) $b['disponible'] <=> (int) $a['disponible']);
$topDesignations = [];
foreach (array_slice($summary, 0, 6) as $row) {
    if ((int) $row['disponible'] > 0) {
        $topDesignations[$row['designation']] = (int) $row['disponible'];
    }
}

// 2) Donut : repartition globale disponible / sorti / archive
$sumDispo = 0; $sumSorti = 0; $sumArchive = 0;
foreach ($summary as $row) {
    $sumDispo += (int) $row['disponible'];
    $sumSorti += (int) $row['sorti'];
    $sumArchive += (int) $row['archive'];
}
$repartition = [
    ['label' => 'Disponible', 'value' => $sumDispo, 'color' => 'var(--black)'],
    ['label' => 'Sorti', 'value' => $sumSorti, 'color' => 'var(--red)'],
    ['label' => 'Archive', 'value' => $sumArchive, 'color' => 'var(--gray-300)'],
];

// 3) Tendance : nombre de decharges generees par jour (chronologique)
$decharges = get_decharges_list();
$byDay = [];
foreach ($decharges as $d) {
    $dt = DateTime::createFromFormat('d/m/Y H:i:s', $d['date_creation']);
    if (!$dt) continue;
    $key = $dt->format('Ymd');
    $label = $dt->format('d/m');
    if (!isset($byDay[$key])) $byDay[$key] = ['label' => $label, 'count' => 0];
    $byDay[$key]['count']++;
}
ksort($byDay);
$byDay = array_slice($byDay, -12, 12, true);
$trendPoints = [];
foreach ($byDay as $row) {
    $trendPoints[$row['label']] = $row['count'];
}

// 4) Activite recente : 5 dernieres decharges
$recentDecharges = array_slice($decharges, 0, 5);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tableau de bord - SNTP</title>
<style><?php echo app_css(); ?></style>
</head>
<body>
<div class="dash">
    <?= render_sidebar('home') ?>

    <div class="dash-main">
        <?= render_dashboard_header('Tableau de bord', 'Vue d\'ensemble') ?>

        <div class="dash-body">
            <header class="page-header" style="border:none;margin-bottom:24px;">
                <h1>Tableau de bord</h1>
                <p>Vue d'ensemble du stock informatique et des decharges SNTP</p>
            </header>

            <?= render_stat_cards() ?>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-card-head">
                        <div class="chart-card-title">Decharges generees</div>
                        <div class="chart-card-sub">Nombre de decharges par jour (activite recente)</div>
                    </div>
                    <div class="chart-card-body">
                        <?= render_trend_chart($trendPoints) ?>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-card-head">
                        <div class="chart-card-title">Repartition du stock</div>
                        <div class="chart-card-sub">Disponible / Sorti / Archive</div>
                    </div>
                    <div class="chart-card-body">
                        <?= render_donut_chart($repartition) ?>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-card-head">
                        <div class="chart-card-title">Top designations disponibles</div>
                        <div class="chart-card-sub">Quantite actuellement disponible en stock</div>
                    </div>
                    <div class="chart-card-body">
                        <?= render_bar_chart($topDesignations) ?>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-card-head">
                        <div class="chart-card-title">Activite recente</div>
                        <div class="chart-card-sub">5 dernieres decharges generees</div>
                    </div>
                    <div class="chart-card-body">
                        <?php if (empty($recentDecharges)): ?>
                            <div class="empty-chart">Aucune decharge generee pour le moment.</div>
                        <?php else: ?>
                            <div class="recent-activity-list">
                                <?php foreach ($recentDecharges as $d): ?>
                                    <div class="recent-activity-item">
                                        <div class="recent-activity-main">
                                            <div class="recent-activity-title">#<?= (int) $d['id'] ?> &middot; <?= htmlspecialchars($d['entity_type'] . ' : ' . $d['entity_name']) ?></div>
                                            <div class="recent-activity-sub"><?= htmlspecialchars($d['lieu']) ?> &middot; <?= htmlspecialchars($d['date_creation']) ?></div>
                                        </div>
                                        <?php if ($d['statut'] === 'active'): ?>
                                            <span class="badge badge-green">active</span>
                                        <?php else: ?>
                                            <span class="badge badge-red">annulee</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="section-title-row">
                <h2>Acces rapide</h2>
            </div>
            <div class="home-cards" style="justify-content:flex-start;margin-top:0;">
                <a href="decharge_form.php" class="home-card">
                    <div class="icon">Module 01</div>
                    <h3>Decharge Materiel</h3>
                    <p>Generer une decharge PDF et sortir du materiel du stock.</p>
                </a>
                <a href="stock.php" class="home-card">
                    <div class="icon">Module 02 &middot; Acces restreint</div>
                    <h3>Gestion du Stock</h3>
                    <p>Ajouter, archiver et suivre les articles en stock.</p>
                </a>
                <a href="decharges.php" class="home-card">
                    <div class="icon">Module 03 &middot; Acces restreint</div>
                    <h3>Historique des Decharges</h3>
                    <p>Consulter, annuler ou restaurer des decharges deja generees.</p>
                </a>
            </div>
        </div>
    </div>
</div>
<script><?php echo app_shell_js(); ?></script>
</body>
</html>
