<?php
/**
 * ALESSIA_NIC - Conexión PDO
 * -------------------------------------------------------------
 * Este archivo vive FUERA de /public y /admin, por lo tanto no es
 * accesible directamente desde el navegador si el DocumentRoot del
 * servidor apunta a /public (recomendado) o si el .htaccess raíz
 * bloquea el acceso a /config (ver nota al final del archivo).
 * -------------------------------------------------------------
 */

// Evita que PHP filtre detalles del entorno en producción.
// Cambia 'display_errors' a 0 cuando el sitio esté en vivo.
ini_set('display_errors', '1');
error_reporting(E_ALL);

// ---------------------------------------------------------------
// Credenciales de la base de datos
// En producción, mueve estos valores a variables de entorno
// (getenv()) en lugar de dejarlos escritos en el código.
// ---------------------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'alessia_nic');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Devuelve una instancia PDO única (patrón singleton simple)
 * usando conexiones persistentes desactivadas por seguridad y
 * excepciones activadas para el manejo de errores.
 */
function obtenerConexion(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        return $pdo;
    } catch (PDOException $e) {
        // No exponemos el mensaje real de la excepción al usuario final.
        error_log('[ALESSIA_NIC][DB] ' . $e->getMessage());
        http_response_code(500);
        die('No fue posible conectar con la base de datos. Intenta más tarde.');
    }
}

/*
 * -------------------------------------------------------------
 * NOTA DE DESPLIEGUE (Apache):
 * Si por alguna razón /config queda dentro del document root,
 * coloca este .htaccess en /config/.htaccess para bloquear el
 * acceso HTTP directo a todos sus archivos:
 *
 *   Require all denied
 *
 * Lo ideal, sin embargo, es que el DocumentRoot del vhost apunte
 * directamente a /alessia_nic/public, dejando /config, /includes
 * y /admin fuera del alcance web excepto por el enrutador PHP.
 * -------------------------------------------------------------
 */
