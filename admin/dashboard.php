<?php
/**
 * ALESSIA_NIC - Dashboard (Ledger)
 * La protección de sesión DEBE ser lo primero que se ejecuta.
 */
require_once __DIR__ . '/../includes/auth.php';
exigirSesion();

require_once __DIR__ . '/../config/conexion.php';
$pdo = obtenerConexion();

// ---------------------------------------------------------------
// Métricas de negocio: inventario, inversión y utilidad potencial.
// (Los "Pedidos" e "Ingresos" reales requieren una tabla de pedidos
// que no forma parte del alcance inicial solicitado; aquí se dejan
// los cálculos basados en el catálogo de productos como línea base
// del Ledger, listos para conectarse a pedidos en una iteración
// posterior.)
// ---------------------------------------------------------------
try {
    $totales = $pdo->query(
        'SELECT
            COUNT(*)                                   AS total_productos,
            COALESCE(SUM(stock), 0)                    AS total_stock,
            COALESCE(SUM(costo_compra * stock), 0)      AS inversion_total,
            COALESCE(SUM(precio_venta * stock), 0)      AS ingresos_potenciales
         FROM productos
         WHERE activo = 1'
    )->fetch();

    $totalCategorias = (int) $pdo->query('SELECT COUNT(*) AS total FROM categorias')->fetch()['total'];

    $productosRecientes = $pdo->query(
        'SELECT p.id, p.nombre, p.precio_venta, p.costo_compra, p.stock, c.nombre AS categoria
         FROM productos p
         LEFT JOIN categorias c ON c.id = p.categoria_id
         WHERE p.activo = 1
         ORDER BY p.created_at DESC
         LIMIT 6'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('[ALESSIA_NIC][DASHBOARD] ' . $e->getMessage());
    $totales = ['total_productos' => 0, 'total_stock' => 0, 'inversion_total' => 0, 'ingresos_potenciales' => 0];
    $totalCategorias = 0;
    $productosRecientes = [];
}

$inversionTotal   = (float) $totales['inversion_total'];
$ingresosTotal    = (float) $totales['ingresos_potenciales'];
$utilidadTotal    = $ingresosTotal - $inversionTotal;
$utilidadEsPositiva = $utilidadTotal >= 0;

function formatearMoneda(float $valor): string
{
    return '$' . number_format($valor, 2, '.', ',');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Ledger · Alessia Nic</title>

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

        <div class="d-flex align-items-center gap-2">
            <span class="d-none d-md-inline text-muted">
                Hola, <strong><?= htmlspecialchars($_SESSION['admin_username'], ENT_QUOTES, 'UTF-8') ?></strong>
            </span>
            <a href="logout.php" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-box-arrow-right"></i>
                <span class="d-none d-sm-inline ms-1">Salir</span>
            </a>
        </div>
    </div>
</header>

<main class="container py-3">

    <!-- ============ MÉTRICAS PRINCIPALES ============ -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="app-card p-3 h-100">
                <div class="icon-box mb-2"><i class="bi bi-cash-coin"></i></div>
                <small class="text-muted d-block">Ingresos potenciales</small>
                <span class="pedido-ingresos fs-5 fw-bold"><?= formatearMoneda($ingresosTotal) ?></span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="app-card p-3 h-100">
                <div class="icon-box mb-2"><i class="bi bi-wallet2"></i></div>
                <small class="text-muted d-block">Inversión en inventario</small>
                <span class="pedido-inversion fs-5 fw-bold"><?= formatearMoneda($inversionTotal) ?></span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="app-card p-3 h-100">
                <div class="icon-box mb-2"><i class="bi bi-graph-up-arrow"></i></div>
                <small class="text-muted d-block">Utilidad estimada</small>
                <span class="pedido-utilidad fs-5 fw-bold <?= $utilidadEsPositiva ? 'text-success' : 'text-danger' ?>">
                    <?= formatearMoneda($utilidadTotal) ?>
                </span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="app-card p-3 h-100">
                <div class="icon-box mb-2"><i class="bi bi-box-seam"></i></div>
                <small class="text-muted d-block">Piezas en stock</small>
                <span class="fs-5 fw-bold" style="font-family: var(--font-mono);">
                    <?= (int) $totales['total_stock'] ?>
                </span>
            </div>
        </div>
    </div>

    <!-- ============ RESUMEN DE CATÁLOGO ============ -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="highlight-box app-card p-3 h-100 d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-muted d-block">Productos activos</small>
                    <span class="fs-4 fw-bold"><?= (int) $totales['total_productos'] ?></span>
                </div>
                <i class="bi bi-bag-heart fs-1 text-primary opacity-50"></i>
            </div>
        </div>
        <div class="col-md-6">
            <div class="highlight-box app-card p-3 h-100 d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-muted d-block">Categorías</small>
                    <span class="fs-4 fw-bold"><?= $totalCategorias ?></span>
                </div>
                <i class="bi bi-tags fs-1 text-primary opacity-50"></i>
            </div>
        </div>
    </div>

    <!-- ============ PRODUCTOS RECIENTES (estilo pedido/ficha) ============ -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h5 fw-bold mb-0">Últimos productos agregados</h2>
        <a href="productos.php" class="btn btn-outline-primary btn-sm">
            Ver catálogo completo
        </a>
    </div>

    <?php if (empty($productosRecientes)): ?>
        <div class="app-card p-4 text-center text-muted">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
            Todavía no hay productos registrados en el catálogo.
        </div>
    <?php else: ?>
        <div id="pedidosContainer">
            <?php foreach ($productosRecientes as $p):
                $ganancia = (float) $p['precio_venta'] - (float) $p['costo_compra'];
            ?>
            <div class="app-card pedido-card p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="badge pedido-numero text-white mb-1">
                            #<?= str_pad((string) $p['id'], 4, '0', STR_PAD_LEFT) ?>
                        </span>
                        <h3 class="h6 fw-bold mb-0 mt-1"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <small class="text-muted"><?= htmlspecialchars($p['categoria'] ?? 'Sin categoría', ENT_QUOTES, 'UTF-8') ?></small>
                    </div>
                </div>

                <div class="producto-row p-2 row g-2">
                    <div class="col-4">
                        <small class="text-muted d-block">Costo</small>
                        <span class="prod-costo"><?= formatearMoneda((float) $p['costo_compra']) ?></span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Precio</small>
                        <span class="prod-precio"><?= formatearMoneda((float) $p['precio_venta']) ?></span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Ganancia u.</small>
                        <span class="prod-ganancia <?= $ganancia >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= formatearMoneda($ganancia) ?>
                        </span>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-2">
                    <small class="text-muted">Stock: <strong><?= (int) $p['stock'] ?></strong></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<!-- ============ NAV INFERIOR MÓVIL ============ -->
<nav class="mobile-bottom-bar d-flex d-md-none">
    <a href="dashboard.php" class="nav-item active">
        <i class="bi bi-speedometer2 fs-5"></i>
        <small>Inicio</small>
    </a>
    <a href="productos.php" class="nav-item">
        <i class="bi bi-bag fs-5"></i>
        <small>Productos</small>
    </a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
