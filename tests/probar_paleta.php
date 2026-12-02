<?php
// Prueba visual de configuración: no consulta ni modifica la base de datos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$css = file_get_contents(dirname(__DIR__) . '/css/style.css');
$paleta = [
    'blue-50' => '#f0f3fa', 'blue-100' => '#d5deef',
    'blue-200' => '#b1c9ef', 'blue-300' => '#8aaee0',
    'blue-500' => '#638ecb', 'blue-800' => '#395886',
];
$fallos = 0;
$pruebas = 0;
function comprobarPaleta($ok, $mensaje) {
    global $fallos, $pruebas;
    $pruebas++;
    if (!$ok) $fallos++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $mensaje . PHP_EOL;
}
function luminanciaPaleta($hex) {
    $rgb = array_map(function ($valor) {
        $s = hexdec($valor) / 255;
        return $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
    }, str_split(ltrim($hex, '#'), 2));
    return $rgb[0] * 0.2126 + $rgb[1] * 0.7152 + $rgb[2] * 0.0722;
}
function contrastePaleta($a, $b) {
    $a = luminanciaPaleta($a);
    $b = luminanciaPaleta($b);
    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}
foreach ($paleta as $variable => $color) {
    comprobarPaleta((bool)preg_match('/--' . $variable . ':\s*' . $color . '\s*;/i', $css), "$variable = $color");
}
comprobarPaleta(!preg_match('/#(?:0e3a37|14504b|38a395|2f8f83|e39b72)\b|rgba?\(20, 80, 75|rgba?\(47, 143, 131/i', $css), 'Sin colores de marca de la paleta anterior');
comprobarPaleta(contrastePaleta('#395886', '#ffffff') >= 4.5, 'Contraste del botón principal >= 4.5:1');
comprobarPaleta(contrastePaleta('#395886', '#f0f3fa') >= 4.5, 'Contraste del texto sobre el fondo >= 4.5:1');
comprobarPaleta(contrastePaleta('#395886', '#d5deef') >= 4.5, 'Contraste de etiquetas claras >= 4.5:1');
comprobarPaleta(str_contains($css, 'body.alto-contraste') && str_contains($css, '--danger:') && str_contains($css, '--success:'), 'Se conservan alto contraste y colores de estado');
echo 'Resultado: ' . ($pruebas - $fallos) . "/$pruebas pruebas aprobadas." . PHP_EOL;
exit($fallos ? 1 : 0);
