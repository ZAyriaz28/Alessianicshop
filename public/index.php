<?php
/**
 * ALESSIA_NIC - Tienda pública
 * Muestra el catálogo real desde la base de datos y cada producto
 * tiene un botón "Comprar" que en realidad abre un chat de WhatsApp
 * con el mensaje ya redactado (número de WhatsApp configurable abajo).
 */
require_once __DIR__ . '/../config/conexion.php';
$pdo = obtenerConexion();

// -----------------------------------------------------------------
// ¡IMPORTANTE! Reemplaza este número por el WhatsApp real de la
// tienda, en formato internacional SIN "+", espacios ni guiones.
// Ejemplo Nicaragua: código de país 505 + el número de 8 dígitos.
// -----------------------------------------------------------------
define('WHATSAPP_NUMERO', '50581194179');

$categoriaFiltro = $_GET['categoria'] ?? '';

try {
    $categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre ASC')->fetchAll();

    $sql = 'SELECT p.id, p.nombre, p.precio_venta, p.stock, p.imagen_url, p.categoria_id, c.nombre AS categoria
            FROM productos p
            LEFT JOIN categorias c ON c.id = p.categoria_id
            WHERE p.activo = 1 AND p.stock > 0';
    $params = [];

    if ($categoriaFiltro !== '' && ctype_digit($categoriaFiltro)) {
        $sql .= ' AND p.categoria_id = :categoria_id';
        $params['categoria_id'] = (int) $categoriaFiltro;
    }

    $sql .= ' ORDER BY p.created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[ALESSIA_NIC][TIENDA] ' . $e->getMessage());
    $categorias = [];
    $productos = [];
}

function formatearMoneda(float $valor): string
{
    return '$' . number_format($valor, 2, '.', ',');
}

/**
 * Construye el link de WhatsApp con el mensaje ya redactado
 * mencionando el producto, listo para que el cliente solo dé "Enviar".
 */
function enlaceWhatsApp(string $nombreProducto, float $precio): string
{
    $mensaje = "Hola, me interesa este producto de Alessia Nic: \"{$nombreProducto}\" ("
        . formatearMoneda($precio) . "). ¿Está disponible?";
    return 'https://wa.me/' . WHATSAPP_NUMERO . '?text=' . rawurlencode($mensaje);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Alessia Nic · Boutique en línea</title>
<meta name="description" content="Ropa y accesorios de mujer con identidad propia — Alessia Nic.">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,600;1,600&family=Manrope:wght@400;600;700;800&family=Space+Mono:wght@700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="store-header py-3">
    <div class="container d-flex align-items-center justify-content-between">
        <span class="brand-mark">Alessia Nic</span>
        <nav class="d-none d-md-flex gap-4 fw-semibold">
            <a href="#catalogo" class="text-decoration-none text-dark">Catálogo</a>
            <a href="#" class="text-decoration-none text-dark">Nosotros</a>
            <a href="#" class="text-decoration-none text-dark">Contacto</a>
        </nav>
        <a href="https://wa.me/<?= WHATSAPP_NUMERO ?>" target="_blank" rel="noopener" class="btn btn-tienda-outline btn-sm">
            <i class="bi bi-whatsapp"></i>
            <span class="d-none d-sm-inline ms-1">Escríbenos</span>
        </a>
    </div>
</header>

<main class="container py-4">

    <!-- ============ HERO ============ -->
    <section class="hero-banner p-4 p-md-5 mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-6 mb-2">Piezas con carácter, hechas para durar</h1>
                <p class="mb-3 opacity-75">Descubre la nueva colección de vestidos, blusas y accesorios de Alessia Nic.</p>
                <a href="#catalogo" class="btn btn-light fw-semibold">Ver colección</a>
            </div>
        </div>
    </section>

    <!-- ============ FILTROS DE CATEGORÍA ============ -->
    <div id="catalogo" class="d-flex gap-2 overflow-auto pb-2 mb-4" style="scrollbar-width: none;">
        <a href="index.php" class="chip-categoria <?= $categoriaFiltro === '' ? 'active' : '' ?>">Todas</a>
        <?php foreach ($categorias as $cat): ?>
            <a href="index.php?categoria=<?= $cat['id'] ?>"
               class="chip-categoria <?= (string) $categoriaFiltro === (string) $cat['id'] ? 'active' : '' ?>">
                <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- ============ GRID DE PRODUCTOS ============ -->
    <?php if (empty($productos)): ?>
        <div class="app-card p-4 text-center text-muted" style="background:#fff; border-radius: var(--radius-lg);">
            <i class="bi bi-bag-x fs-2 d-block mb-2"></i>
            Por ahora no hay productos disponibles en esta categoría.
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($productos as $producto): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="producto-card">
                    <div class="producto-imagen position-relative">
                        <?php if (!empty($producto['imagen_url'])): ?>
                            <img src="<?= htmlspecialchars($producto['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                 style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <i class="bi bi-image"></i>
                        <?php endif; ?>
                    </div>
                    <div class="p-3">
                        <h3 class="h6 fw-bold mb-1"><?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <small class="text-muted d-block mb-2"><?= htmlspecialchars($producto['categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="producto-precio"><?= formatearMoneda((float) $producto['precio_venta']) ?></span>
                            <a href="<?= enlaceWhatsApp($producto['nombre'], (float) $producto['precio_venta']) ?>"
                               target="_blank" rel="noopener"
                               class="btn btn-tienda-primary btn-sm"
                               aria-label="Comprar por WhatsApp">
                                <i class="bi bi-whatsapp"></i> Comprar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<footer class="store-footer py-4 mt-5">
    <div class="container text-center">
        <span class="brand-mark d-block mb-2">Alessia Nic</span>
        <small>&copy; <?= date('Y') ?> Alessia Nic. Todos los derechos reservados.</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
