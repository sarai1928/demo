<?php
/**
 * Configuración de conexión MySQL y capa de persistencia DEMO.
 * NATIONAL SECURITY INTELLIGENCE CENTER - MÉXICO (DEMO)
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('DEMO_JSON_SOURCE', APP_ROOT . DIRECTORY_SEPARATOR . 'seguridad_mexico_demo.json');
define('STORAGE_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
define('JSON_STORE_FILE', STORAGE_DIR . DIRECTORY_SEPARATOR . 'demo_store.json');

// Parámetros MySQL (pueden sobrescribirse mediante variables de entorno)
define('DB_HOST', getenv('NSIC_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('NSIC_DB_PORT') ?: '3306');
define('DB_NAME', getenv('NSIC_DB_NAME') ?: 'nsic_mexico_demo');
define('DB_USER', getenv('NSIC_DB_USER') ?: 'root');
define('DB_PASS', getenv('NSIC_DB_PASS') ?: '');

/**
 * Devuelve una conexión PDO a MySQL si está disponible y configurada;
 * de lo contrario retorna null y el API opera automáticamente sobre storage/demo_store.json.
 */
function nsic_get_pdo(): ?PDO
{
    static $checked = false;
    static $pdo = null;

    if ($checked) {
        return $pdo;
    }
    $checked = true;

    if (!class_exists('PDO') || !in_array('mysql', PDO::getAvailableDrivers(), true)) {
        return null;
    }

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 2,
        ]);
        return $pdo;
    } catch (Throwable $e) {
        return null;
    }
}
