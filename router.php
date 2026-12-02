<?php
/** Router para PHP Server de VS Code / php -S; Apache usa .htaccess. */
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$ruta = is_string($ruta) ? rawurldecode($ruta) : '';

// El servidor integrado no aplica el bloqueo de app/.htaccess.
// Solo se publican las rutas del front controller y los recursos estáticos.
if ($ruta === '' || str_contains($ruta, "\0") || str_contains($ruta, '\\')
    || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $ruta)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Página no encontrada.');
}

if (preg_match('~^/(css|js|img)/~', $ruta, $coincidencia)) {
    $directorio = realpath(__DIR__ . '/' . $coincidencia[1]);
    $archivo = realpath(__DIR__ . $ruta);
    $extension = $archivo ? strtolower(pathinfo($archivo, PATHINFO_EXTENSION)) : '';
    $permitidas = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'woff', 'woff2', 'ttf'];
    if ($directorio && $archivo && is_file($archivo)
        && str_starts_with(str_replace('\\', '/', $archivo), str_replace('\\', '/', $directorio) . '/')
        && in_array($extension, $permitidas, true)) {
        return false; // PHP sirve el recurso con su tipo MIME correspondiente.
    }
} elseif (preg_match('~^/(?:[a-z_]+\.(?:php|html))?$~i', $ruta)) {
    require __DIR__ . '/index.php';
    return true;
}

http_response_code(404);
header('Content-Type: text/plain; charset=UTF-8');
echo 'Página no encontrada.';
return true;
