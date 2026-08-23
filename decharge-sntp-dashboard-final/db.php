<?php
/**
 * db.php - Couche d'acces aux donnees (portage fidele de database.py)
 *
 * NOTE IMPORTANTE : le numero de serie "/" (utilise comme "sans numero de
 * serie") est un cas special AUTORISE EN NOMBRE ILLIMITE D'EXEMPLAIRES.
 */

require_once __DIR__ . '/config.php';

function get_connection(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

function init_db(): void {
    $pdo = get_connection();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS articles (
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
        CREATE TABLE IF NOT EXISTS decharges (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            date_creation TEXT NOT NULL,
            lieu TEXT,
            entity_type TEXT,
            entity_name TEXT,
            fichier TEXT,
            statut TEXT NOT NULL DEFAULT 'active'
        )
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS mouvements_sortie (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            designation TEXT NOT NULL,
            numero_serie TEXT NOT NULL,
            date_sortie TEXT NOT NULL,
            decharge_id INTEGER,
            source TEXT NOT NULL,
            article_id INTEGER,
            statut TEXT NOT NULL DEFAULT 'active',
            FOREIGN KEY(decharge_id) REFERENCES decharges(id),
            FOREIGN KEY(article_id) REFERENCES articles(id)
        )
    ");

    migrate_remove_unique_constraint($pdo);
}

function migrate_remove_unique_constraint(PDO $pdo): void {
    $hasUnique = false;
    $indexes = $pdo->query("PRAGMA index_list('articles')")->fetchAll();
    foreach ($indexes as $idx) {
        if ((int) $idx['unique'] === 1) {
            $cols = $pdo->query("PRAGMA index_info('" . $idx['name'] . "')")->fetchAll();
            foreach ($cols as $c) {
                if ($c['name'] === 'numero_serie') {
                    $hasUnique = true;
                    break 2;
                }
            }
        }
    }
    if (!$hasUnique) {
        return;
    }

    try {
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
    } catch (Exception $e) {
        $pdo->exec('ROLLBACK');
    }
}

init_db();

function now_str(): string {
    return (new DateTime())->format('d/m/Y H:i:s');
}

function today_str(): string {
    return (new DateTime())->format('d/m/Y');
}

function serial_exists(string $numero_serie): bool {
    if ($numero_serie === '/') {
        return false;
    }
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT id FROM articles WHERE numero_serie = ?");
    $stmt->execute([$numero_serie]);
    return (bool) $stmt->fetch();
}

function add_articles(string $designation, array $numeros_serie): array {
    $designation = trim($designation);
    $numeros_serie = array_map('trim', $numeros_serie);

    if ($designation === '') {
        return [false, "La designation est obligatoire."];
    }
    if (empty($numeros_serie)) {
        return [false, "Au moins un numero de serie est requis."];
    }

    $seen = [];
    foreach ($numeros_serie as $s) {
        if ($s === '') {
            return [false, "Un numero de serie ne peut pas etre vide."];
        }
        if ($s === '/') {
            continue;
        }
        if (in_array($s, $seen, true)) {
            return [false, "Le numero de serie '$s' est en double dans la saisie."];
        }
        $seen[] = $s;
        if (serial_exists($s)) {
            return [false, "Le numero de serie '$s' existe deja dans la base."];
        }
    }

    $pdo = get_connection();
    $date_entree = now_str();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO articles (designation, numero_serie, date_entree, statut) VALUES (?, ?, ?, 'disponible')"
        );
        foreach ($numeros_serie as $s) {
            $stmt->execute([$designation, $s, $date_entree]);
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        return [false, "Erreur lors de l'ajout : " . $e->getMessage()];
    }
    return [true, count($numeros_serie) . " article(s) ajoute(s) pour '$designation'."];
}

function get_designations_summary(): array {
    $pdo = get_connection();
    return $pdo->query("
        SELECT designation,
               COUNT(*) AS total,
               SUM(CASE WHEN statut='disponible' THEN 1 ELSE 0 END) AS disponible,
               SUM(CASE WHEN statut='sorti' THEN 1 ELSE 0 END) AS sorti,
               SUM(CASE WHEN statut='archive' THEN 1 ELSE 0 END) AS archive
        FROM articles
        GROUP BY designation
        ORDER BY designation COLLATE NOCASE
    ")->fetchAll();
}

function get_articles_by_designation(string $designation, ?string $statut = null): array {
    $pdo = get_connection();
    if ($statut !== null) {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE designation = ? AND statut = ? ORDER BY id");
        $stmt->execute([$designation, $statut]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE designation = ? ORDER BY id");
        $stmt->execute([$designation]);
    }
    return $stmt->fetchAll();
}

function get_all_designations_names(bool $only_disponible = true): array {
    $pdo = get_connection();
    if ($only_disponible) {
        $rows = $pdo->query("
            SELECT DISTINCT designation FROM articles
            WHERE statut = 'disponible' ORDER BY designation COLLATE NOCASE
        ")->fetchAll();
    } else {
        $rows = $pdo->query("SELECT DISTINCT designation FROM articles ORDER BY designation COLLATE NOCASE")->fetchAll();
    }
    return array_map(fn($r) => $r['designation'], $rows);
}

function get_available_quantity(string $designation): int {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM articles WHERE designation = ? AND statut = 'disponible'");
    $stmt->execute([$designation]);
    $row = $stmt->fetch();
    return $row ? (int) $row['c'] : 0;
}

function get_available_serials(string $designation): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare(
        "SELECT numero_serie FROM articles WHERE designation = ? AND statut = 'disponible' ORDER BY id"
    );
    $stmt->execute([$designation]);
    return array_map(fn($r) => $r['numero_serie'], $stmt->fetchAll());
}

function update_article(int $article_id, ?string $new_designation = null, ?string $new_numero_serie = null): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);
    $row = $stmt->fetch();
    if (!$row) {
        return [false, "Article introuvable."];
    }

    if ($new_numero_serie && $new_numero_serie !== '/' && $new_numero_serie !== $row['numero_serie']) {
        $stmt2 = $pdo->prepare("SELECT id FROM articles WHERE numero_serie = ? AND id != ?");
        $stmt2->execute([$new_numero_serie, $article_id]);
        if ($stmt2->fetch()) {
            return [false, "Le numero de serie '$new_numero_serie' existe deja."];
        }
    }

    $designation = $new_designation ? trim($new_designation) : $row['designation'];
    $numero_serie = $new_numero_serie ? trim($new_numero_serie) : $row['numero_serie'];

    $stmt3 = $pdo->prepare("UPDATE articles SET designation = ?, numero_serie = ? WHERE id = ?");
    $stmt3->execute([$designation, $numero_serie, $article_id]);
    return [true, "Article mis a jour."];
}

function rename_designation(string $old_designation, string $new_designation): array {
    $old_designation = trim($old_designation);
    $new_designation = trim($new_designation);
    if ($old_designation === '') return [false, "Designation d'origine manquante."];
    if ($new_designation === '') return [false, "Le nouveau nom de designation est obligatoire."];
    if ($old_designation === $new_designation) return [false, "Le nouveau nom est identique a l'ancien."];

    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM articles WHERE designation = ?");
    $stmt->execute([$old_designation]);
    $row = $stmt->fetch();
    if (!$row || (int) $row['c'] === 0) {
        return [false, "Aucun article trouve pour cette designation."];
    }

    $pdo->prepare("UPDATE articles SET designation = ? WHERE designation = ?")->execute([$new_designation, $old_designation]);
    $pdo->prepare("UPDATE mouvements_sortie SET designation = ? WHERE designation = ?")->execute([$new_designation, $old_designation]);

    $nb = (int) $row['c'];
    return [true, "Designation '$old_designation' renommee en '$new_designation' ($nb article(s))."];
}

function add_serials_to_designation(string $designation, array $numeros_serie): array {
    return add_articles($designation, $numeros_serie);
}

function archive_article(int $article_id): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);
    $row = $stmt->fetch();
    if (!$row) return [false, "Article introuvable."];
    if ($row['statut'] !== 'disponible') return [false, "Seuls les articles disponibles peuvent etre archives."];

    $pdo->prepare("UPDATE articles SET statut = 'archive', date_archivage = ? WHERE id = ?")
        ->execute([now_str(), $article_id]);
    return [true, "Article archive."];
}

function archive_designation(string $designation): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT id FROM articles WHERE designation = ? AND statut = 'disponible'");
    $stmt->execute([$designation]);
    $rows = $stmt->fetchAll();
    if (!$rows) return [false, "Aucun article disponible pour cette designation.", 0];

    $date_arch = now_str();
    $upd = $pdo->prepare("UPDATE articles SET statut = 'archive', date_archivage = ? WHERE id = ?");
    foreach ($rows as $r) {
        $upd->execute([$date_arch, $r['id']]);
    }
    return [true, count($rows) . " article(s) de '$designation' archive(s).", count($rows)];
}

function get_archived_articles(): array {
    $pdo = get_connection();
    return $pdo->query(
        "SELECT * FROM articles WHERE statut = 'archive' ORDER BY designation COLLATE NOCASE, id"
    )->fetchAll();
}

function restore_article_from_archive(int $article_id): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);
    $row = $stmt->fetch();
    if (!$row || $row['statut'] !== 'archive') return [false, "Article introuvable ou non archive."];

    $pdo->prepare("UPDATE articles SET statut = 'disponible', date_archivage = NULL WHERE id = ?")
        ->execute([$article_id]);
    return [true, "Article restaure dans le stock."];
}

function delete_article_permanent(int $article_id): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);
    $row = $stmt->fetch();
    if (!$row || $row['statut'] !== 'archive') {
        return [false, "Seuls les articles archives peuvent etre supprimes definitivement."];
    }
    $pdo->prepare("DELETE FROM articles WHERE id = ?")->execute([$article_id]);
    return [true, "Article supprime definitivement."];
}

function create_decharge(string $lieu, string $entity_type, string $entity_name, string $fichier): int {
    $pdo = get_connection();
    $stmt = $pdo->prepare(
        "INSERT INTO decharges (date_creation, lieu, entity_type, entity_name, fichier, statut) VALUES (?, ?, ?, ?, ?, 'active')"
    );
    $stmt->execute([now_str(), $lieu, $entity_type, $entity_name, $fichier]);
    return (int) $pdo->lastInsertId();
}

function get_decharge(int $decharge_id): ?array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT * FROM decharges WHERE id = ?");
    $stmt->execute([$decharge_id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function register_sortie_stock(int $decharge_id, string $designation, string $numero_serie): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare(
        "SELECT * FROM articles WHERE designation = ? AND numero_serie = ? AND statut = 'disponible'"
    );
    $stmt->execute([$designation, $numero_serie]);
    $row = $stmt->fetch();
    if (!$row) {
        return [false, "Article '$designation' / N de serie '$numero_serie' non disponible."];
    }

    $date_sortie = now_str();
    $pdo->prepare("UPDATE articles SET statut = 'sorti', date_sortie = ?, decharge_id = ? WHERE id = ?")
        ->execute([$date_sortie, $decharge_id, $row['id']]);

    $pdo->prepare(
        "INSERT INTO mouvements_sortie (designation, numero_serie, date_sortie, decharge_id, source, article_id, statut)
         VALUES (?, ?, ?, ?, 'stock', ?, 'active')"
    )->execute([$designation, $numero_serie, $date_sortie, $decharge_id, $row['id']]);

    return [true, "Sortie enregistree."];
}

function register_sortie_manuel(int $decharge_id, string $designation, ?string $numero_serie): void {
    $pdo = get_connection();
    $date_sortie = now_str();
    $pdo->prepare(
        "INSERT INTO mouvements_sortie (designation, numero_serie, date_sortie, decharge_id, source, article_id, statut)
         VALUES (?, ?, ?, ?, 'manuel', NULL, 'active')"
    )->execute([$designation, $numero_serie ?: "/", $date_sortie, $decharge_id]);
}

function get_decharges_list(): array {
    $pdo = get_connection();
    return $pdo->query("SELECT * FROM decharges ORDER BY id DESC")->fetchAll();
}

function get_mouvements_by_decharge(int $decharge_id): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT * FROM mouvements_sortie WHERE decharge_id = ? ORDER BY id");
    $stmt->execute([$decharge_id]);
    return $stmt->fetchAll();
}

function cancel_decharge(int $decharge_id): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT * FROM decharges WHERE id = ?");
    $stmt->execute([$decharge_id]);
    $decharge = $stmt->fetch();
    if (!$decharge) return [false, "Decharge introuvable."];
    if ($decharge['statut'] === 'annulee') return [false, "Cette decharge est deja annulee."];

    $stmt2 = $pdo->prepare("SELECT * FROM mouvements_sortie WHERE decharge_id = ? AND statut = 'active'");
    $stmt2->execute([$decharge_id]);
    $mouvements = $stmt2->fetchAll();

    foreach ($mouvements as $m) {
        if ($m['source'] === 'stock' && $m['article_id']) {
            $pdo->prepare(
                "UPDATE articles SET statut = 'disponible', date_sortie = NULL, decharge_id = NULL WHERE id = ?"
            )->execute([$m['article_id']]);
        }
        $pdo->prepare("UPDATE mouvements_sortie SET statut = 'restaure' WHERE id = ?")->execute([$m['id']]);
    }
    $pdo->prepare("UPDATE decharges SET statut = 'annulee' WHERE id = ?")->execute([$decharge_id]);

    return [true, "Decharge annulee, " . count($mouvements) . " article(s) restaure(s) dans le stock disponible."];
}

function restore_single_mouvement(int $mouvement_id): array {
    $pdo = get_connection();
    $stmt = $pdo->prepare("SELECT * FROM mouvements_sortie WHERE id = ? AND statut = 'active'");
    $stmt->execute([$mouvement_id]);
    $m = $stmt->fetch();
    if (!$m) return [false, "Mouvement introuvable ou deja restaure."];

    if ($m['source'] === 'stock' && $m['article_id']) {
        $pdo->prepare(
            "UPDATE articles SET statut = 'disponible', date_sortie = NULL, decharge_id = NULL WHERE id = ?"
        )->execute([$m['article_id']]);
    }
    $pdo->prepare("UPDATE mouvements_sortie SET statut = 'restaure' WHERE id = ?")->execute([$mouvement_id]);
    return [true, "Article restaure dans le stock disponible."];
}

function get_sortie_mouvements(bool $only_active = true): array {
    $pdo = get_connection();
    if ($only_active) {
        return $pdo->query("SELECT * FROM mouvements_sortie WHERE statut = 'active' ORDER BY id DESC")->fetchAll();
    }
    return $pdo->query("SELECT * FROM mouvements_sortie ORDER BY id DESC")->fetchAll();
}

/** Toutes les entrees (tous statuts), triees comme dans l'export CSV correspondant. */
function get_all_articles_entries(): array {
    $pdo = get_connection();
    return $pdo->query(
        "SELECT designation, numero_serie, date_entree, statut FROM articles ORDER BY designation COLLATE NOCASE, id"
    )->fetchAll();
}

/** Tous les articles actuellement disponibles, triees comme dans l'export CSV correspondant. */
function get_all_available_articles(): array {
    $pdo = get_connection();
    return $pdo->query(
        "SELECT designation, numero_serie, date_entree FROM articles WHERE statut = 'disponible' ORDER BY designation COLLATE NOCASE, id"
    )->fetchAll();
}

function export_entrees_csv(string $filepath): int {
    $rows = get_all_articles_entries();
    $f = fopen($filepath, 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ["Designation", "Numero de serie", "Date d'entree", "Statut"], ';');
    foreach ($rows as $r) {
        fputcsv($f, [$r['designation'], $r['numero_serie'], $r['date_entree'], $r['statut']], ';');
    }
    fclose($f);
    return count($rows);
}

function export_sorties_csv(string $filepath): int {
    $rows = get_sortie_mouvements(true);
    $f = fopen($filepath, 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ["Designation", "Numero de serie", "Date de sortie", "Source", "N Decharge"], ';');
    foreach ($rows as $r) {
        fputcsv($f, [
            $r['designation'], $r['numero_serie'], $r['date_sortie'],
            $r['source'] === 'stock' ? 'Stock' : 'Manuel',
            $r['decharge_id'] ?: '/'
        ], ';');
    }
    fclose($f);
    return count($rows);
}

function export_disponibles_csv(string $filepath): int {
    $rows = get_all_available_articles();
    $f = fopen($filepath, 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ["Designation", "Numero de serie", "Date d'entree"], ';');
    foreach ($rows as $r) {
        fputcsv($f, [$r['designation'], $r['numero_serie'], $r['date_entree']], ';');
    }
    fclose($f);
    return count($rows);
}
