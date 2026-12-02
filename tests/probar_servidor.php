<?php
// Pruebas HTTP locales de rutas; no autentica usuarios ni modifica la base de datos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
$socket = stream_socket_server('tcp://127.0.0.1:0', $codigo, $mensaje);
if (!$socket) {
    fwrite(STDERR, "No se pudo reservar un puerto de pruebas.\n");
    exit(1);
}
$direccion = stream_socket_get_name($socket, false);
fclose($socket);
$base = 'http://' . $direccion;
$temporal = (getenv('LOCALAPPDATA') ?: sys_get_temp_dir()) . '/Temp/opencode';
if (!is_dir($temporal)) mkdir($temporal, 0700, true);
$log = tempnam($temporal, 'primelab-php-');
$comando = [PHP_BINARY, '-c', php_ini_loaded_file(), '-S', $direccion, '-t', $raiz, $raiz . '/router.php'];
$proceso = proc_open($comando, [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $raiz);
if (!is_resource($proceso)) {
    unlink($log);
    fwrite(STDERR, "No se pudo iniciar el servidor de prueba.\n");
    exit(1);
}
fclose($pipes[0]);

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

$errores = 0;
$total = 0;
try {
    for ($i = 0; $i < 50; $i++) {
        if (solicitar($base . '/')[0] === 200) break;
        usleep(100000);
    }
    $casos = [
        ['/', 200], ['/index.php', 200], ['/index.html?error=pass', 200],
        ['/registro.html', 200], ['/admin_login.html', 200], ['/medico_login.html', 200],
        ['/css/style.css', 200], ['/js/main.js', 200], ['/img/PrimeLab%20Logo.png', 200],
        ['/consulta_dni.php?dni=invalido', 200],
        ['/panel.php', 302], ['/reservar.php', 302], ['/admin_citas.php', 302], ['/panel_medico.php', 302],
        ['/no_existe.php', 404], ['/css/no_existe.css', 404], ['/router.php', 404],
        ['/app/core/config.php', 404], ['/app/vistas/pacientes/index.html', 404],
        ['/BD/bd_primelab.sql', 404], ['/datos/usuarios.json', 404],
        ['/.git/config', 404], ['/.vscode/settings.json', 404], ['/config.local.php', 404],
        ['/API_Citas_Medicas/data/usuarios.json', 404], ['/img/%2e%2e/BD/bd_primelab.sql', 404],
    ];
    foreach ($casos as [$ruta, $esperado]) {
        [$codigo, $cuerpo] = solicitar($base . $ruta);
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
} finally {
    proc_terminate($proceso); // Solo el servidor que creó esta prueba.
    proc_close($proceso);
    unlink($log);
}
exit($errores ? 1 : 0);
