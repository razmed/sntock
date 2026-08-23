<?php
/**
 * fix_database.php - Script de correction UNIQUE (a executer UNE SEULE FOIS).
 *
 * Ouvrez ce fichier dans votre navigateur, ex :
 *   http://localhost/decharge-sntp-php/fix_database.php
 *
 * Il supprime la contrainte UNIQUE sur articles.numero_serie directement
 * dans votre base de donnees existante, SANS toucher a vos donnees.
 * Une fois "Correction terminee" affiche, vous pouvez supprimer ce fichier
 * (il n'est pas necessaire au fonctionnement normal de l'application).
 *
 * UTILE si vous avez encore l'erreur :
 *   SQLSTATE[23000]: Integrity constraint violation: 19 UNIQUE constraint
 *   failed: articles.numero_serie
 * meme apres avoir remplace db.php (cache navigateur, ancien fichier
 * encore en place, etc.) : ce script agit directement sur le fichier
 * .db, independamment de la version de db.php utilisee par ailleurs.
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Correction base de donnees</title>';
echo '<style>body{font-family:sans-serif;max-width:700px;margin:60px auto;line-height:1.6;}
.ok{background:#E6F9EA;color:#1B6B33;border:1px solid #34C759;padding:14px 18px;border-radius:10px;}
.info{background:#E5F1FF;color:#0A3D91;border:1px solid #007AFF;padding:14px 18px;border-radius:10px;}
.err{background:#FFE5E5;color:#B00020;border:1px solid #FF3B30;padding:14px 18px;border-radius:10px;}
pre{background:#F5F5F7;padding:12px;border-radius:6px;overflow:auto;}</style></head><body>';
echo '<h2>Correction de la base de donnees SNTP</h2>';

try {
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Etat avant correction
    $indexesBefore = $pdo->query("PRAGMA index_list('articles')")->fetchAll(PDO::FETCH_ASSOC);
    $hasUniqueBefore = false;
    foreach ($indexesBefore as $idx) {
        if ((int) $idx['unique'] === 1) {
            $cols = $pdo->query("PRAGMA index_info('" . $idx['name'] . "')")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cols as $c) {
                if ($c['name'] === 'numero_serie') { $hasUniqueBefore = true; }
            }
        }
    }

    $countBefore = $pdo->query("SELECT COUNT(*) AS c FROM articles")->fetch(PDO::FETCH_ASSOC)['c'];
    echo "<p class='info'>Base analysee : <strong>$countBefore</strong> article(s) trouve(s) dans la table <code>articles</code>.</p>";

    if (!$hasUniqueBefore) {
        echo "<p class='ok'>Aucune contrainte UNIQUE detectee sur <code>numero_serie</code> : votre base est deja a jour, aucune action necessaire.</p>";
        echo "<p>Si l'erreur persiste malgre tout, verifiez que <code>db.php</code> sur votre serveur contient bien la fonction <code>migrate_remove_unique_constraint</code> (ouvrez le fichier et faites Ctrl+F).</p>";
    } else {
        echo "<p class='info'>Contrainte UNIQUE detectee sur <code>numero_serie</code>. Correction en cours...</p>";

        $pdo->exec('BEGIN');
        $pdo->exec("
            CREATE TABLE articles_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                designation TEXT NOT NULL,
                numero_serie TEXT NOT NULL,
                date_entree TEXT NOT NULL,
                statut TEXT NOT NULL DEFAULT 'disponible',
                date_sortie TEXT,
                date_archivage TEXT,
                decharge_id INTEGER
            )
        ");
        $pdo->exec("
            INSERT INTO articles_new (id, designation, numero_serie, date_entree, statut, date_sortie, date_archivage, decharge_id)
            SELECT id, designation, numero_serie, date_entree, statut, date_sortie, date_archivage, decharge_id FROM articles
        ");
        $pdo->exec('DROP TABLE articles');
        $pdo->exec('ALTER TABLE articles_new RENAME TO articles');
        $pdo->exec('COMMIT');

        $countAfter = $pdo->query("SELECT COUNT(*) AS c FROM articles")->fetch(PDO::FETCH_ASSOC)['c'];

        echo "<p class='ok'><strong>Correction terminee avec succes !</strong></p>";
        echo "<p>Articles avant : $countBefore &nbsp;&rarr;&nbsp; Articles apres : $countAfter (doivent etre identiques).</p>";
        echo "<p>La contrainte UNIQUE a ete supprimee. Vous pouvez desormais ajouter autant d'articles avec « / » comme numero de serie que vous le souhaitez.</p>";
    }

    // Test final : verifie qu'on peut bien inserer plusieurs "/" (puis on annule, test uniquement)
    echo "<h3>Test de verification</h3>";
    $pdo->exec('BEGIN');
    try {
        $pdo->exec("INSERT INTO articles (designation, numero_serie, date_entree, statut) VALUES ('__TEST__', '/', '01/01/2000', 'disponible')");
        $pdo->exec("INSERT INTO articles (designation, numero_serie, date_entree, statut) VALUES ('__TEST__', '/', '01/01/2000', 'disponible')");
        echo "<p class='ok'>Test reussi : deux articles avec « / » ont pu etre inseres sans erreur.</p>";
    } finally {
        $pdo->exec('ROLLBACK'); // annule le test, ne laisse aucune trace dans la base
    }

} catch (Throwable $e) {
    echo "<p class='err'>Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<p><a href='stock.php?tab=ajouter'>&larr; Retour au module Stock</a></p>";
echo '</body></html>';
