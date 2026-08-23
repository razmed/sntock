<?php
require_once __DIR__ . '/db.php';

$type = $_GET['type'] ?? '';
$tmpFile = sys_get_temp_dir() . '/export_' . $type . '_' . uniqid() . '.csv';

switch ($type) {
    case 'entrees':
        export_entrees_csv($tmpFile);
        $downloadName = 'entrees_stock.csv';
        break;
    case 'sorties':
        export_sorties_csv($tmpFile);
        $downloadName = 'sorties_stock.csv';
        break;
    case 'disponibles':
        export_disponibles_csv($tmpFile);
        $downloadName = 'disponibles_stock.csv';
        break;
    default:
        http_response_code(400);
        exit('Type d\'export inconnu.');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($tmpFile));
readfile($tmpFile);
unlink($tmpFile);
exit;
