<?php
/**
 * Endpoint de Exportación (CSV / Excel XLS / JSON).
 * Uso: api/export.php?format=csv|excel|json&scope=events|states
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$format = strtolower($_GET['format'] ?? 'csv');
$scope = strtolower($_GET['scope'] ?? 'events');
$store = nsic_load_store();

$rows = [];
if ($scope === 'states') {
    $headers = ['Clave', 'Entidad Federativa', 'Operativos', 'Detenciones', 'Armas (pzas)', 'Vehículos (unid)', 'Drogas (kg)', 'Hidrocarburos (L)', 'Inmuebles', 'Personas Rescatadas', 'Clasificación'];
    foreach ($store['states'] as $s) {
        $rows[] = [
            $s['state_code'], $s['state'], $s['operations'], $s['detentions'],
            $s['firearms_seized'], $s['vehicles_seized'], $s['narcotics_kg'],
            $s['fuel_liters_seized'], $s['property_seizures'], $s['rescued_people'],
            'DEMO - DATOS FICTICIOS'
        ];
    }
} else {
    $headers = ['Folio', 'Fecha', 'Clave Estado', 'Entidad', 'Municipio', 'Institución', 'Tipo Operativo', 'Estatus', 'Detenidos', 'Objetivos Prioritarios', 'Rescatados', 'Aseguramientos', 'Clasificación'];
    foreach ($store['events'] as $e) {
        $seizureText = implode('; ', array_map(
            static fn($z) => ($z['label'] ?? $z['category']) . ': ' . $z['quantity'] . ' ' . $z['unit'],
            $e['seizures'] ?? []
        ));
        $rows[] = [
            $e['event_id'], $e['date'], $e['state_code'], $e['state'], $e['municipality'],
            $e['institution'], $e['operation_type'], $e['status'], $e['detentions'],
            $e['priority_targets'], $e['rescued_people'], $seizureText,
            'DEMO - DATOS FICTICIOS'
        ];
    }
}

$filename = "nsic_mexico_demo_{$scope}_" . date('Ymd_His');

if ($format === 'json') {
    header('Content-Disposition: attachment; filename="' . $filename . '.json"');
    echo json_encode($store, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    echo "\xEF\xBB\xBF";
    echo "<table border='1'><thead><tr>";
    foreach ($headers as $h) {
        echo '<th style="background:#0f172a;color:#38bdf8;">' . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . '</th>';
    }
    echo "</tr></thead><tbody>";
    foreach ($rows as $r) {
        echo "<tr>";
        foreach ($r as $cell) {
            echo '<td>' . htmlspecialchars((string) $cell, ENT_QUOTES, 'UTF-8') . '</td>';
        }
        echo "</tr>";
    }
    echo "</tbody></table>";
    exit;
}

// Default: CSV UTF-8 con BOM
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, $headers);
foreach ($rows as $r) {
    fputcsv($out, $r);
}
fclose($out);
exit;
