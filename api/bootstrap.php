<?php
/**
 * Utilidades base del API PHP: respuestas JSON, carga de almacén,
 * validación de estructura y detección de duplicados.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function nsic_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function nsic_read_json_input(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function nsic_ensure_storage(): void
{
    if (!is_dir(STORAGE_DIR)) {
        @mkdir(STORAGE_DIR, 0775, true);
    }
    if (!file_exists(JSON_STORE_FILE) && file_exists(DEMO_JSON_SOURCE)) {
        copy(DEMO_JSON_SOURCE, JSON_STORE_FILE);
    }
}

function nsic_load_store(): array
{
    nsic_ensure_storage();
    $file = file_exists(JSON_STORE_FILE) ? JSON_STORE_FILE : DEMO_JSON_SOURCE;
    if (!file_exists($file)) {
        nsic_json_response(['ok' => false, 'error' => 'Archivo fuente seguridad_mexico_demo.json no encontrado.'], 500);
    }
    $data = json_decode((string) file_get_contents($file), true);
    if (!is_array($data)) {
        nsic_json_response(['ok' => false, 'error' => 'Error al decodificar el dataset JSON.'], 500);
    }
    return $data;
}

function nsic_save_store(array $data): bool
{
    nsic_ensure_storage();
    $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    return file_put_contents(JSON_STORE_FILE, $encoded, LOCK_EX) !== false;
}

function nsic_validate_dataset_structure(array $data): array
{
    $errors = [];
    $requiredTop = ['metadata', 'catalogs', 'states', 'events'];
    foreach ($requiredTop as $key) {
        if (!array_key_exists($key, $data)) {
            $errors[] = "Falta la sección obligatoria '{$key}'.";
        }
    }
    if (isset($data['states']) && (!is_array($data['states']) || count($data['states']) !== 32)) {
        $errors[] = 'La sección states debe contener exactamente las 32 entidades federativas.';
    }
    if (isset($data['events']) && !is_array($data['events'])) {
        $errors[] = 'La sección events debe ser un arreglo de registros.';
    }
    return $errors;
}

function nsic_validate_event(array $event): array
{
    $errors = [];
    if (empty(trim((string) ($event['event_id'] ?? '')))) {
        $errors[] = 'El folio (event_id) es obligatorio.';
    }
    if (empty($event['date']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $event['date'])) {
        $errors[] = 'La fecha debe tener formato YYYY-MM-DD.';
    }
    if (empty($event['state_code']) || strlen((string) $event['state_code']) !== 3) {
        $errors[] = 'La clave de entidad federativa (state_code) es obligatoria.';
    }
    if (empty(trim((string) ($event['institution'] ?? '')))) {
        $errors[] = 'La institución responsable es obligatoria.';
    }
    if (empty(trim((string) ($event['operation_type'] ?? '')))) {
        $errors[] = 'El tipo de operativo es obligatorio.';
    }

    $allowedUnits = ['piezas', 'unidades', 'kg', 'g', 'litros', 'MXN', 'cartuchos', 'inmuebles'];
    if (!empty($event['seizures']) && is_array($event['seizures'])) {
        foreach ($event['seizures'] as $idx => $s) {
            $qty = $s['quantity'] ?? null;
            $unit = $s['unit'] ?? '';
            if (!is_numeric($qty) || (float) $qty < 0) {
                $errors[] = "Aseguramiento #" . ($idx + 1) . ": la cantidad debe ser un número positivo.";
            }
            if (!in_array($unit, $allowedUnits, true)) {
                $errors[] = "Aseguramiento #" . ($idx + 1) . ": unidad '{$unit}' no permitida.";
            }
        }
    }

    return $errors;
}
