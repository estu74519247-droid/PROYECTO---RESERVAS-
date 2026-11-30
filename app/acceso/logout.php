
<?php
// logout.php — Cierra la sesión del paciente, médico o administrador.
session_start();

// Limpiar los datos de la sesión.
$_SESSION = [];

// Eliminar la cookie de sesión.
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

// Destruir la sesión.
session_destroy();

// Redirigir al nuevo portal de acceso.
header('Location: inicio.html?msg=salir');
exit;
