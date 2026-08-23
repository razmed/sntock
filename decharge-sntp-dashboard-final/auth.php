<?php
/**
 * auth.php - Authentification administrateur pour proteger stock.php et
 * decharges.php (nom d'utilisateur + mot de passe HACHE, jamais en clair).
 *
 * ETAPE OBLIGATOIRE AVANT UTILISATION :
 *   1) Ouvrez generate_hash.php dans votre navigateur (une seule fois).
 *   2) Copiez le hash affiche.
 *   3) Collez-le ci-dessous a la place de PASTE_YOUR_HASH_HERE.
 *   4) Supprimez generate_hash.php du serveur.
 */

require_once __DIR__ . '/config.php';

define('ADMIN_USERNAME', 'a.sntp');

// Remplacez cette valeur par le hash genere via generate_hash.php
// (obligatoire : le mot de passe ne doit JAMAIS etre stocke en clair ici).
define('ADMIN_PASSWORD_HASH', '$2y$10$w4rTHqCpzFnIOjSAxVDOZeAKRTu/QtWrcb3KgNti4RN2Im0.IQhSm');

/**
 * Verifie que l'utilisateur est connecte en tant qu'administrateur.
 * Si ce n'est pas le cas, redirige vers login.php (avec retour automatique
 * vers la page demandee apres connexion) et arrete l'execution.
 */
function require_login(): void {
    if (!empty($_SESSION['is_admin'])) {
        return;
    }
    $redirect = $_SERVER['REQUEST_URI'] ?? 'index.php';
    header('Location: login.php?redirect=' . urlencode($redirect));
    exit;
}

/** Verifie les identifiants fournis. Retourne true si valides. */
function check_credentials(string $username, string $password): bool {
    if (ADMIN_PASSWORD_HASH === 'PASTE_YOUR_HASH_HERE') {
        // Le hash n'a pas encore ete configure : bloque tout acces par securite.
        return false;
    }
    return $username === ADMIN_USERNAME && password_verify($password, ADMIN_PASSWORD_HASH);
}
