<?php
// acceso_paciente.php — Acceso de paciente con DNI + autocompletado de datos.
// Completa/actualiza correo (obligatorio) y permite ingresar al panel.
session_start();
require_once __DIR__ . '/../core/file_conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir("acceso_paciente.html");
}

$dni       = trim($_POST['dni'] ?? '');
$nomp      = tituloPersona($_POST['nomp'] ?? '');
$apep      = tituloPersona($_POST['apep'] ?? '');
$edad      = trim($_POST['edad'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$correo    = trim($_POST['correo'] ?? '');

$params = '&dni=' . urlencode($dni) . '&nomp=' . urlencode($nomp) . '&apep=' . urlencode($apep)
        . '&edad=' . urlencode($edad) . '&direccion=' . urlencode($direccion) . '&correo=' . urlencode($correo);

if (!preg_match('/^\d{8}$/', $dni)) {
    redirigir("acceso_paciente.html?error=dni" . $params);
}
if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    redirigir("acceso_paciente.html?error=correo" . $params);
}
if ($nomp === '' || $apep === '') {
    $persona = buscarPersonaPorDni($dni);
    if ($persona) {
        if ($nomp === '') $nomp = tituloPersona($persona['nombres'] ?? '');
        if ($apep === '') $apep = tituloPersona($persona['apellidos'] ?? '');
        if ($edad === '') $edad = (string)($persona['edad'] ?? '');
        if ($direccion === '') $direccion = (string)($persona['direccion'] ?? '');
    }
}
if ($nomp === '' || $apep === '') {
    redirigir("acceso_paciente.html?error=campos" . $params);
}

$mysqli = Conectarse();
$stmt = $mysqli->prepare("SELECT codp, nomp, apep, dni, correo, fechanac, direccion FROM paciente WHERE dni = ? LIMIT 1");
$stmt->bind_param("s", $dni);
$stmt->execute();
$paciente = $stmt->get_result()->fetch_assoc();
$stmt->close();

$usuarioDirectorio = usuarioPorDni($dni);
if (!$paciente && $usuarioDirectorio) {
    $paciente = crearPacienteDesdeApi($mysqli, $usuarioDirectorio);
}

if (!$paciente) {
    $mysqli->close();
    redirigir("acceso_paciente.html?error=noexiste&dni=" . urlencode($dni));
}

// Correo obligatorio y único para otro paciente.
$stmt = $mysqli->prepare("SELECT codp FROM paciente WHERE correo = ? AND codp <> ? LIMIT 1");
$codp = $paciente['codp'];
$stmt->bind_param("ss", $correo, $codp);
$stmt->execute();
$correoExiste = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($correoExiste) {
    $mysqli->close();
    redirigir("acceso_paciente.html?error=correo_duplicado" . $params);
}

$fechanac = $paciente['fechanac'] ?? null;
if (($fechanac === null || $fechanac === '' || $fechanac === '0000-00-00') && preg_match('/^\d{1,3}$/', $edad)) {
    $edadNum = (int)$edad;
    if ($edadNum >= 0 && $edadNum <= 120) {
        $fechanac = (new DateTime('today'))->modify('-' . $edadNum . ' years')->format('Y-m-d');
    }
}
$direccionFinal = $direccion !== '' ? $direccion : (string)($paciente['direccion'] ?? '');

$stmt = $mysqli->prepare("UPDATE paciente SET nomp = ?, apep = ?, correo = ?, direccion = ?, fechanac = ? WHERE codp = ?");
$nompFinal = $nomp !== '' ? $nomp : $paciente['nomp'];
$apepFinal = $apep !== '' ? $apep : $paciente['apep'];
$stmt->bind_param("ssssss", $nompFinal, $apepFinal, $correo, $direccionFinal, $fechanac, $codp);
$stmt->execute();
$stmt->close();

session_regenerate_id(true);
$_SESSION['paciente_codp']   = $codp;
$_SESSION['paciente_nombre'] = $nompFinal . ' ' . $apepFinal;
$_SESSION['paciente_dni']    = $paciente['dni'];

$mysqli->close();
flash('exito', 'Bienvenido, ' . $nompFinal . ' ' . $apepFinal . '.');
redirigir("panel.php");
