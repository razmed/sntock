<?php
/**
 * diag_arabic.php - Diagnostic du rendu arabe (GD/FreeType) pour DechargePDF.
 * A placer a la racine du projet (a cote de config.php) et ouvrir dans le
 * navigateur : http://localhost/decharge-sntp-php/diag_arabic.php
 * A SUPPRIMER une fois le probleme resolu.
 */

header('Content-Type: text/html; charset=utf-8');
echo "<pre style='font-family:monospace;font-size:14px'>";

echo "=== 1) Extension GD ===\n";
if (extension_loaded('gd')) {
    echo "OK - extension gd chargee\n";
    $info = gd_info();
    foreach ($info as $k => $v) {
        echo "  - $k : " . (is_bool($v) ? ($v ? 'oui' : 'non') : $v) . "\n";
    }
} else {
    echo "ECHEC - extension gd NON chargee.\n";
    echo "  -> Dans php.ini, decommentez : extension=gd\n";
    echo "  -> Puis redemarrez Apache dans le panneau XAMPP.\n";
}

echo "\n=== 2) Fonctions TrueType (FreeType) ===\n";
echo "imagettfbbox existe : " . (function_exists('imagettfbbox') ? 'OUI' : 'NON') . "\n";
echo "imagettftext existe : " . (function_exists('imagettftext') ? 'OUI' : 'NON') . "\n";

echo "\n=== 3) config.php / ASSETS_DIR ===\n";
require_once __DIR__ . '/config.php';
if (defined('ASSETS_DIR')) {
    echo "ASSETS_DIR = " . ASSETS_DIR . "\n";
    echo "Existe sur disque : " . (is_dir(ASSETS_DIR) ? 'OUI' : 'NON') . "\n";
} else {
    echo "ECHEC - la constante ASSETS_DIR n'est pas definie.\n";
}

echo "\n=== 4) Recherche de la police arabe ===\n";
require_once __DIR__ . '/arabic.php';
$fontPath = arabic_find_font();
if ($fontPath === null) {
    echo "ECHEC - arabic_find_font() n'a trouve aucune police dans ASSETS_DIR.\n";
} else {
    echo "OK - police trouvee : $fontPath\n";
    echo "Lisible : " . (is_readable($fontPath) ? 'OUI' : 'NON') . "\n";
    echo "Taille : " . (file_exists($fontPath) ? filesize($fontPath) . ' octets' : 'N/A') . "\n";
}

echo "\n=== 5) Test reel de rendu (sans @ pour voir les erreurs) ===\n";
if (function_exists('imagettfbbox') && $fontPath !== null) {
    $visual = arabic_prepare_for_gd('الشركة الوطنية للأشغال العمومية');
    echo "Texte mis en forme (ordre visuel) : " . bin2hex(substr($visual, 0, 20)) . "...\n";

    // On desactive temporairement la suppression d'erreurs pour voir le vrai message
    set_error_handler(function ($errno, $errstr) {
        echo "  ERREUR PHP : $errstr\n";
        return true;
    });

    $bbox = imagettfbbox(60, 0, $fontPath, $visual);
    if ($bbox === false) {
        echo "ECHEC - imagettfbbox() a retourne false. Voir l'erreur PHP ci-dessus si affichee.\n";
    } else {
        echo "OK - bbox calculee : " . implode(',', $bbox) . "\n";

        $png = arabic_render_png('الشركة الوطنية للأشغال العمومية', 5, 125);
        if ($png === null) {
            echo "ECHEC - arabic_render_png() a quand meme retourne null malgre une bbox valide.\n";
        } else {
            $outFile = __DIR__ . '/diag_arabic_test.png';
            file_put_contents($outFile, $png);
            echo "SUCCES - image generee (" . strlen($png) . " octets), sauvegardee dans diag_arabic_test.png\n";
            echo "Ouvrez-la : http://localhost/decharge-sntp-php/diag_arabic_test.png\n";
        }
    }
    restore_error_handler();
} else {
    echo "Test saute (fonctions manquantes ou police introuvable, voir ci-dessus).\n";
}

echo "</pre>";
