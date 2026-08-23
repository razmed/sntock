<?php
/**
 * generate_hash.php - Script a USAGE UNIQUE pour generer le hash bcrypt
 * du mot de passe administrateur.
 *
 * 1) Ouvrez ce fichier dans votre navigateur :
 *    http://localhost/decharge-sntp-php/generate_hash.php
 * 2) Copiez la chaine de hash affichee (commence par $2y$...)
 * 3) Collez-la dans auth.php a la place de PASTE_YOUR_HASH_HERE
 * 4) SUPPRIMEZ ce fichier (generate_hash.php) une fois termine - il ne
 *    doit jamais rester accessible sur un serveur en production.
 */

$password = $_GET['pwd'] ?? 'Sntp@12mn';
$hash = password_hash($password, PASSWORD_DEFAULT);

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Generation du hash</title></head>';
echo '<body style="font-family:sans-serif;max-width:700px;margin:60px auto;line-height:1.6;">';
echo '<h2>Hash genere pour le mot de passe fourni</h2>';
echo '<p>Mot de passe utilise : <code>' . htmlspecialchars($password) . '</code></p>';
echo '<p>Hash bcrypt a copier dans <code>auth.php</code> :</p>';
echo '<pre style="background:#f5f5f5;padding:14px;border-radius:8px;word-break:break-all;">' . htmlspecialchars($hash) . '</pre>';
echo '<p style="color:#B00020;font-weight:bold;">Important : supprimez ce fichier (generate_hash.php) du serveur une fois le hash copie.</p>';
echo '</body></html>';
