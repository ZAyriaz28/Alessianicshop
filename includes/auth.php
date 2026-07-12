<?php
/**
 * ALESSIA_NIC - Motor de Seguridad / Sesiones
 * -------------------------------------------------------------
 * Este archivo centraliza TODA la lógica de sesión del backend.
 * Cualquier página dentro de /admin (excepto index.php, el login)
 * debe hacer `require_once __DIR__ . '/../includes/auth.php';`
 * como PRIMERA línea ejecutable, y luego llamar a exigirSesion().
 * -------------------------------------------------------------
 */

// Endurecemos la cookie de sesión ANTES de iniciarla.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']), // true si el sitio corre en HTTPS
        'httponly' => true,   // JS no puede leer la cookie de sesión
        'samesite' => 'Lax',  // mitiga CSRF básico
    ]);
    session_start();
}

// Tiempo máximo de inactividad permitido (en segundos) antes de forzar logout.
const TIEMPO_MAX_INACTIVIDAD = 1800; // 30 minutos

/**
 * Verifica que exista una sesión de administrador válida y activa.
 * Si no la hay, destruye cualquier rastro de sesión y redirige
 * de inmediato al login, deteniendo la ejecución del script actual.
 */
function exigirSesion(): void
{
    $autenticado = isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);

    if ($autenticado && isset($_SESSION['ultima_actividad'])) {
        $inactivo = time() - $_SESSION['ultima_actividad'];
        if ($inactivo > TIEMPO_MAX_INACTIVIDAD) {
            cerrarSesion();
            redirigirALogin('sesion_expirada');
        }
    }

    if (!$autenticado) {
        redirigirALogin();
    }

    // Sesión válida: refrescamos la marca de actividad.
    $_SESSION['ultima_actividad'] = time();

    // Regenera el ID de sesión periódicamente para mitigar fijación de sesión.
    if (!isset($_SESSION['creada_en'])) {
        $_SESSION['creada_en'] = time();
    } elseif (time() - $_SESSION['creada_en'] > 300) {
        session_regenerate_id(true);
        $_SESSION['creada_en'] = time();
    }
}

/**
 * Inicia sesión de administrador tras validar credenciales
 * (la validación contra la BD ocurre en admin/index.php).
 */
function iniciarSesionAdmin(int $adminId, string $username): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id']          = $adminId;
    $_SESSION['admin_username']    = $username;
    $_SESSION['ultima_actividad']  = time();
    $_SESSION['creada_en']         = time();
}

/**
 * Destruye completamente la sesión actual.
 */
function cerrarSesion(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Redirige al login del panel y detiene la ejecución.
 * La ruta es relativa a /admin, así que funciona sin importar
 * desde qué subcarpeta de /admin se invoque.
 */
function redirigirALogin(string $motivo = ''): void
{
    $destino = '/admin/index.php';
    if ($motivo !== '') {
        $destino .= '?motivo=' . urlencode($motivo);
    }
    header('Location: ' . $destino);
    exit;
}

/**
 * Helper simple para saber si hay sesión activa sin forzar redirección
 * (útil, por ejemplo, en admin/index.php para saltar el login si ya
 * hay una sesión vigente).
 */
function haySesionActiva(): bool
{
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * -------------------------------------------------------------
 * Protección CSRF para formularios del panel (crear/editar/borrar
 * productos, etc.). Uso:
 *   1. En el <form>:  <?= campoCSRF() ?>
 *   2. Al procesar el POST: validarCSRF($_POST['csrf_token'] ?? '');
 * -------------------------------------------------------------
 */
function generarTokenCSRF(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function campoCSRF(): string
{
    $token = generarTokenCSRF();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function validarCSRF(string $tokenRecibido): bool
{
    $tokenSesion = $_SESSION['csrf_token'] ?? '';
    return $tokenSesion !== '' && hash_equals($tokenSesion, $tokenRecibido);
}
