<?php
/**
 * Endpoint de Dataset:
 * GET  api/dataset.php              -> Retorna el dataset activo + modo de persistencia
 * POST api/dataset.php?action=import -> Valida e importa un archivo JSON (merge o replace) con detección de duplicados
 * POST api/dataset.php?action=reset  -> Restaura seguridad_mexico_demo.json original
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';
$pdo = nsic_get_pdo();
$persistenceMode = $pdo ? 'MySQL + JSON' : 'PHP JSON Store (DEMO)';

if ($method === 'GET') {
    $data = nsic_load_store();
    nsic_json_response([
        'ok' => true,
        'persistence' => $persistenceMode,
        'updated_at' => date('c'),
        'dataset' => $data,
    ]);
}

if ($method === 'POST' && $action === 'reset') {
    if (file_exists(DEMO_JSON_SOURCE)) {
        nsic_ensure_storage();
        copy(DEMO_JSON_SOURCE, JSON_STORE_FILE);
    }
    $data = nsic_load_store();
    nsic_json_response([
        'ok' => true,
        'message' => 'Dataset DEMO restaurado al estado original.',
        'persistence' => $persistenceMode,
        'dataset' => $data,
    ]);
}

if ($method === 'POST' && $action === 'import') {
    $body = nsic_read_json_input();
    $mode = $body['mode'] ?? 'merge';
    $incoming = $body['dataset'] ?? $body;

    if (!is_array($incoming)) {
        nsic_json_response(['ok' => false, 'error' => 'Payload JSON inválido.'], 400);
    }

    $errors = nsic_validate_dataset_structure($incoming);
    if (!empty($errors)) {
        nsic_json_response(['ok' => false, 'errors' => $errors], 422);
    }

    $current = nsic_load_store();
    $duplicates = [];
    $added = 0;

    if ($mode === 'replace') {
        $incoming['metadata']['is_real_data'] = false;
        $incoming['metadata']['classification'] = 'DATOS FICTICIOS PARA DEMOSTRACIÓN';
        nsic_save_store($incoming);
        nsic_json_response([
            'ok' => true,
            'mode' => 'replace',
            'added_events' => count($incoming['events'] ?? []),
            'duplicates' => [],
            'dataset' => $incoming,
        ]);
    }

    // Modo merge con detección estricta de duplicados por event_id
    $existingIds = [];
    foreach ($current['events'] as $ev) {
        if (!empty($ev['event_id'])) {
            $existingIds[$ev['event_id']] = true;
        }
    }

    foreach ($incoming['events'] ?? [] as $ev) {
        $eid = $ev['event_id'] ?? '';
        if (!$eid) {
            continue;
        }
        if (isset($existingIds[$eid])) {
            $duplicates[] = $eid;
        } else {
            $ev['is_user_created'] = true;
            $current['events'][] = $ev;
            $existingIds[$eid] = true;
            $added++;
        }
    }

    nsic_save_store($current);
    nsic_json_response([
        'ok' => true,
        'mode' => 'merge',
        'added_events' => $added,
        'duplicates' => $duplicates,
        'dataset' => $current,
    ]);
}

nsic_json_response(['ok' => false, 'error' => 'Método o acción no soportada.'], 405);
