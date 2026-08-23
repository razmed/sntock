<?php
/**
 * config.php - Configuration generale de l'application Decharge SNTP (PHP)
 * Aucune dependance externe requise : le generateur PDF est ecrit en PHP pur.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Africa/Algiers');

define('DB_PATH', __DIR__ . '/stock_sntp.db');

define('PDF_OUTPUT_DIR', __DIR__ . '/decharges_pdf');
if (!is_dir(PDF_OUTPUT_DIR)) {
    mkdir(PDF_OUTPUT_DIR, 0775, true);
}

// Utilisez des fichiers .jpg (format d'origine de vos images) :
// assets/sntp_logo.jpg et assets/ISO.jpg
define('ASSETS_DIR', __DIR__ . '/assets');
if (!is_dir(ASSETS_DIR)) {
    mkdir(ASSETS_DIR, 0775, true);
}

if (!isset($_SESSION)) {
    session_start();
}
