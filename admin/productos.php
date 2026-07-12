<?php
/**
 * ALESSIA_NIC - Catálogo de productos (Ledger) - CRUD completo
 */
require_once __DIR__ . '/../includes/auth.php';
exigirSesion();

require_once __DIR__ . '/../config/conexion.php';
$pdo = obtenerConexion();

try {
    $productos = $pdo->query(
        'SELECT p.id, p.nombre, p.precio_venta, p.costo_compra, p.stock, p.imagen_url, c.nombre AS categoria
         FROM productos p
         LEFT JOIN categorias c ON c.id = p.categoria_id
         WHERE p.activo = 1
         ORDER BY p.created_at DESC'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('[ALESSIA_NIC][PRODUCTOS] ' . $e->getMessage());
    $productos = [];
}

function formatearMoneda(float $valor): string
{
    return '$' . number_format($valor, 2, '.', ',');
}

$mensaje = $_GET['msg'] ?? '';
$mensajesTexto = [
    'guardado'      => ['tipo' => 'success', 'texto' => 'Producto guardado correctamente.'],
    'eliminado'     => ['tipo' => 'success', 'texto' => 'Producto eliminado del catálogo.'],
    'no_encontrado' => ['tipo' => 'danger',  'texto' => 'Ese producto no existe.'],
    'error'         => ['tipo' => 'danger',  'texto' => 'Ocurrió un problema. Intenta de nuevo.'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Productos · Alessia Nic Ledger</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,600;1,600&family=Manrope:wght@400;600;700;800&family=Space+Mono:wght@700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="admin-bg">

<header class="app-header py-3">
    <div class="container d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <div class="logo-circle bg-dark">
                <i class="bi bi-gem text-white fs-5"></i>
            </div>
            <div>
                <h1 class="cursive-brand mb-0" style="font-size:1.4rem !important;">Alessia Nic</h1>
                <small class="text-muted">Ledger</small>
            </div>
        </div>
        <a href="logout.php" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-box-arrow-right"></i>
            <span class="d-none d-sm-inline ms-1">Salir</span>
        </a>
    </div>
</header>

<main class="container py-3">
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <h2 class="h5 fw-bold mb-0">Catálogo de productos</h2>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
            <a href="producto_form.php" class="btn btn-app-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Nuevo producto
            </a>
        </div>
    </div>

    <?php if ($mensaje && isset($mensajesTexto[$mensaje])): ?>
        <div class="alert alert-<?= $mensajesTexto[$mensaje]['tipo'] ?>" style="border-radius: var(--radius-md);">
            <?= htmlspecialchars($mensajesTexto[$mensaje]['texto'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (empty($productos)): ?>
        <div class="app-card p-4 text-center text-muted">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
            No hay productos registrados todavía.
            <a href="producto_form.php" class="d-block mt-2 fw-semibold">Agrega el primero</a>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($productos as $p):
                $ganancia = (float) $p['precio_venta'] - (float) $p['costo_compra'];
            ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="app-card p-3 h-100 d-flex flex-column">
                    <?php if (!empty($p['imagen_url'])): ?>
                        <img src="../public/<?= htmlspecialchars($p['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                             class="mb-2 w-100" style="height: 120px; object-fit: cover; border-radius: var(--radius-md);">
                    <?php else: ?>
                        <div class="mb-2 d-flex align-items-center justify-content-center"
                             style="height: 120px; background: var(--color-blush); border-radius: var(--radius-md); color: var(--color-berry);">
                            <i class="bi bi-image fs-2"></i>
                        </div>
                    <?php endif; ?>

                    <h3 class="h6 fw-bold mb-1"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <small class="text-muted d-block mb-2"><?= htmlspecialchars($p['categoria'] ?? 'Sin categoría', ENT_QUOTES, 'UTF-8') ?></small>

                    <div class="d-flex justify-content-between mb-1">
                        <span class="prod-precio fw-bold"><?= formatearMoneda((float) $p['precio_venta']) ?></span>
                        <span class="pedido-utilidad small <?= $ganancia >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= formatearMoneda($ganancia) ?> u.
                        </span>
                    </div>
                    <small class="text-muted d-block mb-3">Stock: <?= (int) $p['stock'] ?></small>

                    <div class="mt-auto d-flex gap-2">
                        <a href="producto_form.php?id=<?= $p['id'] ?>" class="btn btn-outline-primary btn-sm flex-fill">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        <form method="POST" action="producto_eliminar.php" class="flex-fill"
                              onsubmit="return confirm('¿Eliminar este producto del catálogo?');">
                            <?= campoCSRF() ?>
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<nav class="mobile-bottom-bar d-flex d-md-none">
    <a href="dashboard.php" class="nav-item">
        <i class="bi bi-speedometer2 fs-5"></i>
        <small>Inicio</small>
    </a>
    <a href="productos.php" class="nav-item active">
        <i class="bi bi-bag fs-5"></i>
        <small>Productos</small>
    </a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
