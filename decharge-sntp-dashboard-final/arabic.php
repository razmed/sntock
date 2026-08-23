<?php
/**
 * arabic.php - Mise en forme du texte arabe (equivalent de arabic_reshaper +
 * python-bidi) pour affichage correct dans le PDF via une image generee par GD.
 *
 * Les polices de base d'un PDF (Helvetica) ne contiennent AUCUN caractere
 * arabe : il est donc impossible de "juste dessiner" le texte arabe comme
 * du texte normal. La solution ici :
 *   1) Determiner la forme contextuelle de chaque lettre arabe (isolee,
 *      initiale, mediane, finale) selon ses voisines dans le mot -
 *      c'est ce que fait arabic_reshaper en Python.
 *   2) Inverser l'ordre (RTL) pour un rendu correct de gauche a droite -
 *      c'est ce que fait python-bidi.
 *   3) Rasteriser le resultat avec une police TrueType (via GD) en image,
 *      puis integrer cette image dans le PDF (reutilise le decodeur PNG
 *      deja present dans DechargePDF.php).
 *
 * IMPORTANT : necessite l'extension GD (activee par defaut dans XAMPP) et
 * une police TrueType supportant l'arabe, a placer dans assets/ (voir
 * arabic_find_font() ci-dessous). Sans GD ni police, le texte de repli
 * entre crochets est utilise (comme le faisait l'application Python
 * d'origine quand arabic_reshaper/python-bidi etaient absents).
 */

const ARABIC_FORMS = [
    0x0621 => [0xFE80, null,   null,   null],   // HAMZA
    0x0622 => [0xFE81, 0xFE82, null,   null],   // ALEF MADDA
    0x0623 => [0xFE83, 0xFE84, null,   null],   // ALEF HAMZA ABOVE
    0x0624 => [0xFE85, 0xFE86, null,   null],   // WAW HAMZA
    0x0625 => [0xFE87, 0xFE88, null,   null],   // ALEF HAMZA BELOW
    0x0626 => [0xFE89, 0xFE8A, 0xFE8B, 0xFE8C], // YEH HAMZA
    0x0627 => [0xFE8D, 0xFE8E, null,   null],   // ALEF
    0x0628 => [0xFE8F, 0xFE90, 0xFE91, 0xFE92], // BEH
    0x0629 => [0xFE93, 0xFE94, null,   null],   // TEH MARBUTA
    0x062A => [0xFE95, 0xFE96, 0xFE97, 0xFE98], // TEH
    0x062B => [0xFE99, 0xFE9A, 0xFE9B, 0xFE9C], // THEH
    0x062C => [0xFE9D, 0xFE9E, 0xFE9F, 0xFEA0], // JEEM
    0x062D => [0xFEA1, 0xFEA2, 0xFEA3, 0xFEA4], // HAH
    0x062E => [0xFEA5, 0xFEA6, 0xFEA7, 0xFEA8], // KHAH
    0x062F => [0xFEA9, 0xFEAA, null,   null],   // DAL
    0x0630 => [0xFEAB, 0xFEAC, null,   null],   // THAL
    0x0631 => [0xFEAD, 0xFEAE, null,   null],   // REH
    0x0632 => [0xFEAF, 0xFEB0, null,   null],   // ZAIN
    0x0633 => [0xFEB1, 0xFEB2, 0xFEB3, 0xFEB4], // SEEN
    0x0634 => [0xFEB5, 0xFEB6, 0xFEB7, 0xFEB8], // SHEEN
    0x0635 => [0xFEB9, 0xFEBA, 0xFEBB, 0xFEBC], // SAD
    0x0636 => [0xFEBD, 0xFEBE, 0xFEBF, 0xFEC0], // DAD
    0x0637 => [0xFEC1, 0xFEC2, 0xFEC3, 0xFEC4], // TAH
    0x0638 => [0xFEC5, 0xFEC6, 0xFEC7, 0xFEC8], // ZAH
    0x0639 => [0xFEC9, 0xFECA, 0xFECB, 0xFECC], // AIN
    0x063A => [0xFECD, 0xFECE, 0xFECF, 0xFED0], // GHAIN
    0x0641 => [0xFED1, 0xFED2, 0xFED3, 0xFED4], // FEH
    0x0642 => [0xFED5, 0xFED6, 0xFED7, 0xFED8], // QAF
    0x0643 => [0xFED9, 0xFEDA, 0xFEDB, 0xFEDC], // KAF
    0x0644 => [0xFEDD, 0xFEDE, 0xFEDF, 0xFEE0], // LAM
    0x0645 => [0xFEE1, 0xFEE2, 0xFEE3, 0xFEE4], // MEEM
    0x0646 => [0xFEE5, 0xFEE6, 0xFEE7, 0xFEE8], // NOON
    0x0647 => [0xFEE9, 0xFEEA, 0xFEEB, 0xFEEC], // HEH
    0x0648 => [0xFEED, 0xFEEE, null,   null],   // WAW
    0x0649 => [0xFEEF, 0xFEF0, null,   null],   // ALEF MAKSURA
    0x064A => [0xFEF1, 0xFEF2, 0xFEF3, 0xFEF4], // YEH
];

const ARABIC_RIGHT_JOINING_ONLY = [0x0621, 0x0622, 0x0623, 0x0624, 0x0625, 0x0627, 0x062F, 0x0630, 0x0631, 0x0632, 0x0648, 0x0649];

const ARABIC_LAM_ALEF_LIGATURES = [
    0x0622 => [0xFEF5, 0xFEF6],
    0x0623 => [0xFEF7, 0xFEF8],
    0x0625 => [0xFEF9, 0xFEFA],
    0x0627 => [0xFEFB, 0xFEFC],
];

function utf8_to_codepoints(string $str): array {
    $codepoints = [];
    $len = strlen($str);
    $i = 0;
    while ($i < $len) {
        $byte1 = ord($str[$i]);
        if ($byte1 < 0x80) { $codepoints[] = $byte1; $i += 1; }
        elseif (($byte1 & 0xE0) === 0xC0 && $i + 1 < $len) {
            $codepoints[] = (($byte1 & 0x1F) << 6) | (ord($str[$i+1]) & 0x3F);
            $i += 2;
        } elseif (($byte1 & 0xF0) === 0xE0 && $i + 2 < $len) {
            $codepoints[] = (($byte1 & 0x0F) << 12) | ((ord($str[$i+1]) & 0x3F) << 6) | (ord($str[$i+2]) & 0x3F);
            $i += 3;
        } elseif (($byte1 & 0xF8) === 0xF0 && $i + 3 < $len) {
            $codepoints[] = (($byte1 & 0x07) << 18) | ((ord($str[$i+1]) & 0x3F) << 12) | ((ord($str[$i+2]) & 0x3F) << 6) | (ord($str[$i+3]) & 0x3F);
            $i += 4;
        } else { $i += 1; }
    }
    return $codepoints;
}

function codepoint_to_utf8(int $cp): string {
    if ($cp < 0x80) return chr($cp);
    if ($cp < 0x800) return chr(0xC0 | ($cp >> 6)) . chr(0x80 | ($cp & 0x3F));
    if ($cp < 0x10000) return chr(0xE0 | ($cp >> 12)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
    return chr(0xF0 | ($cp >> 18)) . chr(0x80 | (($cp >> 12) & 0x3F)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
}

function arabic_is_dual_joining(int $cp): bool {
    return isset(ARABIC_FORMS[$cp]) && !in_array($cp, ARABIC_RIGHT_JOINING_ONLY, true);
}

function arabic_can_join(int $cp): bool {
    return isset(ARABIC_FORMS[$cp]);
}

/** Met en forme UN mot arabe : gere les formes contextuelles + la ligature LAM+ALEF. */
function arabic_shape_word(array $codepoints): array {
    $n = count($codepoints);
    $shaped = [];
    $i = 0;
    while ($i < $n) {
        $cp = $codepoints[$i];

        if ($cp === 0x0644 && $i + 1 < $n && isset(ARABIC_LAM_ALEF_LIGATURES[$codepoints[$i + 1]])) {
            $prevConnects = ($i > 0) && arabic_is_dual_joining($codepoints[$i - 1]);
            [$iso, $fin] = ARABIC_LAM_ALEF_LIGATURES[$codepoints[$i + 1]];
            $shaped[] = codepoint_to_utf8($prevConnects ? $fin : $iso);
            $i += 2;
            continue;
        }

        if (!isset(ARABIC_FORMS[$cp])) {
            $shaped[] = codepoint_to_utf8($cp);
            $i++;
            continue;
        }

        $prevConnectsToMe = ($i > 0) && arabic_is_dual_joining($codepoints[$i - 1]);
        $iConnectToNext = arabic_is_dual_joining($cp) && ($i < $n - 1) && arabic_can_join($codepoints[$i + 1]);

        [$iso, $fin, $init, $med] = ARABIC_FORMS[$cp];

        if ($prevConnectsToMe && $iConnectToNext && $med !== null) {
            $shaped[] = codepoint_to_utf8($med);
        } elseif ($prevConnectsToMe && $fin !== null) {
            $shaped[] = codepoint_to_utf8($fin);
        } elseif ($iConnectToNext && $init !== null) {
            $shaped[] = codepoint_to_utf8($init);
        } else {
            $shaped[] = codepoint_to_utf8($iso);
        }
        $i++;
    }
    return $shaped;
}

/**
 * Prepare un texte arabe pour un rendu GAUCHE->DROITE (comme le fait un
 * moteur de rendu classique type GD/imagettftext, qui ne gere pas le RTL
 * nativement). Retourne une chaine UTF-8 dans l'ORDRE VISUEL correct.
 */
function arabic_prepare_for_gd(string $text): string {
    $words = preg_split('/\s+/u', trim($text));
    $visualWords = [];
    foreach ($words as $word) {
        $codepoints = utf8_to_codepoints($word);
        $shapedChars = arabic_shape_word($codepoints);
        $visualWords[] = implode('', array_reverse($shapedChars));
    }
    return implode(' ', array_reverse($visualWords));
}

/** Cherche une police TrueType supportant l'arabe dans le dossier assets/. */
function arabic_find_font(): ?string {
    $candidates = [
        'NotoNaskhArabic-Regular.ttf', 'NotoNaskhArabic.ttf', 'Amiri-Regular.ttf',
        'arabic_font.ttf', 'tahoma.ttf', 'Tahoma.ttf', 'arial.ttf', 'Arial.ttf',
        'DejaVuSans.ttf',
    ];
    foreach ($candidates as $name) {
        $path = ASSETS_DIR . '/' . $name;
        if (file_exists($path)) return $path;
    }
    return null;
}

/**
 * Rasterise le texte arabe (deja mis en forme) en image PNG (octets bruts),
 * en respectant une hauteur cible (mm) et une largeur maximale (mm).
 * Retourne null si GD ou la police sont indisponibles.
 */
function arabic_render_png(string $visualText, float $targetHeightMM, float $maxWidthMM): ?string {
    if (!function_exists('imagettfbbox') || !function_exists('imagettftext')) {
        return null;
    }
    $fontPath = arabic_find_font();
    if ($fontPath === null) {
        return null;
    }

    $pxPerMM = 300 / 25.4;
    $refSize = 60;

    $bbox = @imagettfbbox($refSize, 0, $fontPath, $visualText);
    if ($bbox === false) return null;

    $refWidthPx = abs($bbox[2] - $bbox[0]);
    $refHeightPx = abs($bbox[1] - $bbox[7]);
    if ($refWidthPx <= 0 || $refHeightPx <= 0) return null;

    $targetHeightPx = $targetHeightMM * $pxPerMM;
    $scale = $targetHeightPx / $refHeightPx;
    $fontSize = $refSize * $scale;

    $bbox2 = @imagettfbbox($fontSize, 0, $fontPath, $visualText);
    if ($bbox2 === false) return null;

    $widthPx = abs($bbox2[2] - $bbox2[0]) + 8;
    $heightPx = abs($bbox2[1] - $bbox2[7]) + 8;

    $maxWidthPx = $maxWidthMM * $pxPerMM;
    if ($widthPx > $maxWidthPx) {
        $factor = $maxWidthPx / $widthPx;
        $fontSize *= $factor;
        $bbox2 = @imagettfbbox($fontSize, 0, $fontPath, $visualText);
        if ($bbox2 === false) return null;
        $widthPx = abs($bbox2[2] - $bbox2[0]) + 8;
        $heightPx = abs($bbox2[1] - $bbox2[7]) + 8;
    }

    $widthPx = max(1, (int) round($widthPx));
    $heightPx = max(1, (int) round($heightPx));

    $img = imagecreatetruecolor($widthPx, $heightPx);
    if (!$img) return null;
    $white = imagecolorallocate($img, 255, 255, 255);
    $black = imagecolorallocate($img, 0, 0, 0);
    imagefill($img, 0, 0, $white);

    $baselineY = -$bbox2[7] + 4; // distance depuis le haut du canevas jusqu'a la ligne de base
    $originX = 4 - $bbox2[6];

    @imagettftext($img, $fontSize, 0, (int) $originX, (int) $baselineY, $black, $fontPath, $visualText);

    ob_start();
    imagepng($img);
    $bytes = ob_get_clean();
    imagedestroy($img);

    return $bytes !== false ? $bytes : null;
}
