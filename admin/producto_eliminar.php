<?php
/**
 * ALESSIA_NIC - Eliminar producto (soft delete)
 * Solo acepta POST + token CSRF válido, nunca un link GET directo.
 */
require_once __DIR__ . '/../includes/auth.php';
exigirSesion();

require_once __DIR__ . '/../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCSRF($_POST['csrf_token'] ?? '')) {
    header('Location: productos.php?msg=error');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0) {
    try {
        $pdo = obtenerConexion();
        // Soft delete: se marca inactivo en lugar de borrar la fila,
        // así se conserva el historial para el Ledger.
        $stmt = $pdo->prepare('UPDATE productos SET activo = 0 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    } catch (PDOException $e) {
        error_log('[ALESSIA_NIC][PRODUCTO_ELIMINAR] ' . $e->getMessage());
        header('Location: productos.php?msg=error');
        exit;
    }
}

header('Location: productos.php?msg=eliminado');
exit;
