<?php
/**
 * API Endpoint: Active Scripts
 * 
 * Devuelve la lista de scripts que deben cargarse para una tienda específica
 * basado en los playbooks activos.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/Database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

$store_id = $_GET['store_id'] ?? null;

if (!$store_id) {
    http_response_code(400);
    echo json_encode(['error' => 'store_id required']);
    exit;
}

try {
    $db = new Database();

    // Verificar que la tienda existe
    $store = $db->getStoreToken($store_id);
    if (!$store) {
        http_response_code(404);
        echo json_encode(['error' => 'Store not found']);
        exit;
    }

    // Obtener playbooks activos
    $playbooks = $db->getStorePlaybooks($store_id);

    $scripts = [];

    // Construcción de base URL
    $base_url = 'https://nonincriminatory-untraveled-abraham.ngrok-free.dev';
    // IMPORTANTE: Cuando cambies de sesión de ngrok, actualizá esta URL

    foreach ($playbooks as $playbook) {
        // Solo incluir playbooks activos
        if (!$playbook['is_active']) {
            continue;
        }

        // Mapear nombre de playbook a URL de script
        $scriptMap = [
            'free-shipping' => [
                'src' => "{$base_url}/free-shipping-snippet.php?store_id={$store_id}",
                'name' => 'Free Shipping Bar',
                'playbook' => 'free-shipping'
            ],
            'trust-checklist' => [
                'src' => "{$base_url}/trust-checklist-snippet.php?store_id={$store_id}",
                'name' => 'Trust Checklist Badge',
                'playbook' => 'trust-checklist'
            ]
            // Agregar más playbooks aquí según se desarrollen
        ];

        $playbook_name = $playbook['playbook_name'];

        if (isset($scriptMap[$playbook_name])) {
            $scripts[] = $scriptMap[$playbook_name];
        }
    }

    // Devolver scripts
    echo json_encode($scripts);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error', 'message' => $e->getMessage()]);
}
