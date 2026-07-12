<?php
/**
 * ALESSIA_NIC - Login del Panel (Ledger)
 * Esta es la ÚNICA página de /admin que no requiere sesión previa.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/conexion.php';

// Si ya hay una sesión activa, no tiene sentido ver el login de nuevo.
if (haySesionActiva()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$motivo = $_GET['motivo'] ?? '';
if ($motivo === 'sesion_expirada') {
    $error = 'Tu sesión expiró por inactividad. Inicia sesión de nuevo.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Completa usuario y contraseña.';
    } else {
        try {
            $pdo = obtenerConexion();
            $stmt = $pdo->prepare(
                'SELECT id, username, password_hash, activo
                 FROM usuarios_admin
                 WHERE username = :username
                 LIMIT 1'
            );
            $stmt->execute(['username' => $username]);
            $usuario = $stmt->fetch();

            if ($usuario && (int) $usuario['activo'] === 1 && password_verify($password, $usuario['password_hash'])) {
                iniciarSesionAdmin((int) $usuario['id'], $usuario['username']);

                $update = $pdo->prepare('UPDATE usuarios_admin SET ultimo_acceso = NOW() WHERE id = :id');
                $update->execute(['id' => $usuario['id']]);

                header('Location: dashboard.php');
                exit;
            }

            // Mensaje genérico: nunca revelar si el usuario existe o no.
            $error = 'Usuario o contraseña incorrectos.';
        } catch (PDOException $e) {
            error_log('[ALESSIA_NIC][LOGIN] ' . $e->getMessage());
            $error = 'Ocurrió un problema al validar tus credenciales. Intenta más tarde.';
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
<title>Ingresar · Alessia Nic Ledger</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,600;1,600&family=Manrope:wght@400;600;700;800&family=Space+Mono:wght@700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/style.css">

<style>
    body.login-screen {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }
    .login-card {
        width: 100%;
        max-width: 420px;
        padding: 2.25rem 2rem;
    }
</style>
</head>
<body class="admin-bg login-screen">

<div class="app-card login-card">
    <div class="text-center mb-4">
        <div class="logo-circle bg-dark mx-auto mb-3">
            <i class="bi bi-gem text-white fs-4"></i>
        </div>
        <h1 class="cursive-brand mb-1">Alessia Nic</h1>
        <p class="text-muted mb-0" style="font-size:.9rem;">Ledger · Panel administrativo</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert" style="border-radius: var(--radius-md);">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php" novalidate>
        <label for="username" class="form-label fw-semibold">Usuario</label>
        <div class="app-input-group d-flex align-items-center mb-3 px-2">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input
                type="text"
                class="form-control"
                id="username"
                name="username"
                autocomplete="username"
                required
                autofocus
                value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <label for="password" class="form-label fw-semibold">Contraseña</label>
        <div class="app-input-group d-flex align-items-center mb-4 px-2">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input
                type="password"
                class="form-control"
                id="password"
                name="password"
                autocomplete="current-password"
                required>
        </div>

        <button type="submit" class="btn btn-app-primary w-100 fw-semibold">
            Ingresar al Ledger
        </button>
    </form>
</div>

</body>
</html>
