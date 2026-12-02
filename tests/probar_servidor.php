<?php
// Pruebas HTTP sobre Apache de XAMPP; no autentican usuarios ni modifican la base de datos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$base = 'http://localhost:8080/PROYECTO---RESERVAS-';

function solicitar($url, $metodo = 'GET', $datos = '') {
    $contexto = stream_context_create(['http' => [
        'method' => $metodo, 'ignore_errors' => true, 'follow_location' => 0,
        'timeout' => 8, 'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => $datos,
    ]]);
    $cuerpo = @file_get_contents($url, false, $contexto);
    $cabeceras = $http_response_header ?? [];
    preg_match('~HTTP/\S+ (\d+)~', $cabeceras[0] ?? '', $codigo);
    return [(int)($codigo[1] ?? 0), (string)$cuerpo, $cabeceras];
}

$inicio = solicitar($base . '/');
if ($inicio[0] === 0) {
    fwrite(STDERR, "No se pudo conectar a $base/. Inicia Apache desde XAMPP y verifica el puerto 8080.\n");
    exit(1);
}

$errores = 0;
$total = 0;
$casos = [
    ['/', 200], ['/index.php', 200], ['/index.html?error=pass', 200],
    ['/registro.html', 200], ['/admin_login.html', 200], ['/medico_login.html', 200],
    ['/css/style.css', 200], ['/css/ticket-impresion.css', 200],
    ['/js/main.js', 200], ['/img/PrimeLab%20Logo.png', 200],
    ['/consulta_dni.php?dni=invalido', 200],
    ['/panel.php', 302], ['/reservar.php', 302], ['/admin_citas.php', 302], ['/panel_medico.php', 302],
    ['/no_existe.php', 404], ['/css/no_existe.css', 404], ['/router.php', 404],
    ['/app/core/config.php', 403], ['/app/vistas/pacientes/index.html', 403],
    ['/BD/bd_primelab.sql', 403], ['/datos/usuarios.json', 403],
    ['/.git/config', 403], ['/.vscode/settings.json', 403], ['/config.local.php', 403],
    ['/API_Citas_Medicas/data/usuarios.json', 403], ['/Usuarios_PrimeLab.xlsx', 403],
    ['/tests/probar_servidor.php', 403],
];
foreach ($casos as [$ruta, $esperado]) {
    [$codigo, $cuerpo] = $ruta === '/' ? $inicio : solicitar($base . $ruta);
    $ok = $codigo === $esperado && !str_contains($cuerpo, 'Fatal error:');
    $total++;
    if (!$ok) $errores++;
    echo ($ok ? 'PASS' : 'FAIL') . " $ruta: HTTP $codigo (esperado $esperado)\n";
}
[$codigo, $cuerpo, $cabeceras] = solicitar($base . '/login_paciente.php', 'POST', 'dni=invalido&contrasena=prueba');
$ok = $codigo === 302 && count(preg_grep('~^Location: index\.html\?error=dni~i', $cabeceras)) === 1;
$total++;
if (!$ok) $errores++;
echo ($ok ? 'PASS' : 'FAIL') . " formulario POST: validación y redirección sin acceder a MySQL\n";
echo "Resultado: " . ($total - $errores) . "/$total pruebas aprobadas.\n";
exit($errores ? 1 : 0);
