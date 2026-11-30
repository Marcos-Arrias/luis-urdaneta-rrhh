<?php 
require_once '../PHP/connection.php';
date_default_timezone_set('America/Caracas');

// 1. PROTECCIÓN RBAC DE LA VISTA (HTTP 403 SI NO TIENE ACCESO)
exigirAccesoVista($pdo, '/Pages/dashboard.php', 'LEER');
$uid = $_SESSION['admin_id'] ?? 0;

// 2. VERIFICAR PERMISOS DEL ROL ACTUAL PARA ADAPTAR TARJETAS, BOTONES Y ENLACES
$tiposPermitidos  = obtenerTiposPersonalPermitidos($pdo, $uid, 'LEER');
$verDocentes      = in_array(1, $tiposPermitidos, true);
$verAdmins        = in_array(2, $tiposPermitidos, true);
$verObreros       = in_array(3, $tiposPermitidos, true);
$verAlgunPersonal = !empty($tiposPermitidos);

$crearDocentes    = tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=1', 'CREAR');
$crearAdmins      = tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=2', 'CREAR');
$crearObreros     = tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=3', 'CREAR');
$crearAlgunPers   = ($crearDocentes || $crearAdmins || $crearObreros);

$editarDocentes   = tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=1', 'EDITAR');
$editarAdmins     = tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=2', 'EDITAR');
$editarObreros    = tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=3', 'EDITAR');

$verOrganigrama   = tienePermisoVista($pdo, $uid, '/Pages/organigrama.php', 'LEER');
$verAsistencias   = tienePermisoVista($pdo, $uid, '/Pages/asistencias.php', 'LEER');
$crearAsistencias = tienePermisoVista($pdo, $uid, '/Pages/asistencias.php', 'CREAR');
$verCronograma    = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'LEER');
$verDocumentos    = tienePermisoVista($pdo, $uid, '/Pages/documentos.php', 'LEER');
$crearDocumentos  = tienePermisoVista($pdo, $uid, '/Pages/documentos.php', 'CREAR');
$verAuditoria     = tienePermisoVista($pdo, $uid, '/Pages/historial.php', 'LEER');

// 3. CONSULTAS A LAS VISTAS SQL ANALÍTICAS (FILTRADAS POR RBAC)
$catsRaw = $pdo->query("SELECT tipo_id AS id, categoria AS nombre, total_activos AS total FROM vw_resumen_personal_categoria")->fetchAll(PDO::FETCH_ASSOC);
$qDocentesTotal = 0; $qAdminsTotal = 0; $qObrerosTotal = 0;
foreach ($catsRaw as $c) {
    if ((int)$c['id'] === 1) $qDocentesTotal = (int)$c['total'];
    if ((int)$c['id'] === 2) $qAdminsTotal   = (int)$c['total'];
    if ((int)$c['id'] === 3) $qObrerosTotal  = (int)$c['total'];
}
$totalActivosGlobal = $qDocentesTotal + $qAdminsTotal + $qObrerosTotal;

$qDocentes = $verDocentes ? $qDocentesTotal : 0;
$qAdmins   = $verAdmins   ? $qAdminsTotal   : 0;
$qObreros  = $verObreros  ? $qObrerosTotal  : 0;
$totalActivosVisibles = $qDocentes + $qAdmins + $qObreros;

$baseCalc = max($totalActivosVisibles, 1);
$pctDoc = round(($qDocentes / $baseCalc) * 100, 1);
$pctAdm = round(($qAdmins   / $baseCalc) * 100, 1);
$pctObr = round(($qObreros  / $baseCalc) * 100, 1);

$estadosRaw = [];
$totalPlantel = 0;
if ($verAlgunPersonal) {
    $phTipos = implode(',', array_fill(0, count($tiposPermitidos), '?'));
    $stmtEst = $pdo->prepare("
        SELECT p.estado_laboral, COUNT(DISTINCT p.id) AS total
        FROM personal p
        INNER JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        INNER JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
        WHERE c.cat_tipo_personal_id IN ($phTipos)
        GROUP BY p.estado_laboral
    ");
    $stmtEst->execute($tiposPermitidos);
    $estadosRaw = $stmtEst->fetchAll(PDO::FETCH_KEY_PAIR);
    $totalPlantel = array_sum($estadosRaw);
}

$asistHoy = $verAsistencias
    ? $pdo->query("SELECT estado_asistencia, total FROM vw_asistencia_hoy")->fetchAll(PDO::FETCH_KEY_PAIR)
    : [];
$hoyPresentes = (int)($asistHoy['Presente'] ?? 0);
$hoyRetardos  = (int)($asistHoy['Retardo'] ?? 0);
$hoyAusentes  = (int)($asistHoy['Ausente'] ?? 0);

$totalDocs = 0; $docsMB = '0.00';
if ($verDocumentos) {
    $docStats  = $pdo->query("SELECT total_documentos, total_bytes FROM vw_documentos_resumen")->fetch();
    $totalDocs = (int)($docStats['total_documentos'] ?? 0);
    $docsMB    = number_format(($docStats['total_bytes'] ?? 0) / 1048576, 2);
}

$cumpleaneros = [];
if ($verAlgunPersonal) {
    $phTipos = implode(',', array_fill(0, count($tiposPermitidos), '?'));
    $stmtCumple = $pdo->prepare("
        SELECT p.id, p.nombres, p.apellidos, p.fecha_nacimiento, DAY(p.fecha_nacimiento) as dia,
               MAX(c.nombre) as cargo, MAX(c.cat_tipo_personal_id) as tipo_personal_id
        FROM personal p
        INNER JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        INNER JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
        WHERE p.fecha_nacimiento IS NOT NULL 
          AND MONTH(p.fecha_nacimiento) = MONTH(CURDATE())
          AND p.estado_laboral = 'Activo'
          AND c.cat_tipo_personal_id IN ($phTipos)
        GROUP BY p.id, p.nombres, p.apellidos, p.fecha_nacimiento
        ORDER BY DAY(p.fecha_nacimiento) ASC
    ");
    $stmtCumple->execute($tiposPermitidos);
    $cumpleaneros = $stmtCumple->fetchAll();
}

$proximosEventos = $verCronograma
    ? $pdo->query("SELECT * FROM cronograma_eventos WHERE fecha >= CURDATE() ORDER BY fecha ASC, hora_inicio ASC LIMIT 4")->fetchAll()
    : [];

$ultimasAuditorias = $verAuditoria
    ? $pdo->query("SELECT a.*, u.nombre AS username FROM auditoria_logs a LEFT JOIN usuario u ON a.usuario_id = u.id ORDER BY a.fecha_hora DESC LIMIT 5")->fetchAll()
    : [];

$perfil = obtenerPerfilSeguridad($pdo, $uid);

$kpisVisibles = ($verAlgunPersonal ? 1 : 0) + ($verAsistencias ? 1 : 0) + ($verDocumentos ? 1 : 0) + ($verCronograma ? 1 : 0);
$claseColKpi = 'col-md-6 col-xl-3';
if ($kpisVisibles === 1) $claseColKpi = 'col-12';
elseif ($kpisVisibles === 2) $claseColKpi = 'col-md-6';
elseif ($kpisVisibles === 3) $claseColKpi = 'col-md-4';

$widgetsVisibles = ($verAlgunPersonal ? 1 : 0) + ($verCronograma ? 1 : 0) + ($verAuditoria ? 1 : 0);
$claseColWidget = 'col-lg-4';
if ($widgetsVisibles === 1) $claseColWidget = 'col-12';
elseif ($widgetsVisibles === 2) $claseColWidget = 'col-lg-6';

include '../Includes/header.php'; 
include '../Includes/sidebar.php'; 
?>

<style>
.dash-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
.dash-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.08) !important; }
.quick-btn { transition: all 0.2s ease; }
.quick-btn:hover { transform: translateY(-2px); }
</style>

<!-- CABECERA DE BIENVENIDA -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-speedometer2 me-2 text-primary"></i>Panel Ejecutivo RRHH
        </h2>
        <p class="text-muted small mb-0">
            Bienvenido, <strong><?= htmlspecialchars($_SESSION['admin_user'] ?? 'Usuario') ?></strong>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">
                <i class="bi bi-shield-check me-1"></i><?= htmlspecialchars($perfil['rol_nombre'] ?? ($_SESSION['rol_nombre'] ?? 'Usuario')) ?>
            </span>
            · Hoy es <?= date('d/m/Y') ?>
        </p>
    </div>

    <!-- ACCESOS RÁPIDOS ADAPTADOS AL ROL -->
    <div class="d-flex flex-wrap gap-2">
        <?php if ($verAsistencias && $crearAsistencias): ?>
        <a href="asistencias.php" class="btn btn-success btn-sm rounded-pill px-3 fw-bold shadow-sm quick-btn">
            <i class="bi bi-lightning-charge-fill me-1"></i> Marcar Asistencia
        </a>
        <?php endif; ?>

        <?php if ($crearAlgunPers): ?>
        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold shadow-sm quick-btn" data-bs-toggle="modal" data-bs-target="#modalElegirTipoPersonal">
            <i class="bi bi-person-plus-fill me-1"></i> Nuevo Personal
        </button>
        <?php endif; ?>

        <?php if ($verDocumentos && $crearDocumentos): ?>
        <a href="documentos.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold shadow-sm quick-btn">
            <i class="bi bi-cloud-arrow-up-fill me-1"></i> Subir Archivo
        </a>
        <?php endif; ?>

        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold shadow-sm quick-btn" onclick="abrirModalBusquedaAvanzada()">
            <i class="bi bi-search me-1"></i> Buscar (Ctrl+K)
        </button>
    </div>
</div>

<!-- 1. KPIs PRINCIPALES (FILTRADOS POR PERMISO) -->
<?php if ($kpisVisibles > 0): ?>
<div class="row g-3 mb-4">
    <?php if ($verAlgunPersonal): ?>
    <div class="<?= $claseColKpi ?>">
        <div class="card border-0 shadow-sm rounded-4 h-100 dash-card border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-bold text-uppercase">Personal Activo</span>
                        <h2 class="fw-black mb-1 mt-1"><?= $totalActivosVisibles ?></h2>
                    </div>
                    <div class="icon-circle bg-primary-subtle text-primary"><i class="bi bi-people-fill fs-4"></i></div>
                </div>
                <div class="small text-muted mt-2 d-flex flex-wrap gap-1">
                    <?php if ($verDocentes): ?><span class="badge bg-primary-subtle text-primary">Doc: <?= $qDocentes ?></span><?php endif; ?>
                    <?php if ($verAdmins): ?><span class="badge bg-success-subtle text-success">Adm: <?= $qAdmins ?></span><?php endif; ?>
                    <?php if ($verObreros): ?><span class="badge bg-warning-subtle text-warning-emphasis">Obr: <?= $qObreros ?></span><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($verAsistencias): ?>
    <div class="<?= $claseColKpi ?>">
        <div class="card border-0 shadow-sm rounded-4 h-100 dash-card border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-bold text-uppercase">Asistencia de Hoy</span>
                        <h2 class="fw-black mb-1 mt-1"><?= $hoyPresentes + $hoyRetardos ?> <small class="fs-6 text-muted fw-normal">/ <?= $totalActivosGlobal ?></small></h2>
                    </div>
                    <div class="icon-circle bg-success-subtle text-success"><i class="bi bi-person-check-fill fs-4"></i></div>
                </div>
                <div class="small text-muted mt-2">
                    <span class="text-success fw-bold"><?= $hoyPresentes ?> Presentes</span> · 
                    <span class="text-warning fw-bold"><?= $hoyRetardos ?> Retardos</span> · 
                    <span class="text-danger fw-bold"><?= $hoyAusentes ?> Aus.</span>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($verDocumentos): ?>
    <div class="<?= $claseColKpi ?>">
        <div class="card border-0 shadow-sm rounded-4 h-100 dash-card border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-bold text-uppercase">Archivo Digital</span>
                        <h2 class="fw-black mb-1 mt-1"><?= $totalDocs ?></h2>
                    </div>
                    <div class="icon-circle bg-info-subtle text-info"><i class="bi bi-folder2-open fs-4"></i></div>
                </div>
                <div class="small text-muted mt-2">
                    <i class="bi bi-hdd me-1"></i> <?= $docsMB ?> MB almacenados
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($verCronograma): ?>
    <div class="<?= $claseColKpi ?>">
        <div class="card border-0 shadow-sm rounded-4 h-100 dash-card border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small fw-bold text-uppercase">Próximos Eventos</span>
                        <h2 class="fw-black mb-1 mt-1"><?= count($proximosEventos) ?></h2>
                    </div>
                    <div class="icon-circle bg-warning-subtle text-warning-emphasis"><i class="bi bi-calendar-event-fill fs-4"></i></div>
                </div>
                <div class="small text-muted mt-2">
                    <a href="cronograma.php" class="text-decoration-none fw-bold">Ver agenda institucional <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- 2. GRÁFICA ESTADÍSTICA Y SITUACIÓN LABORAL (SOLO SI PUEDE CONSULTAR PERSONAL) -->
<?php if ($verAlgunPersonal): ?>
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-transparent border-0 pt-3 pb-0">
                <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart-fill me-2 text-primary"></i>Distribución del Personal Activo</h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center justify-content-xl-around flex-wrap gap-3">
                <?php
                $offDoc = 25;
                $offAdm = (125 - $pctDoc) % 100;
                $offObr = (125 - ($pctDoc + $pctAdm)) % 100;
                ?>
                <div class="position-relative flex-shrink-0" style="width: 155px; height: 155px;">
                    <svg viewBox="0 0 42 42" class="w-100 h-100">
                        <circle cx="21" cy="21" r="15.9154943" fill="transparent" stroke="var(--bs-secondary-bg)" stroke-width="5"></circle>
                        <?php if ($totalActivosVisibles > 0): ?>
                            <?php if ($verDocentes): ?><circle cx="21" cy="21" r="15.9154943" fill="transparent" stroke="#0d6efd" stroke-width="5" stroke-dasharray="<?= $pctDoc ?> <?= 100 - $pctDoc ?>" stroke-dashoffset="<?= $offDoc ?>"></circle><?php endif; ?>
                            <?php if ($verAdmins): ?><circle cx="21" cy="21" r="15.9154943" fill="transparent" stroke="#198754" stroke-width="5" stroke-dasharray="<?= $pctAdm ?> <?= 100 - $pctAdm ?>" stroke-dashoffset="<?= $offAdm ?>"></circle><?php endif; ?>
                            <?php if ($verObreros): ?><circle cx="21" cy="21" r="15.9154943" fill="transparent" stroke="#ffc107" stroke-width="5" stroke-dasharray="<?= $pctObr ?> <?= 100 - $pctObr ?>" stroke-dashoffset="<?= $offObr ?>"></circle><?php endif; ?>
                        <?php endif; ?>
                    </svg>
                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                        <div class="fw-black fs-3 lh-1"><?= $totalActivosVisibles ?></div>
                        <small class="text-muted" style="font-size: 0.7rem;">Activos</small>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2 flex-grow-1" style="min-width: 225px; max-width: 300px;">
                    <?php if ($verDocentes): ?>
                    <a href="personal.php?tipo=1" class="text-decoration-none text-body d-flex justify-content-between align-items-center gap-3 px-3 py-2 rounded-3 bg-body-tertiary">
                        <span class="text-nowrap"><span class="badge bg-primary me-2">&nbsp;</span>Docentes</span>
                        <strong class="text-nowrap"><?= $qDocentes ?> (<?= $pctDoc ?>%)</strong>
                    </a>
                    <?php endif; ?>

                    <?php if ($verAdmins): ?>
                    <a href="personal.php?tipo=2" class="text-decoration-none text-body d-flex justify-content-between align-items-center gap-3 px-3 py-2 rounded-3 bg-body-tertiary">
                        <span class="text-nowrap"><span class="badge bg-success me-2">&nbsp;</span>Administrativos</span>
                        <strong class="text-nowrap"><?= $qAdmins ?> (<?= $pctAdm ?>%)</strong>
                    </a>
                    <?php endif; ?>

                    <?php if ($verObreros): ?>
                    <a href="personal.php?tipo=3" class="text-decoration-none text-body d-flex justify-content-between align-items-center gap-3 px-3 py-2 rounded-3 bg-body-tertiary">
                        <span class="text-nowrap"><span class="badge bg-warning me-2">&nbsp;</span>Obreros</span>
                        <strong class="text-nowrap"><?= $qObreros ?> (<?= $pctObr ?>%)</strong>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-transparent border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-fill me-2 text-success"></i>Situación Laboral de la Nómina (Total: <?= $totalPlantel ?>)</h6>
                <?php if ($verOrganigrama): ?>
                <a href="organigrama.php" class="small text-decoration-none fw-bold">Ver Organigrama <i class="bi bi-diagram-3"></i></a>
                <?php endif; ?>
            </div>
            <div class="card-body d-flex flex-column justify-content-center gap-3">
                <?php
                $listaEst = [
                    'Activo'   => ['color' => 'bg-success',  'icono' => 'bi-check-circle-fill'],
                    'Permiso'  => ['color' => 'bg-info',     'icono' => 'bi-calendar-check'],
                    'Reposo'   => ['color' => 'bg-warning',  'icono' => 'bi-heart-pulse'],
                    'Jubilado' => ['color' => 'bg-secondary','icono' => 'bi-award'],
                    'Inactivo' => ['color' => 'bg-danger',   'icono' => 'bi-x-circle']
                ];
                $basePlantel = max($totalPlantel, 1);
                foreach ($listaEst as $nomEst => $cfg):
                    $cant = (int)($estadosRaw[$nomEst] ?? 0);
                    $porc = round(($cant / $basePlantel) * 100);
                ?>
                <div>
                    <div class="d-flex justify-content-between small fw-bold mb-1">
                        <span><i class="bi <?= $cfg['icono'] ?> me-1"></i> <?= $nomEst ?></span>
                        <span><?= $cant ?> trabajadores (<?= $porc ?>%)</span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar <?= $cfg['color'] ?> rounded-pill" style="width: <?= $porc ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 3. WIDGETS INFERIORES ADAPTADOS POR PERMISO -->
<?php if ($widgetsVisibles > 0): ?>
<div class="row g-3">
    <?php if ($verAlgunPersonal): ?>
    <div class="<?= $claseColWidget ?>">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-transparent border-0 pt-3 pb-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-cake2-fill me-2 text-danger"></i>Cumpleañeros del Mes</h6>
            </div>
            <div class="card-body pt-0" style="max-height: 260px; overflow-y: auto;">
                <?php if (count($cumpleaneros) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($cumpleaneros as $cp): 
                            $esHoy = ((int)$cp['dia'] === (int)date('j'));
                            $tPers = (int)($cp['tipo_personal_id'] ?? 1);
                            $puedeIr = ($tPers === 1 && $editarDocentes) || ($tPers === 2 && $editarAdmins) || ($tPers === 3 && $editarObreros);
                        ?>
                        <?php if ($puedeIr): ?>
                        <a href="personal.php?tipo=<?= $tPers ?>&auto_edit=<?= (int)$cp['id'] ?>" class="list-group-item list-group-item-action px-2 py-2 d-flex justify-content-between align-items-center border-0 rounded-3 mb-1 <?= $esHoy ? 'bg-danger-subtle' : '' ?>">
                        <?php else: ?>
                        <div class="list-group-item px-2 py-2 d-flex justify-content-between align-items-center border-0 rounded-3 mb-1 <?= $esHoy ? 'bg-danger-subtle' : '' ?>">
                        <?php endif; ?>
                            <div>
                                <div class="fw-bold small"><?= htmlspecialchars($cp['nombres'] . ' ' . $cp['apellidos']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($cp['cargo'] ?? 'Personal') ?></small>
                            </div>
                            <span class="badge <?= $esHoy ? 'bg-danger' : 'bg-body-secondary text-body border' ?> rounded-pill">
                                <?= $esHoy ? '🎂 ¡Hoy!' : 'Día ' . (int)$cp['dia'] ?>
                            </span>
                        <?= $puedeIr ? '</a>' : '</div>' ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4 small">
                        <i class="bi bi-balloon fs-2 opacity-25 d-block mb-1"></i>No hay cumpleaños registrados este mes.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($verCronograma): ?>
    <div class="<?= $claseColWidget ?>">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-transparent border-0 pt-3 pb-2 d-flex justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-week-fill me-2 text-warning"></i>Agenda Próxima</h6>
                <a href="cronograma.php" class="small text-decoration-none">Ver todo</a>
            </div>
            <div class="card-body pt-0">
                <?php if (count($proximosEventos) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($proximosEventos as $ev): ?>
                        <a href="cronograma.php?fecha_filtro=<?= urlencode($ev['fecha']) ?>" class="list-group-item list-group-item-action px-2 py-2 border-0 rounded-3 mb-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small text-truncate me-2"><?= htmlspecialchars($ev['titulo']) ?></strong>
                                <span class="badge bg-warning-subtle text-warning-emphasis border"><?= date('d/M', strtotime($ev['fecha'])) ?></span>
                            </div>
                            <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($ev['hora_inicio'])) ?></small>
                        </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4 small">
                        <i class="bi bi-calendar-check fs-2 opacity-25 d-block mb-1"></i>Agenda despejada para los próximos días.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($verAuditoria): ?>
    <div class="<?= $claseColWidget ?>">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-transparent border-0 pt-3 pb-2 d-flex justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-activity me-2 text-info"></i>Actividad Reciente</h6>
                <a href="historial.php" class="small text-decoration-none">Historial</a>
            </div>
            <div class="card-body pt-0">
                <?php if (count($ultimasAuditorias) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($ultimasAuditorias as $aud): ?>
                        <div class="list-group-item px-1 py-2 border-bottom border-light-subtle bg-transparent">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-bold text-primary"><?= htmlspecialchars($aud['accion']) ?> · <?= htmlspecialchars($aud['tabla_afectada']) ?></span>
                                <small class="text-muted"><?= date('d/m H:i', strtotime($aud['fecha_hora'])) ?></small>
                            </div>
                            <div class="small text-muted text-truncate" title="<?= htmlspecialchars($aud['detalle'] ?? '') ?>">
                                <?= htmlspecialchars($aud['detalle'] ?? $aud['accion']) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4 small">Sin actividad registrada.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- MODAL: ELEGIR TIPO DE PERSONAL (SOLO MUESTRA CATEGORÍAS DONDE TENGA PERMISO CREAR) -->
<?php if ($crearAlgunPers): 
    $cantCrear = ($crearDocentes ? 1 : 0) + ($crearAdmins ? 1 : 0) + ($crearObreros ? 1 : 0);
    $colCrear = ($cantCrear === 1) ? 'col-12' : (($cantCrear === 2) ? 'col-6' : 'col-4');
?>
<div class="modal fade" id="modalElegirTipoPersonal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>¿Qué tipo de personal deseas registrar?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary p-4">
                <div class="row g-3 text-center justify-content-center">
                    <?php if ($crearDocentes): ?>
                    <div class="<?= $colCrear ?>">
                        <a href="personal.php?tipo=1&nuevo=1" class="btn btn-outline-primary w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3 rounded-4 shadow-sm bg-body" style="aspect-ratio: 1 / 1;">
                            <div class="icon-circle bg-primary-subtle text-primary mb-2" style="width: 52px; height: 52px;"><i class="bi bi-book-fill fs-3"></i></div>
                            <span class="fw-bold small">Docente</span>
                        </a>
                    </div>
                    <?php endif; ?>
                    <?php if ($crearAdmins): ?>
                    <div class="<?= $colCrear ?>">
                        <a href="personal.php?tipo=2&nuevo=1" class="btn btn-outline-success w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3 rounded-4 shadow-sm bg-body" style="aspect-ratio: 1 / 1;">
                            <div class="icon-circle bg-success-subtle text-success mb-2" style="width: 52px; height: 52px;"><i class="bi bi-pc-display fs-3"></i></div>
                            <span class="fw-bold small">Administrativo</span>
                        </a>
                    </div>
                    <?php endif; ?>
                    <?php if ($crearObreros): ?>
                    <div class="<?= $colCrear ?>">
                        <a href="personal.php?tipo=3&nuevo=1" class="btn btn-outline-warning w-100 h-100 d-flex flex-column justify-content-center align-items-center p-3 rounded-4 shadow-sm bg-body" style="aspect-ratio: 1 / 1;">
                            <div class="icon-circle bg-warning-subtle text-warning-emphasis mb-2" style="width: 52px; height: 52px;"><i class="bi bi-tools fs-3"></i></div>
                            <span class="fw-bold small">Obrero</span>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../Includes/footer.php'; ?>