<?php
/**
 * ALESSIA_NIC - Creación del primer usuario administrador
 * -------------------------------------------------------------
 * USO:
 *   php config/crear_admin.php usuario contraseña "Nombre Completo"
 *
 * Ejemplo:
 *   php config/crear_admin.php admin "Un#Password_Seguro123" "Alessia"
 *
 * IMPORTANTE:
 * - Ejecuta este archivo SOLO por línea de comandos (CLI), nunca
 *   lo dejes accesible por navegador. Bórralo o muévelo fuera del
 *   proyecto una vez creado el primer usuario.
 * - Genera el hash con password_hash() (bcrypt), el mismo algoritmo
 *   que valida admin/index.php mediante password_verify().
 * -------------------------------------------------------------
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('Este script solo puede ejecutarse desde la línea de comandos.');
}

require_once __DIR__ . '/conexion.php';

$username = $argv[1] ?? null;
$password = $argv[2] ?? null;
$nombre   = $argv[3] ?? null;

if (!$username || !$password) {
    echo "Uso: php crear_admin.php <usuario> <contraseña> [\"Nombre Completo\"]\n";
    exit(1);
}

if (strlen($password) < 8) {
    echo "La contraseña debe tener al menos 8 caracteres.\n";
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT);

try {
    $pdo = obtenerConexion();
    $stmt = $pdo->prepare(
        'INSERT INTO usuarios_admin (username, password_hash, nombre_completo, activo)
         VALUES (:username, :hash, :nombre, 1)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), activo = 1'
    );
    $stmt->execute([
        'username' => $username,
        'hash'     => $hash,
        'nombre'   => $nombre,
    ]);

    echo "Usuario '{$username}' creado/actualizado correctamente.\n";
} catch (PDOException $e) {
    echo 'Error al crear el usuario: ' . $e->getMessage() . "\n";
    exit(1);
}
