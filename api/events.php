<?php
/**
 * Endpoint CRUD de Eventos / Operativos:
 * GET    api/events.php               -> Lista todos los eventos
 * POST   api/events.php               -> Crea un nuevo evento (valida folio único y unidades)
 * PUT    api/events.php               -> Actualiza un evento existente
 * PATCH  api/events.php               -> Cambia estatus de validación (borrador, pendiente_revision, validado, publicado, rechazado, rectificado)
 * DELETE api/events.php?event_id=...  -> Elimina un evento registrado por el usuario
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$store = nsic_load_store();

if ($method === 'GET') {
    nsic_json_response([
        'ok' => true,
        'count' => count($store['events'] ?? []),
        'events' => $store['events'] ?? [],
    ]);
}

if ($method === 'POST') {
    $event = nsic_read_json_input();
    $errors = nsic_validate_event($event);
    if (!empty($errors)) {
        nsic_json_response(['ok' => false, 'errors' => $errors], 422);
    }

    foreach ($store['events'] as $existing) {
        if (($existing['event_id'] ?? '') === $event['event_id']) {
            nsic_json_response(['ok' => false, 'errors' => ["El folio '{$event['event_id']}' ya existe (duplicado detectado)."]], 409);
        }
    }

    $event['is_user_created'] = true;
    $event['sensitivity'] = $event['sensitivity'] ?? 'agregado_demo';
    $event['source'] = $event['source'] ?: 'Registro DEMO capturado en plataforma';
    $event['status'] = $event['status'] ?? 'borrador';
    $event['created_at'] = date('c');

    array_unshift($store['events'], $event);
    nsic_save_store($store);

    nsic_json_response([
        'ok' => true,
        'message' => 'Evento registrado correctamente.',
        'event' => $event,
    ], 201);
}

if ($method === 'PUT') {
    $event = nsic_read_json_input();
    $errors = nsic_validate_event($event);
    if (!empty($errors)) {
        nsic_json_response(['ok' => false, 'errors' => $errors], 422);
    }

    $found = false;
    foreach ($store['events'] as &$existing) {
        if (($existing['event_id'] ?? '') === $event['event_id']) {
            $existing = array_merge($existing, $event, ['updated_at' => date('c')]);
            $found = true;
            break;
        }
    }
    unset($existing);

    if (!$found) {
        nsic_json_response(['ok' => false, 'error' => 'Evento no encontrado.'], 404);
    }

    nsic_save_store($store);
    nsic_json_response(['ok' => true, 'message' => 'Evento actualizado.', 'event' => $event]);
}

if ($method === 'PATCH') {
    $body = nsic_read_json_input();
    $eventId = $body['event_id'] ?? '';
    $newStatus = $body['status'] ?? '';
    $allowed = ['borrador', 'pendiente_revision', 'validado', 'rechazado', 'publicado', 'rectificado'];

    if (!$eventId || !in_array($newStatus, $allowed, true)) {
        nsic_json_response(['ok' => false, 'error' => 'Folio o estatus inválido.'], 422);
    }

    $updatedEvent = null;
    foreach ($store['events'] as &$existing) {
        if (($existing['event_id'] ?? '') === $eventId) {
            $existing['status'] = $newStatus;
            $existing['updated_at'] = date('c');
            $updatedEvent = $existing;
            break;
        }
    }
    unset($existing);

    if (!$updatedEvent) {
        nsic_json_response(['ok' => false, 'error' => 'Evento no encontrado.'], 404);
    }

    nsic_save_store($store);
    nsic_json_response(['ok' => true, 'message' => "Estatus actualizado a {$newStatus}.", 'event' => $updatedEvent]);
}

if ($method === 'DELETE') {
    $eventId = $_GET['event_id'] ?? '';
    $before = count($store['events']);
    $store['events'] = array_values(array_filter(
        $store['events'],
        static fn(array $e): bool => ($e['event_id'] ?? '') !== $eventId
    ));

    if (count($store['events']) === $before) {
        nsic_json_response(['ok' => false, 'error' => 'Evento no encontrado.'], 404);
    }

    nsic_save_store($store);
    nsic_json_response(['ok' => true, 'message' => 'Evento eliminado.']);
}

nsic_json_response(['ok' => false, 'error' => 'Método no permitido.'], 405);
