<?php
/**
 * ALESSIA_NIC - Alta / edición de producto (Ledger)
 */
require_once __DIR__ . '/../includes/auth.php';
exigirSesion();

require_once __DIR__ . '/../config/conexion.php';
$pdo = obtenerConexion();

$esEdicion = isset($_GET['id']) && ctype_digit((string) $_GET['id']);
$productoId = $esEdicion ? (int) $_GET['id'] : null;

$producto = [
    'id' => null,
    'nombre' => '',
    'descripcion' => '',
    'categoria_id' => '',
    'precio_venta' => '',
    'costo_compra' => '',
    'stock' => '',
    'imagen_url' => '',
];
$errores = [];

// Carpeta física donde se guardan las imágenes (dentro de /public para que
// la tienda pueda mostrarlas directamente por HTTP).
define('CARPETA_IMAGENES_FISICA', __DIR__ . '/../public/assets/img/');
define('CARPETA_IMAGENES_RELATIVA', 'assets/img/'); // como se guarda en la BD

try {
    $categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre ASC')->fetchAll();
} catch (PDOException $e) {
    error_log('[ALESSIA_NIC][PRODUCTO_FORM] ' . $e->getMessage());
    $categorias = [];
}

// Cargar datos existentes si es edición
if ($esEdicion) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM productos WHERE id = :id AND activo = 1 LIMIT 1');
        $stmt->execute(['id' => $productoId]);
        $encontrado = $stmt->fetch();
        if ($encontrado) {
            $producto = $encontrado;
        } else {
            header('Location: productos.php?msg=no_encontrado');
            exit;
        }
    } catch (PDOException $e) {
        error_log('[ALESSIA_NIC][PRODUCTO_FORM] ' . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarCSRF($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $categoriaId = $_POST['categoria_id'] !== '' ? (int) $_POST['categoria_id'] : null;
    $precioVenta = $_POST['precio_venta'] ?? '';
    $costoCompra = $_POST['costo_compra'] ?? '';
    $stock = $_POST['stock'] ?? '';
    $imagenUrlActual = trim($_POST['imagen_url_actual'] ?? '');

    // Repoblar el formulario en caso de error, con lo que el usuario escribió
    $producto = array_merge($producto, [
        'id' => $productoId,
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'categoria_id' => $categoriaId,
        'precio_venta' => $precioVenta,
        'costo_compra' => $costoCompra,
        'stock' => $stock,
        'imagen_url' => $imagenUrlActual,
    ]);

    if ($nombre === '' || mb_strlen($nombre) > 150) {
        $errores[] = 'El nombre es obligatorio (máximo 150 caracteres).';
    }
    if (!is_numeric($precioVenta) || (float) $precioVenta < 0) {
        $errores[] = 'El precio de venta debe ser un número igual o mayor a 0.';
    }
    if (!is_numeric($costoCompra) || (float) $costoCompra < 0) {
        $errores[] = 'El costo de compra debe ser un número igual o mayor a 0.';
    }
    if (!ctype_digit((string) $stock) && $stock !== '0') {
        $errores[] = 'El stock debe ser un número entero igual o mayor a 0.';
    }

    // ---- Manejo de imagen (opcional) ----
    $rutaImagenFinal = $imagenUrlActual;
    if (!empty($_FILES['imagen']['name'])) {
        $archivo = $_FILES['imagen'];
        $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $tamanoMaximoBytes = 4 * 1024 * 1024; // 4 MB

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            $errores[] = 'Ocurrió un error al subir la imagen. Intenta de nuevo.';
        } elseif (!in_array($extension, $extensionesPermitidas, true)) {
            $errores[] = 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.';
        } elseif ($archivo['size'] > $tamanoMaximoBytes) {
            $errores[] = 'La imagen no debe superar 4 MB.';
        } else {
            $infoImagen = @getimagesize($archivo['tmp_name']);
            if ($infoImagen === false) {
                $errores[] = 'El archivo subido no es una imagen válida.';
            } else {
                if (!is_dir(CARPETA_IMAGENES_FISICA)) {
                    mkdir(CARPETA_IMAGENES_FISICA, 0755, true);
                }
                $nombreArchivo = 'prod_' . bin2hex(random_bytes(8)) . '.' . $extension;
                $destino = CARPETA_IMAGENES_FISICA . $nombreArchivo;

                if (move_uploaded_file($archivo['tmp_name'], $destino)) {
                    $rutaImagenFinal = CARPETA_IMAGENES_RELATIVA . $nombreArchivo;
                } else {
                    $errores[] = 'No se pudo guardar la imagen en el servidor.';
                }
            }
        }
    }

    if (empty($errores)) {
        try {
            if ($esEdicion) {
                $stmt = $pdo->prepare(
                    'UPDATE productos SET
                        nombre = :nombre,
                        descripcion = :descripcion,
                        categoria_id = :categoria_id,
                        precio_venta = :precio_venta,
                        costo_compra = :costo_compra,
                        stock = :stock,
                        imagen_url = :imagen_url
                     WHERE id = :id'
                );
                $stmt->execute([
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'categoria_id' => $categoriaId,
                    'precio_venta' => $precioVenta,
                    'costo_compra' => $costoCompra,
                    'stock' => (int) $stock,
                    'imagen_url' => $rutaImagenFinal ?: null,
                    'id' => $productoId,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO productos
                        (categoria_id, nombre, descripcion, precio_venta, costo_compra, stock, imagen_url, activo)
                     VALUES
                        (:categoria_id, :nombre, :descripcion, :precio_venta, :costo_compra, :stock, :imagen_url, 1)'
                );
                $stmt->execute([
                    'categoria_id' => $categoriaId,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'precio_venta' => $precioVenta,
                    'costo_compra' => $costoCompra,
                    'stock' => (int) $stock,
                    'imagen_url' => $rutaImagenFinal ?: null,
                ]);
            }

            header('Location: productos.php?msg=guardado');
            exit;
        } catch (PDOException $e) {
            error_log('[ALESSIA_NIC][PRODUCTO_FORM] ' . $e->getMessage());
            $errores[] = 'Ocurrió un problema al guardar el producto. Intenta de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $esEdicion ? 'Editar producto' : 'Nuevo producto' ?> · Alessia Nic Ledger</title>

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

<main class="container py-3" style="max-width: 700px;">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h5 fw-bold mb-0">
            <?= $esEdicion ? 'Editar producto' : 'Nuevo producto' ?>
        </h2>
        <a href="productos.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger" style="border-radius: var(--radius-md);">
            <ul class="mb-0 ps-3">
                <?php foreach ($errores as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="app-card p-3 p-md-4">
        <form method="POST" enctype="multipart/form-data" novalidate>
            <?= campoCSRF() ?>
            <input type="hidden" name="imagen_url_actual" value="<?= htmlspecialchars($producto['imagen_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold">Nombre del producto</label>
                <div class="app-input-group d-flex align-items-center px-2">
                    <input type="text" class="form-control" name="nombre" required maxlength="150"
                           value="<?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea class="form-control" name="descripcion" rows="3"><?= htmlspecialchars($producto['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Categoría</label>
                <select class="form-select" name="categoria_id">
                    <option value="">Sin categoría</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (string) $producto['categoria_id'] === (string) $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-4">
                    <label class="form-label fw-semibold">Costo</label>
                    <div class="app-input-group d-flex align-items-center px-2">
                        <span class="input-group-text">$</span>
                        <input type="number" step="0.01" min="0" class="form-control" name="costo_compra" required
                               value="<?= htmlspecialchars((string) $producto['costo_compra'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="col-4">
                    <label class="form-label fw-semibold">Precio venta</label>
                    <div class="app-input-group d-flex align-items-center px-2">
                        <span class="input-group-text">$</span>
                        <input type="number" step="0.01" min="0" class="form-control" name="precio_venta" required
                               value="<?= htmlspecialchars((string) $producto['precio_venta'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="col-4">
                    <label class="form-label fw-semibold">Stock</label>
                    <div class="app-input-group d-flex align-items-center px-2">
                        <input type="number" step="1" min="0" class="form-control" name="stock" required
                               value="<?= htmlspecialchars((string) $producto['stock'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Foto del producto</label>
                <?php if (!empty($producto['imagen_url'])): ?>
                    <div class="mb-2">
                        <img src="../public/<?= htmlspecialchars($producto['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="Imagen actual" style="max-height: 120px; border-radius: var(--radius-md);">
                        <small class="text-muted d-block mt-1">Imagen actual — sube otra para reemplazarla.</small>
                    </div>
                <?php endif; ?>
                <input type="file" class="form-control" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted">JPG, PNG o WEBP · máximo 4 MB.</small>
            </div>

            <button type="submit" class="btn btn-app-primary w-100 fw-semibold">
                <i class="bi bi-check2-circle"></i>
                <?= $esEdicion ? 'Guardar cambios' : 'Crear producto' ?>
            </button>
        </form>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
