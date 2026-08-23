<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list_designations':
            echo json_encode([
                'success' => true,
                'designations' => get_all_designations_names(true),
            ]);
            break;

        case 'available_quantity':
            $designation = trim($_GET['designation'] ?? '');
            $qty = $designation !== '' ? get_available_quantity($designation) : 0;
            echo json_encode(['success' => true, 'quantite' => $qty]);
            break;

        case 'available_serials':
            $designation = trim($_GET['designation'] ?? '');
            $serials = $designation !== '' ? get_available_serials($designation) : [];
            echo json_encode(['success' => true, 'serials' => $serials]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Action inconnue.']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
