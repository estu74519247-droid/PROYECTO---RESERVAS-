<?php
// login_paciente.php — Ingreso del paciente.
// Modo normal: DNI + contraseña (la contraseña inicial es el DNI).
// Modo rápido: DNI + nombre del paciente, para un acceso sencillo desde la parte inferior.
session_start();
require_once __DIR__ . '/../core/file_conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir("index.html");
}

$dni        = trim($_POST['dni'] ?? '');
$contrasena = trim($_POST['contrasena'] ?? '');
$nombre     = trim($_POST['nombre'] ?? '');
$modoRapido = ($nombre !== '' && $contrasena === '');
$destino    = $modoRapido ? 'acceso_paciente.html' : 'index.html';

if (!preg_match('/^\d{8}$/', $dni)) {
    $extra = $modoRapido ? "&nombre=" . urlencode($nombre) : '';
    redirigir($destino . "?error=dni&dni=" . urlencode($dni) . $extra);
}
if (!$modoRapido && $contrasena === '') {
    redirigir("index.html?error=pass&dni=" . urlencode($dni));
}
if ($modoRapido && mb_strlen($nombre) < 2) {
    redirigir("acceso_paciente.html?error=nombre&dni=" . urlencode($dni) . "&nombre=" . urlencode($nombre));
}

$mysqli = Conectarse();
$stmt = $mysqli->prepare("SELECT codp, nomp, apep, dni, contrasena FROM paciente WHERE dni = ? LIMIT 1");
$stmt->bind_param("s", $dni);
$stmt->execute();
$paciente = $stmt->get_result()->fetch_assoc();
$stmt->close();

// El DNI puede existir en el directorio local de usuarios o en la API interna
// y todavía no en MySQL: se crea la cuenta local automáticamente.
$usuarioDirectorio = usuarioPorDni($dni);
if (!$paciente && $usuarioDirectorio) {
    $paciente = crearPacienteDesdeApi($mysqli, $usuarioDirectorio);
}

if (!$paciente) {
    $mysqli->close();
    redirigir($destino . "?error=noexiste&dni=" . urlencode($dni) . ($modoRapido ? "&nombre=" . urlencode($nombre) : ""));
}

if ($modoRapido) {
    $nombreCompleto = mb_strtolower(trim(($paciente['nomp'] ?? '') . ' ' . ($paciente['apep'] ?? '')));
    $nombreBuscado  = mb_strtolower(preg_replace('/\s+/', ' ', $nombre));
    $partes         = array_filter(explode(' ', $nombreBuscado));
    $coincideNombre = $nombreBuscado !== '' && str_contains($nombreCompleto, $nombreBuscado);
    if (!$coincideNombre) {
        // Permitir coincidencia si todas las palabras ingresadas aparecen en el nombre registrado.
        $coincideNombre = !empty($partes);
        foreach ($partes as $parte) {
            if (!str_contains($nombreCompleto, $parte)) {
                $coincideNombre = false;
                break;
            }
        }
    }
    if (!$coincideNombre) {
        $mysqli->close();
        redirigir("index.html?error=nombre&dni=" . urlencode($dni) . "&nombre=" . urlencode($nombre));
    }
} else {
    $guardada = (string)($paciente['contrasena'] ?? '');
    $claveApi = (string)($usuarioDirectorio['contrasena'] ?? '');
    $claveOk = hash_equals($guardada, $contrasena)
            || hash_equals((string)$paciente['dni'], $contrasena)
            || ($claveApi !== '' && hash_equals($claveApi, $contrasena));

    if (!$claveOk) {
        $mysqli->close();
        redirigir("index.html?error=pass&dni=" . urlencode($dni));
    }
}

session_regenerate_id(true);
$_SESSION['paciente_codp']   = $paciente['codp'];
$_SESSION['paciente_nombre'] = $paciente['nomp'] . ' ' . $paciente['apep'];
$_SESSION['paciente_dni']    = $paciente['dni'];

$mysqli->close();
flash('exito', 'Bienvenido, ' . $paciente['nomp'] . ' ' . $paciente['apep'] . '.');
redirigir("panel.php");
