<?php
// mis_citas.php — Listado de citas del paciente.
require_once __DIR__ . '/../core/file_conexion.php';
requerirPaciente();

$mysqli = Conectarse();
$paciente = pacienteActual($mysqli);
if (!$paciente) { $mysqli->close(); redirigir("index.html?msg=sesion"); }

$codp = $paciente['codp'];
$stmt = $mysqli->prepare("
    SELECT c.codci, c.fechaci, c.horaci, c.estado, c.motivo, c.costo, c.fechareg, c.observaciones,
           c.diagnostico, c.indicaciones, c.reprogramada_de, c.motivo_reprogramacion,
           ce.nomce, ce.distrito,
           e.nomesp, m.codm, m.nomm
    FROM cita c
    JOIN centro ce ON ce.codce = c.codce
    JOIN medico m ON m.codm = c.codm
    JOIN especialidad e ON e.codesp = m.codesp
    WHERE c.codp = ?
    ORDER BY c.fechaci DESC, c.horaci DESC
");
$stmt->bind_param("s", $codp);
$stmt->execute();
$citas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$mysqli->close();

$conteo = ['total' => count($citas), 'pendiente' => 0, 'atendida' => 0, 'otras' => 0];
foreach ($citas as $c) {
    $est = strtolower($c['estado']);
    if ($est === 'pendiente' || $est === 'extendida') $conteo['pendiente']++;
    elseif ($est === 'atendida') $conteo['atendida']++;
    else $conteo['otras']++;
}

/** Grupo de filtro de una cita según su estado. */
function grupoEstado($estado) {
    $e = strtolower($estado);
    if ($e === 'pendiente' || $e === 'extendida') return 'pendiente';
    if ($e === 'atendida') return 'atendida';
    return 'otras';
}

/** Mes abreviado en español (1-12). */
function mesCorto($fecha) {
    $m = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    $ts = strtotime($fecha);
    return $ts ? $m[(int)date('n', $ts) - 1] : '';
}

$nombreCompleto = $paciente['nomp'] . ' ' . $paciente['apep'];
$inicial = mb_strtoupper(mb_substr($paciente['nomp'], 0, 1, 'UTF-8'), 'UTF-8');

function badgeEstado($estado) {
    $e = strtolower($estado);
    $clase = 'status-pending';
    if ($e === 'atendida') $clase = 'status-done';
    if ($e === 'cancelada' || $e === 'reprogramada') $clase = 'status-cancel';
    if ($e === 'extendida') $clase = 'status-pending';
    return '<span class="status-badge ' . $clase . '">' . e(ucfirst($e)) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis citas — PrimeLab</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@500;600;700;800&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
    /* Mis citas — tabla destacada (estilos propios, prefijo mc-) */
    .mc-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin: 0 0 22px
    }

    .mc-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        border-radius: 16px;
        color: #fff;
        box-shadow: 0 8px 20px rgba(20, 80, 75, .14)
    }

    .mc-stat .ico {
        font-size: 28px;
        width: 50px;
        height: 50px;
        border-radius: 14px;
        background: rgba(255, 255, 255, .2);
        display: flex;
        align-items: center;
        justify-content: center
    }

    .mc-stat b {
        display: block;
        font: 800 30px/1 "Sora", sans-serif
    }

    .mc-stat span {
        font-size: 14px;
        font-weight: 600;
        opacity: .95
    }

    .mc-stat.total {
        background: linear-gradient(135deg, #2f8f83, #14504b)
    }

    .mc-stat.pend {
        background: linear-gradient(135deg, #f0b35a, #c9822a)
    }

    .mc-stat.aten {
        background: linear-gradient(135deg, #3aa876, #1f6b4a)
    }

    .mc-filtros {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 0 0 16px
    }

    .mc-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        min-height: 42px;
        border-radius: 999px;
        border: 1px solid rgba(20, 80, 75, .2);
        background: #fff;
        color: #14504b;
        font: 700 15px "Source Sans 3", sans-serif;
        cursor: pointer;
        transition: all .15s
    }

    .mc-chip i {
        font-style: normal;
        min-width: 24px;
        padding: 1px 8px;
        border-radius: 999px;
        background: #e6f4f1;
        font-size: 13px;
        text-align: center
    }

    .mc-chip:hover {
        background: #f2faf8
    }

    .mc-chip.on {
        background: #14504b;
        border-color: #14504b;
        color: #fff
    }

    .mc-chip.on i {
        background: rgba(255, 255, 255, .22);
        color: #fff
    }

    .mc-wrap {
        border-radius: 18px;
        overflow-x: auto;
        border: 1px solid rgba(20, 80, 75, .16);
        box-shadow: 0 10px 26px rgba(20, 80, 75, .1)
    }

    .mc-tabla {
        width: 100%;
        border-collapse: collapse;
        font-size: 15.5px;
        background: #fff
    }

    .mc-tabla thead th {
        background: linear-gradient(135deg, #1b5e57, #0e3a37);
        color: #fff;
        text-align: left;
        padding: 16px 12px;
        font-size: 12.5px;
        letter-spacing: .09em;
        text-transform: uppercase;
        white-space: nowrap
    }

    .mc-tabla tbody td {
        padding: 16px 12px;
        border-bottom: 1px solid #e6f4f1;
        vertical-align: middle;
        line-height: 1.4
    }

    .mc-tabla tbody tr {
        transition: background .15s, box-shadow .15s
    }

    .mc-tabla tbody tr:nth-child(even) {
        background: #f7fcfb
    }

    .mc-tabla tbody tr:hover {
        background: #e6f4f1;
        box-shadow: inset 4px 0 0 #2f8f83
    }

    .mc-tabla tbody tr:last-child td {
        border-bottom: 0
    }

    .mc-tabla tr[hidden] {
        display: none
    }

    .mc-fecha {
        display: flex;
        align-items: center;
        gap: 12px;
        white-space: nowrap
    }

    .mc-dia {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 56px;
        padding: 6px 0;
        border-radius: 12px;
        background: #e6f4f1;
        color: #14504b;
        line-height: 1.05
    }

    .mc-dia b {
        font: 800 22px "Sora", sans-serif
    }

    .mc-dia span {
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: .1em;
        text-transform: uppercase
    }

    .mc-hora {
        font-weight: 700;
        color: #2b4b49
    }

    .mc-hora small {
        display: block;
        font-weight: 600;
        color: #7b8f8c
    }

    .mc-cod {
        display: inline-block;
        margin-top: 6px;
        font-family: Consolas, "Courier New", monospace;
        font-size: 13px;
        font-weight: 700;
        background: #e6f4f1;
        border: 1px solid #bfe3de;
        padding: 4px 9px;
        border-radius: 8px;
        color: #14504b;
        white-space: nowrap
    }

    .mc-esp {
        font: 700 16px "Sora", sans-serif;
        color: #0e3a37
    }

    .mc-centro {
        min-width: 170px
    }

    .mc-centro small {
        display: block;
        color: #5f7471
    }

    .mc-medico {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 160px
    }

    .mc-medico strong {
        font-size: 15px;
        line-height: 1.3
    }

    .mc-costo {
        font: 800 17px "Sora", sans-serif;
        color: #14504b;
        white-space: nowrap
    }

    .mc-costo.gratis {
        color: #1f6b4a
    }

    .mc-estado {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 13px;
        border-radius: 999px;
        font-size: 13.5px;
        font-weight: 800;
        white-space: nowrap
    }

    .mc-estado::before {
        content: "";
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: currentColor
    }

    .mc-estado.pendiente {
        background: #fff4de;
        color: #8a5a12;
        border: 1px solid #efd3a3
    }

    .mc-estado.atendida {
        background: #e8f6ef;
        color: #1f6b4a;
        border: 1px solid #bfe3cf
    }

    .mc-estado.otras {
        background: #fdeceb;
        color: #a33a30;
        border: 1px solid #f3c2bc
    }

    .mc-nota {
        display: block;
        margin-top: 6px;
        font-size: 12.5px;
        font-weight: 600;
        color: #8a5a12
    }

    .mc-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 16px;
        min-height: 40px;
        border-radius: 999px;
        background: linear-gradient(135deg, #2f8f83, #14504b);
        color: #fff;
        font: 700 14.5px "Source Sans 3", sans-serif;
        text-decoration: none;
        white-space: nowrap;
        box-shadow: 0 6px 14px rgba(20, 80, 75, .22);
        transition: transform .15s, filter .15s
    }

    .mc-btn:hover {
        transform: translateY(-1px);
        filter: brightness(1.08);
        color: #fff
    }

    .mc-nueva {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 12px 22px;
        border-radius: 999px;
        background: linear-gradient(135deg, #e39b72, #c97a4d);
        color: #fff;
        font: 800 16px "Source Sans 3", sans-serif;
        text-decoration: none;
        box-shadow: 0 8px 18px rgba(201, 122, 77, .35)
    }

    .mc-nueva:hover {
        filter: brightness(1.06);
        color: #fff
    }

    .mc-vacio {
        padding: 36px 16px;
        text-align: center;
        color: #5f7471;
        background: #f2faf8
    }

    .mc-vacio[hidden] {
        display: none
    }

    @media (max-width:1000px) {
        .mc-tabla thead {
            display: none
        }

        .mc-tabla,
        .mc-tabla tbody,
        .mc-tabla tr,
        .mc-tabla td {
            display: block;
            width: 100%
        }

        .mc-tabla tbody tr {
            padding: 14px 16px;
            border-bottom: 8px solid #e6f4f1
        }

        .mc-tabla tbody td {
            border: 0;
            padding: 6px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            text-align: right
        }

        .mc-tabla tbody td::before {
            content: attr(data-label);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .07em;
            text-transform: uppercase;
            color: #5f7471;
            text-align: left
        }

        .mc-tabla tbody tr:hover {
            box-shadow: none
        }

        .mc-stats {
            grid-template-columns: 1fr
        }
    }

    body.alto-contraste .mc-tabla thead th {
        background: #000
    }

    body.alto-contraste .mc-wrap,
    body.alto-contraste .mc-tabla tbody td {
        border-color: #000
    }
    </style>
</head>

<body>
    <header class="topbar">
        <a href="panel.php" class="brand">
            <img src="img/PrimeLab%20Logo.png" alt="PrimeLab" class="brand-logo">
            <span class="brand-copy"><strong>PrimeLab</strong><small>Centros de salud públicos del Perú</small></span>
        </a>
        <div class="topbar-right">
            <div class="section-tag"><span>Sección actual</span><b>MIS CITAS</b></div>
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
                <a href="mis_citas.php" class="nav-btn active"><span class="ico">🗂</span><span>Mis citas</span></a>
                <a href="consultas.php" class="nav-btn"><span class="ico">🩺</span><span>Consultas</span></a>
                <a href="perfil.php" class="nav-btn"><span class="ico">👤</span><span>Mi perfil</span></a>
            </nav>
            <div class="account-actions">
                <a href="logout.php" class="nav-btn nav-btn-danger"><span class="ico">⎋</span><span>Cerrar
                        sesión</span></a>
            </div>
        </aside>

        <main class="content">
            <?php mostrarFlash(); ?>

            <div class="page-heading">
                <p class="eyebrow">Historial</p>
                <h1>Mis citas</h1>
                <p class="muted">Consulta el estado y detalle de todas tus reservas.</p>
            </div>

            <?php if ($conteo['total'] > 0): ?>
            <div class="mc-stats">
                <div class="mc-stat total">
                    <div class="ico">🗂</div>
                    <div><b><?= (int)$conteo['total'] ?></b><span>Citas en total</span></div>
                </div>
                <div class="mc-stat pend">
                    <div class="ico">⏳</div>
                    <div><b><?= (int)$conteo['pendiente'] ?></b><span>Pendientes</span></div>
                </div>
                <div class="mc-stat aten">
                    <div class="ico">✅</div>
                    <div><b><?= (int)$conteo['atendida'] ?></b><span>Atendidas</span></div>
                </div>
            </div>
            <?php endif; ?>

            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Listado de citas</h2>
                    <a href="reservar.php" class="mc-nueva">+ Nueva cita</a>
                </div>

                <?php if ($conteo['total'] > 0): ?>
                <div class="mc-filtros" role="tablist" aria-label="Filtrar citas por estado">
                    <button type="button" class="mc-chip on" data-filtro="todas" role="tab">Todas
                        <i><?= (int)$conteo['total'] ?></i></button>
                    <button type="button" class="mc-chip" data-filtro="pendiente" role="tab">Pendientes
                        <i><?= (int)$conteo['pendiente'] ?></i></button>
                    <button type="button" class="mc-chip" data-filtro="atendida" role="tab">Atendidas
                        <i><?= (int)$conteo['atendida'] ?></i></button>
                    <?php if ($conteo['otras'] > 0): ?>
                    <button type="button" class="mc-chip" data-filtro="otras" role="tab">Canceladas / reprogramadas
                        <i><?= (int)$conteo['otras'] ?></i></button>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="mc-wrap">
                    <table class="mc-tabla">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Especialidad</th>
                                <th>Centro</th>
                                <th>Médico</th>
                                <th>Costo</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody id="mcCuerpo">
                            <?php foreach ($citas as $c): $grupo = grupoEstado($c['estado']); ?>
                            <tr data-grupo="<?= e($grupo) ?>">
                                <td data-label="Fecha">
                                    <div class="mc-fecha">
                                        <div class="mc-dia">
                                            <b><?= e(date('j', strtotime($c['fechaci']))) ?></b><span><?= e(mesCorto($c['fechaci'])) ?></span>
                                        </div>
                                        <div class="mc-hora">
                                            <?= e(horaTexto($c['horaci'])) ?><small><?= e(date('Y', strtotime($c['fechaci']))) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Especialidad">
                                    <div><span class="mc-esp"><?= e($c['nomesp']) ?></span><br><span
                                            class="mc-cod"><?= e($c['codci']) ?></span></div>
                                </td>
                                <td data-label="Centro" class="mc-centro">
                                    <div><?= e($c['nomce']) ?><small><?= e($c['distrito']) ?></small></div>
                                </td>
                                <td data-label="Médico">
                                    <div class="mc-medico">
                                        <?= fotoMedico($c['codm'], $c['nomm'], 40) ?><strong><?= e($c['nomm']) ?></strong>
                                    </div>
                                </td>
                                <td data-label="Costo"><?php if ((float)$c['costo'] <= 0): ?><span
                                        class="mc-costo gratis">Gratis</span><?php else: ?><span
                                        class="mc-costo">S/&nbsp;<?= number_format((float)$c['costo'], 2) ?></span><?php endif; ?>
                                </td>
                                <td data-label="Estado">
                                    <div>
                                        <span
                                            class="mc-estado <?= e($grupo) ?>"><?= e(ucfirst(strtolower($c['estado']))) ?></span>
                                        <?php if (!empty($c['reprogramada_de'])): ?>
                                        <span class="mc-nota">Reprogramada desde <?= e($c['reprogramada_de']) ?></span>
                                        <?php elseif (strtolower($c['estado']) === 'reprogramada' && !empty($c['observaciones'])): ?>
                                        <span class="mc-nota"><?= e($c['observaciones']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Acción"><a href="ticket.php?codigo=<?= e($c['codci']) ?>"
                                        class="mc-btn">Ver ticket</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="mc-vacio" id="mcVacio" <?= $conteo['total'] > 0 ? 'hidden' : '' ?>>
                        <?= $conteo['total'] === 0 ? 'Aún no tienes citas registradas. ¡Reserva la primera con el botón “Nueva cita”!' : 'No hay citas en este estado.' ?>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <footer class="site-footer">
        <p>PrimeLab — Sistema de reserva de citas en centros de salud públicos</p>
    </footer>
    <script src="js/main.js"></script>
    <script>
    (function() {
        var chips = document.querySelectorAll('.mc-chip');
        var filas = document.querySelectorAll('#mcCuerpo tr');
        var vacio = document.getElementById('mcVacio');
        chips.forEach(function(chip) {
            chip.addEventListener('click', function() {
                var f = chip.getAttribute('data-filtro'),
                    n = 0;
                chips.forEach(function(c) {
                    c.classList.toggle('on', c === chip);
                    c.setAttribute('aria-selected', c === chip ? 'true' : 'false');
                });
                filas.forEach(function(fila) {
                    var ver = f === 'todas' || fila.getAttribute('data-grupo') === f;
                    fila.hidden = !ver;
                    if (ver) n++;
                });
                if (vacio) {
                    vacio.textContent = 'No hay citas en este estado.';
                    vacio.hidden = n > 0;
                }
            });
        });
    })();
    </script>
</body>

</html>