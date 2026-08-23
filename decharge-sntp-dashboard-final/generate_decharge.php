<?php
/**
 * generate_decharge.php - Traite la soumission du formulaire, valide les
 * donnees, enregistre les mouvements de stock puis genere et telecharge
 * le PDF (moteur PDF natif, voir DechargePDF.php).
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/DechargePDF.php';

function sanitize_filename(string $text): string {
    $sanitized = preg_replace('/[<>:"\/\\\\|?*]/', '-', $text);
    $sanitized = preg_replace('/\s+/', '-', $sanitized);
    $sanitized = preg_replace('/-+/', '-', $sanitized);
    $sanitized = trim($sanitized, '-');
    if (strlen($sanitized) > 50) {
        $sanitized = rtrim(substr($sanitized, 0, 50), '-');
    }
    return $sanitized;
}

function generate_pdf_filename(string $entityType, string $entityName, string $dateStr): string {
    $cleanType = sanitize_filename(strtolower($entityType));
    $cleanName = sanitize_filename(strtoupper($entityName));
    $d = DateTime::createFromFormat('d/m/Y', $dateStr);
    $cleanDate = $d ? $d->format('dmY') : sanitize_filename($dateStr);
    return "{$cleanType}-{$cleanName}-{$cleanDate}.pdf";
}

function fail(string $message): void {
    http_response_code(422);
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Erreur</title>'
       . '</head><body style="font-family:sans-serif;max-width:700px;margin:60px auto;">'
       . '<div style="background:#FFE5E5;color:#B00020;border:1px solid #FF3B30;padding:14px 18px;border-radius:10px;">' . htmlspecialchars($message) . '</div>'
       . '<p><a href="javascript:history.back()">&larr; Retour au formulaire</a></p>'
       . '</body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail("Methode invalide.");
}

$lieu = trim($_POST['lieu'] ?? '');
$date = trim($_POST['date'] ?? '');
$entityType = trim($_POST['entity_type'] ?? '');
$entityName = trim($_POST['entity_name'] ?? '');
$includeDriver = isset($_POST['include_driver']);
$rawDesignations = $_POST['designations'] ?? [];

if ($lieu === '') fail("Le lieu est obligatoire.");
if ($date === '') fail("La date est obligatoire.");
if (!DateTime::createFromFormat('d/m/Y', $date)) fail("La date doit etre au format jj/mm/aaaa.");
if ($entityType === '') fail("Le type d'entite est obligatoire.");
if ($entityName === '') fail("Le nom de l'entite est obligatoire.");
if (empty($rawDesignations)) fail("Ajoutez au moins une designation.");

$designations = [];
$num = 0;
foreach ($rawDesignations as $idx => $d) {
    $num++;
    $source = $d['source'] ?? 'manuel';

    if ($source === 'stock') {
        $designation = trim($d['stock_designation'] ?? '');
        if ($designation === '') fail("Designation N" . sprintf('%02d', $num) . ": la designation est obligatoire.");

        $qteChoisie = (int) ($d['stock_quantite'] ?? 0);
        if ($qteChoisie <= 0) fail("Designation N" . sprintf('%02d', $num) . ": la quantite doit etre positive.");

        $dispo = get_available_quantity($designation);
        if ($qteChoisie > $dispo) {
            fail("Designation N" . sprintf('%02d', $num) . ": quantite ($qteChoisie) superieure au stock disponible ($dispo).");
        }

        $selected = array_values(array_filter(array_map('trim', $d['stock_series'] ?? [])));
        if (count($selected) !== $qteChoisie) {
            fail("Designation N" . sprintf('%02d', $num) . ": vous devez cocher exactement $qteChoisie numero(s) de serie (actuellement " . count($selected) . ").");
        }

        $designations[] = [
            'designation' => $designation,
            'series' => $selected ?: ["/"],
            'quantite' => (string) count($selected),
            'source' => 'stock',
        ];
        continue;
    }

    $designation = trim($d['manual_designation'] ?? '');
    if ($designation === '') fail("Designation N" . sprintf('%02d', $num) . ": la designation est obligatoire.");

    $qteStr = trim($d['manual_quantite'] ?? '');
    if (!ctype_digit($qteStr)) fail("Designation N" . sprintf('%02d', $num) . ": la quantite doit etre un nombre.");
    $qte = (int) $qteStr;
    if ($qte <= 0) fail("Designation N" . sprintf('%02d', $num) . ": la quantite doit etre positive.");

    $includeSeries = isset($d['manual_include_series']);
    if ($includeSeries) {
        $series = array_map('trim', $d['manual_series'] ?? []);
        if (count($series) !== $qte) {
            fail("Designation N" . sprintf('%02d', $num) . ": le nombre de numeros de serie ne correspond pas a la quantite.");
        }
        foreach ($series as $i => $s) {
            if ($s === '') fail("Designation N" . sprintf('%02d', $num) . ": le numero de serie " . ($i + 1) . " est obligatoire.");
        }
    } else {
        $series = ["/"];
    }

    $designations[] = [
        'designation' => $designation,
        'series' => $series,
        'quantite' => (string) $qte,
        'source' => 'manuel',
    ];
}

$filename = generate_pdf_filename($entityType, $entityName, $date);
$decharge_id = create_decharge($lieu, $entityType, $entityName, $filename);

foreach ($designations as $d) {
    if ($d['source'] === 'stock') {
        foreach ($d['series'] as $serial) {
            if ($serial === '/') continue;
            [$ok, $msg] = register_sortie_stock($decharge_id, $d['designation'], $serial);
            if (!$ok) fail("Erreur stock : " . $msg);
        }
    } else {
        foreach ($d['series'] as $serial) {
            register_sortie_manuel($decharge_id, $d['designation'], $serial);
        }
    }
}

$pdf = new DechargePDF('P', 'mm', 'A4');
$pdf->data = [
    'lieu' => $lieu,
    'date' => $date,
    'entity_type' => $entityType,
    'entity_name' => $entityName,
    'include_driver' => $includeDriver,
];
$pdf->SetMargins(10, 45, 10);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

$y = $pdf->drawIntro();
$y = $pdf->drawTableHeader($y);

$i = 0;
foreach ($designations as $d) {
    $i++;
    $y = $pdf->drawTableRow($y, $i, $d['designation'], $d['series'], $d['quantite']);
}

if ($includeDriver) {
    $pdf->drawDriverSection($y, $entityType, $entityName);
}

$filepath = PDF_OUTPUT_DIR . '/' . $filename;
$pdf->Output($filepath, 'F');
$pdf->Output($filename, 'D');
exit;
