<?php
require_once __DIR__ . '/db.php';

$id = (int) ($_GET['id'] ?? 0);
$decharge = get_decharge($id);

if (!$decharge || !$decharge['fichier']) {
    http_response_code(404);
    exit('Decharge ou fichier introuvable.');
}

$path = PDF_OUTPUT_DIR . '/' . $decharge['fichier'];
if (!file_exists($path)) {
    http_response_code(404);
    exit('Le fichier PDF de cette decharge n\'existe plus sur le serveur.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($path) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
