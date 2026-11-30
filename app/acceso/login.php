<?php
// login.php
// Procesa el formulario de acceso del administrador que está en admin_login.html
session_start();
require_once __DIR__ . '/../core/file_conexion.php';

if (isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) {
    redirigir("admin_citas.php");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir("inicio.html?perfil=administrador");
}

$usuario  = trim($_POST['usuario'] ?? '');
$correo   = trim($_POST['correo'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($usuario === '' || $correo === '' || $password === '') {
    redirigir("inicio.html?perfil=administrador&error=campos");
}

// Se admiten varios administradores (tabla `administrador`), con respaldo
// en la lista interna. El administrador principal es `prime`.
$mysqli = ConectarseOpcional();
$admin  = $mysqli ? buscarAdministrador($mysqli, $usuario, $correo) : null;

$claveOk = false;

if ($admin) {
    $guardada = (string)($admin['contrasena'] ?? '');

    $esHash = (
        strpos($guardada, '$2y$') === 0 ||
        strpos($guardada, '$argon2') === 0
    );

    if ($esHash) {
        $claveOk = password_verify($password, $guardada);
    } else {
        // Compatibilidad temporal con contraseñas antiguas.
        $claveOk = ($guardada !== '' && hash_equals($guardada, $password));
    }

    // Si ingresó correctamente con una contraseña antigua,
    // se convierte automáticamente a un hash seguro.
    if ($claveOk && !$esHash) {
        $nuevoHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $mysqli->prepare(
            "UPDATE administrador SET contrasena = ? WHERE usuario = ?"
        );

        $stmt->bind_param("ss", $nuevoHash, $admin['usuario']);
        $stmt->execute();
        $stmt->close();
    }
}


if ($claveOk) {
    session_regenerate_id(true);
    $_SESSION['admin_logged'] = true;
    $_SESSION['admin_user']   = $admin['usuario'];
    $_SESSION['admin_email']  = $admin['correo'];
    $_SESSION['admin_nombre'] = $admin['nombre'] ?? $admin['usuario'];

    if ($mysqli) $mysqli->close();
    flash('exito', 'Bienvenido al panel administrativo, ' . ($admin['nombre'] ?? $admin['usuario']) . '.');
    redirigir("admin_citas.php");
}

if ($mysqli) $mysqli->close();
redirigir("inicio.html?perfil=administrador&error=credenciales");
