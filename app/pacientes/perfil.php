<?php
// perfil.php — Perfil del paciente: actualizar datos o eliminar cuenta.
require_once __DIR__ . '/../core/file_conexion.php';
requerirPaciente();

$mysqli = Conectarse();
$paciente = pacienteActual($mysqli);
if (!$paciente) { $mysqli->close(); redirigir("index.html?msg=sesion"); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'actualizar') {
        $telp   = trim($_POST['telp'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $seguro = trim($_POST['seguro'] ?? ($paciente['seguro'] ?? 'SIS'));
        $segurosValidos = ['SIS', 'EPS', 'Privado'];

        if ($telp === '' || $seguro === '') {
            $mysqli->close();
            redirigir("perfil.php?error=campos");
        }
        if (!preg_match('/^\d{9}$/', $telp)) {
            $mysqli->close();
            redirigir("perfil.php?error=tel&telp=" . urlencode($telp) . "&correo=" . urlencode($correo));
        }
        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $mysqli->close();
            redirigir("perfil.php?error=correo&telp=" . urlencode($telp) . "&correo=" . urlencode($correo));
        }
        if (!in_array($seguro, $segurosValidos, true)) {
            $seguro = 'SIS';
        }

        $correoDb = ($correo === '') ? null : $correo;
        $stmt = $mysqli->prepare("UPDATE paciente SET telp = ?, correo = ?, seguro = ? WHERE codp = ?");
        $stmt->bind_param("ssss", $telp, $correoDb, $seguro, $paciente['codp']);
        $stmt->execute();
        $stmt->close();
        $mysqli->close();
        redirigir("perfil.php?ok=actualiza");
    }

    if ($accion === 'eliminar') {
        $dniConf = trim($_POST['dni_confirma'] ?? '');
        if ($dniConf === '') {
            $mysqli->close();
            redirigir("perfil.php?error=confirma");
        }
        if ($dniConf !== $paciente['dni']) {
            $mysqli->close();
            redirigir("perfil.php?error=confirma_dni");
        }

        // Eliminar citas del paciente (historial se elimina por FK cascade desde cita)
        $stmt = $mysqli->prepare("DELETE FROM cita WHERE codp = ?");
        $stmt->bind_param("s", $paciente['codp']);
        $stmt->execute();
        $stmt->close();

        $stmt = $mysqli->prepare("DELETE FROM paciente WHERE codp = ?");
        $stmt->bind_param("s", $paciente['codp']);
        $stmt->execute();
        $stmt->close();
        $mysqli->close();

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirigir("index.html?msg=eliminado");
    }
}

$mysqli->close();
$nombreCompleto = $paciente['nomp'] . ' ' . $paciente['apep'];
$inicial = mb_strtoupper(mb_substr($paciente['nomp'], 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil — PrimeLab</title>
    <link rel="icon" type="image/png" href="img/PrimeLab%20Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@500;600;700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>

<body data-page="perfil">
    <header class="topbar">
        <a href="panel.php" class="brand">
            <img src="img/PrimeLab%20Logo.png" alt="PrimeLab" class="brand-logo">
            <span class="brand-copy"><strong>PrimeLab</strong><small>Centros de salud públicos del Perú</small></span>
        </a>
        <div class="topbar-right">
            <div class="section-tag"><span>Sección actual</span><b>MI PERFIL</b></div>
        </div>
    </header>

    <div class="app-layout">
        <aside class="sidebar">
            <div class="user-chip">
                <div class="avatar"><?= e($inicial) ?></div>
                <div><strong><?= e($nombreCompleto) ?></strong><small>DNI <?= e($paciente['dni']) ?></small></div>
            </div>
            <nav>
                <p class="nav-label">Paciente</p>
                <a href="panel.php" class="nav-btn"><span class="ico">🏠</span><span>Inicio</span></a>
                <a href="reservar.php" class="nav-btn"><span class="ico">📅</span><span>Reservar cita</span></a>
                <a href="mis_citas.php" class="nav-btn"><span class="ico">🗂</span><span>Mis citas</span></a>
                <a href="consultas.php" class="nav-btn"><span class="ico">🩺</span><span>Consultas</span></a>
                <a href="perfil.php" class="nav-btn active"><span class="ico">👤</span><span>Mi perfil</span></a>
            </nav>
            <div class="account-actions">
                <a href="logout.php" class="nav-btn nav-btn-danger"><span class="ico">⎋</span><span>Cerrar
                        sesión</span></a>
            </div>
        </aside>

        <main class="content">
            <div id="alertBox" class="alert" aria-live="polite"></div>

            <div class="page-heading">
                <p class="eyebrow">Cuenta</p>
                <h1>Mi perfil</h1>
                <p class="muted">Consulta tu información. Para actualizar teléfono, correo o seguro usa “Editar mis
                    datos”. El DNI no se puede modificar.</p>
            </div>

            <?php
        // Iconos (estilo línea) para las filas del perfil
        $svg = function ($ruta) {
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ruta . '</svg>';
        };
        $ICO = [
            'id'     => $svg('<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M15 9h3M15 13h3M6.5 16c.6-1.2 1.6-1.8 2.5-1.8s1.9.6 2.5 1.8"/>'),
            'user'   => $svg('<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>'),
            'cal'    => $svg('<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'),
            'pin'    => $svg('<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>'),
            'map'    => $svg('<path d="M9 3 3 5v16l6-2 6 2 6-2V3l-6 2-6-2zM9 3v16M15 5v16"/>'),
            'clock'  => $svg('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'),
            'phone'  => $svg('<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>'),
            'mail'   => $svg('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>'),
            'shield' => $svg('<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>'),
            'wallet' => $svg('<path d="M20 7H5a2 2 0 0 1 0-4h13v4zM3 5v14a2 2 0 0 0 2 2h15V7"/><circle cx="16.5" cy="14" r="1.2"/>'),
            'lock'   => $svg('<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>'),
        ];
        $seguroPerfil = $paciente['seguro'] ?? 'SIS';
        ?>

            <!-- Tarjeta de perfil -->
            <section class="perfil-hero">
                <div class="perfil-hero-avatar"><?= e($inicial) ?></div>
                <div class="perfil-hero-info">
                    <h2><?= e($nombreCompleto) ?></h2>
                    <p>DNI <?= e($paciente['dni']) ?></p>
                    <div class="perfil-hero-tags">
                        <span class="perfil-tag"><?= e(textoSeguro($seguroPerfil)) ?></span>
                        <span class="perfil-tag perfil-tag-suave">Desde
                            <?= e(fechaTexto($paciente['fechareg'])) ?></span>
                    </div>
                </div>
            </section>

            <section class="panel perfil-panel">
                <h2 class="panel-title">Datos personales</h2>
                <ul class="perfil-lista">
                    <li><span class="perfil-ico"><?= $ICO['id'] ?></span>
                        <div><small>DNI</small><b><?= e($paciente['dni']) ?></b></div>
                    </li>
                    <li><span class="perfil-ico"><?= $ICO['user'] ?></span>
                        <div><small>Nombres</small><b><?= e($paciente['nomp']) ?></b></div>
                    </li>
                    <li><span class="perfil-ico"><?= $ICO['user'] ?></span>
                        <div><small>Apellidos</small><b><?= e($paciente['apep']) ?></b></div>
                    </li>
                    <li><span class="perfil-ico"><?= $ICO['cal'] ?></span>
                        <div><small>Fecha de nacimiento</small><b
                                class="<?= empty($paciente['fechanac']) ? 'vacio' : '' ?>"><?= !empty($paciente['fechanac']) ? e(fechaTexto($paciente['fechanac'])) : 'No registrada' ?></b>
                        </div>
                    </li>
                    <li><span class="perfil-ico"><?= $ICO['pin'] ?></span>
                        <div><small>Dirección</small><b
                                class="<?= empty($paciente['direccion']) ? 'vacio' : '' ?>"><?= !empty($paciente['direccion']) ? e($paciente['direccion']) : 'No registrada' ?></b>
                        </div>
                    </li>
                    <li><span class="perfil-ico"><?= $ICO['map'] ?></span>
                        <div><small>Distrito</small><b
                                class="<?= empty($paciente['distrito']) ? 'vacio' : '' ?>"><?= !empty($paciente['distrito']) ? e($paciente['distrito']) : 'No registrado' ?></b>
                        </div>
                    </li>
                    <li><span class="perfil-ico"><?= $ICO['clock'] ?></span>
                        <div><small>Registrado</small><b><?= e(fechaTexto($paciente['fechareg'])) ?></b></div>
                    </li>
                </ul>

                <h3 class="list-h" style="margin-top:22px;">Datos de contacto y cobertura</h3>
                <div id="perfilVista">
                    <ul class="perfil-lista">
                        <li><span class="perfil-ico"><?= $ICO['phone'] ?></span>
                            <div><small>Teléfono</small><b id="vistaTelp"
                                    class="<?= $paciente['telp'] ? '' : 'vacio' ?>"><?= $paciente['telp'] ? e($paciente['telp']) : 'No registrado' ?></b>
                            </div>
                        </li>
                        <li><span class="perfil-ico"><?= $ICO['mail'] ?></span>
                            <div><small>Correo electrónico</small><b id="vistaCorreo"
                                    class="<?= $paciente['correo'] ? '' : 'vacio' ?>"><?= $paciente['correo'] ? e($paciente['correo']) : 'Sin correo registrado' ?></b>
                            </div>
                        </li>
                        <li><span class="perfil-ico"><?= $ICO['shield'] ?></span>
                            <div><small>Tipo de seguro</small><b
                                    id="vistaSeguro"><?= e(textoSeguro($seguroPerfil)) ?></b></div>
                        </li>
                        <li><span class="perfil-ico"><?= $ICO['wallet'] ?></span>
                            <div><small>Costo de consulta</small><b><?= e(costoTexto($seguroPerfil)) ?></b></div>
                        </li>
                        <li><span class="perfil-ico"><?= $ICO['lock'] ?></span>
                            <div><small>Contraseña de acceso</small><b>Tu DNI</b></div>
                        </li>
                    </ul>
                    <button type="button" class="button secondary" id="btnEditarPerfil" aria-controls="formEditarPerfil">Editar contacto y seguro</button>
                </div>

                <form method="POST" action="perfil.php" class="form-stack" id="formEditarPerfil"
                    style="display:none; margin-top:8px;">
                    <input type="hidden" name="accion" value="actualizar">
                    <p class="muted" style="margin:0;">Modifica tu teléfono, correo o tipo de seguro y luego guarda los
                        cambios.</p>
                    <div class="form-grid-2">
                        <label class="field">
                            <span>Teléfono</span>
                            <input type="text" name="telp" maxlength="9" inputmode="numeric" data-numerico="true"
                                data-max="9" data-exacto="9" data-label="Teléfono" value="<?= e($paciente['telp']) ?>"
                                required>
                        </label>
                        <label class="field">
                            <span>Correo electrónico <span class="hint">(opcional)</span></span>
                            <input type="email" name="correo" maxlength="60" value="<?= e($paciente['correo'] ?? '') ?>"
                                placeholder="correo@ejemplo.com">
                        </label>
                    </div>
                    <label class="field">
                        <span>Tipo de seguro</span>
                        <select name="seguro" required>
                            <option value="SIS" <?= ($paciente['seguro'] ?? 'SIS') === 'SIS' ? 'selected' : '' ?>>SIS
                                (Seguro Integral de Salud)</option>
                            <option value="EPS" <?= ($paciente['seguro'] ?? '') === 'EPS' ? 'selected' : '' ?>>EPS
                            </option>
                            <option value="Privado" <?= ($paciente['seguro'] ?? '') === 'Privado' ? 'selected' : '' ?>>
                                Seguro privado</option>
                        </select>
                    </label>
                    <div class="ticket-actions">
                        <button type="submit" class="button primary">Guardar cambios</button>
                        <button type="button" class="button secondary" id="btnCancelarPerfil">Cancelar edición</button>
                    </div>
                </form>
            </section>
            <script>
            (function() {
                var btn = document.getElementById('btnEditarPerfil');
                var cancel = document.getElementById('btnCancelarPerfil');
                var vista = document.getElementById('perfilVista');
                var form = document.getElementById('formEditarPerfil');
                if (!btn || !form || !vista) return;
                btn.addEventListener('click', function() {
                    vista.style.display = 'none';
                    form.style.display = 'grid';
                    var tel = form.querySelector('[name="telp"]');
                    if (tel) tel.focus();
                });
                if (cancel) {
                    cancel.addEventListener('click', function() {
                        form.reset();
                        form.style.display = 'none';
                        vista.style.display = 'block';
                        btn.focus();
                    });
                }
                // Si hay error de validación en URL, abrir edición automáticamente
                var p = new URLSearchParams(location.search);
                if (['campos', 'tel', 'correo'].includes(p.get('error'))) {
                    vista.style.display = 'none';
                    form.style.display = 'grid';
                }
            })();
            </script>

            <section class="panel danger-zone" style="margin-top:18px;">
                <h2 class="panel-title">Eliminar cuenta</h2>
                <p class="muted">Esta acción eliminará tu cuenta y todas tus citas asociadas. Para confirmar, ingresa tu
                    DNI.</p>
                <form method="POST" action="perfil.php" class="form-stack" style="max-width:420px;">
                    <input type="hidden" name="accion" value="eliminar">
                    <label class="field">
                        <span>Confirma tu DNI</span>
                        <input type="text" name="dni_confirma" maxlength="8" inputmode="numeric" data-numerico="true"
                            data-max="8" data-exacto="8" data-label="DNI" placeholder="8 dígitos" required>
                    </label>
                    <button type="submit" class="button danger">Eliminar mi cuenta</button>
                </form>
            </section>
        </main>
    </div>

    <footer class="site-footer">
        <p>PrimeLab — Sistema de reserva de citas en centros de salud públicos</p>
    </footer>
    <script src="js/main.js"></script>
</body>

</html>
