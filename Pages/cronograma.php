<?php
require_once '../PHP/connection.php';

// 1. PROTECCIÓN RBAC DE LA VISTA (HTTP 403)
exigirAccesoVista($pdo, '/Pages/cronograma.php', 'LEER');
$uid = $_SESSION['admin_id'] ?? 0;

$puedeCrear    = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'CREAR');
$puedeEditar   = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'EDITAR');
$puedeEliminar = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'ELIMINAR');

// 2. PROCESAMIENTO POST CON VALIDACIÓN CSRF Y RBAC (HTTP 403)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCSRF();
    $a = $_POST['accion'] ?? '';

    try {
        $pdo->beginTransaction();

        if ($a === 'crear' || $a === 'editar') {
            if ($a === 'crear' && !$puedeCrear) {
                $pdo->rollBack(); http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para crear actividades en el cronograma.");
            }
            if ($a === 'editar' && !$puedeEditar) {
                $pdo->rollBack(); http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para editar actividades en el cronograma.");
            }

            $titulo      = trim($_POST['titulo'] ?? '');
            $fecha       = trim($_POST['fecha'] ?? '');
            $hora_inicio = trim($_POST['hora_inicio'] ?? '');
            $hora_fin    = trim($_POST['hora_fin'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');

            if ($titulo === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || $hora_inicio === '' || $hora_fin === '' || $hora_fin < $hora_inicio) {
                $pdo->rollBack();
                $fRed = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : date('Y-m-d');
                header("Location: cronograma.php?fecha_filtro=" . urlencode($fRed) . "&msg=error_datos");
                exit;
            }

            $involucrados = array_unique(array_filter(array_map('intval', $_POST['involucrados'] ?? []), fn($v) => $v > 0));

            if ($a === 'crear') {
                $pdo->prepare("INSERT INTO cronograma_eventos (fecha, hora_inicio, hora_fin, titulo, descripcion, usuario_id) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$fecha, $hora_inicio, $hora_fin, $titulo, $descripcion, $uid ?: null]);
                $evento_id = (int)$pdo->lastInsertId();

                if (!empty($involucrados)) {
                    $stmtPart = $pdo->prepare("INSERT IGNORE INTO cronograma_participantes (evento_id, personal_id) VALUES (?, ?)");
                    foreach ($involucrados as $p_id) $stmtPart->execute([$evento_id, $p_id]);
                }
                registrarHistorial($pdo, 'Cronograma', 'CREAR', "Creó actividad: $titulo.", $evento_id);
                $pdo->commit();
                header("Location: cronograma.php?fecha_filtro=" . urlencode($fecha) . "&msg=creado");
                exit;
            } else {
                $id = intval($_POST['id'] ?? 0);
                if ($id <= 0) {
                    $pdo->rollBack();
                    header("Location: cronograma.php?fecha_filtro=" . urlencode($fecha) . "&msg=error_datos");
                    exit;
                }
                $pdo->prepare("UPDATE cronograma_eventos SET fecha=?, hora_inicio=?, hora_fin=?, titulo=?, descripcion=? WHERE id=?")
                    ->execute([$fecha, $hora_inicio, $hora_fin, $titulo, $descripcion, $id]);

                $pdo->prepare("DELETE FROM cronograma_participantes WHERE evento_id=?")->execute([$id]);
                if (!empty($involucrados)) {
                    $stmtPart = $pdo->prepare("INSERT IGNORE INTO cronograma_participantes (evento_id, personal_id) VALUES (?, ?)");
                    foreach ($involucrados as $p_id) $stmtPart->execute([$id, $p_id]);
                }
                registrarHistorial($pdo, 'Cronograma', 'ACTUALIZAR', "Actualizó actividad: $titulo.", $id);
                $pdo->commit();
                header("Location: cronograma.php?fecha_filtro=" . urlencode($fecha) . "&msg=editado");
                exit;
            }
        } elseif ($a === 'eliminar') {
            if (!$puedeEliminar) {
                $pdo->rollBack(); http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para eliminar actividades del cronograma.");
            }
            $id = intval($_POST['id'] ?? 0);
            $fechaRetorno = $_POST['fecha_filtro'] ?? ($_GET['fecha_filtro'] ?? date('Y-m-d'));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRetorno)) $fechaRetorno = date('Y-m-d');

            if ($id > 0) {
                $pdo->prepare("DELETE FROM cronograma_eventos WHERE id=?")->execute([$id]);
                registrarHistorial($pdo, 'Cronograma', 'ELIMINAR', "Eliminó actividad #$id.", $id);
            }
            $pdo->commit();
            header("Location: cronograma.php?fecha_filtro=" . urlencode($fechaRetorno) . "&msg=eliminado");
            exit;
        }
        $pdo->rollBack();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Error DB: " . htmlspecialchars($e->getMessage()));
    }
}

$fechaFiltro = $_GET['fecha_filtro'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFiltro)) $fechaFiltro = date('Y-m-d');

$ayer   = date('Y-m-d', strtotime($fechaFiltro . ' -1 day'));
$manana = date('Y-m-d', strtotime($fechaFiltro . ' +1 day'));
$hoy    = date('Y-m-d');

$actividades = $pdo->prepare("
    SELECT e.*, 
    (SELECT GROUP_CONCAT(CONCAT(p.apellidos, ' ', p.nombres) SEPARATOR '||') 
     FROM cronograma_participantes cp JOIN personal p ON cp.personal_id = p.id 
     WHERE cp.evento_id = e.id) as lista_nombres,
    (SELECT GROUP_CONCAT(cp.personal_id) FROM cronograma_participantes cp WHERE cp.evento_id = e.id) as lista_ids
    FROM cronograma_eventos e 
    WHERE e.fecha = ? ORDER BY e.hora_inicio ASC
");
$actividades->execute([$fechaFiltro]);
$datos = $actividades->fetchAll();

$todo_personal = ($puedeCrear || $puedeEditar)
    ? $pdo->query("SELECT id, CONCAT(apellidos, ', ', nombres) as nombre FROM personal WHERE estado_laboral = 'Activo' ORDER BY apellidos ASC")->fetchAll()
    : [];

$dia_inicio = date('Y-m-d', strtotime($fechaFiltro . ' -3 days'));
$dia_fin    = date('Y-m-d', strtotime($fechaFiltro . ' +3 days'));

$stmtSemCron = $pdo->prepare("SELECT fecha, COUNT(*) as total_eventos FROM cronograma_eventos WHERE fecha BETWEEN ? AND ? GROUP BY fecha");
$stmtSemCron->execute([$dia_inicio, $dia_fin]);
$eventosSemaforo = [];
foreach ($stmtSemCron->fetchAll(PDO::FETCH_ASSOC) as $ec) $eventosSemaforo[$ec['fecha']] = $ec['total_eventos'];

include '../Includes/header.php'; include '../Includes/sidebar.php';
?>

<style>
.agenda-row { display: flex; margin-bottom: 1.5rem; position: relative; }
.agenda-time { width: 120px; text-align: right; padding-right: 1.5rem; border-right: 3px solid var(--bs-primary); font-weight: 800; color: var(--bs-primary); flex-shrink: 0; }
.agenda-time small { display: block; font-weight: 500; color: var(--bs-secondary); font-size: 0.8rem; }
.agenda-card { flex-grow: 1; margin-left: 1.5rem; background: var(--bs-body-tertiary); border-radius: 1rem; padding: 1.5rem; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border: 1px solid var(--bs-border-color); position: relative; transition: transform 0.2s; }
.agenda-card:hover { transform: scale(1.01); border-color: var(--bs-primary); }
.agenda-card::before { content: ''; position: absolute; left: -1.5rem; top: 1.2rem; width: 15px; height: 3px; background: var(--bs-primary); }
.day-card { transition: all 0.2s ease-in-out; border-radius: 12px; min-width: 105px; }
.day-card:hover { transform: translateY(-3px); }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-calendar2-event me-2 text-primary"></i> Agenda Diaria</h2>
        <p class="text-muted small mb-0">Eventos y actividades programadas para la fecha.</p>
    </div>
    <?php if ($puedeCrear): ?>
    <button class="btn btn-primary shadow-sm rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalRegistro" onclick="limpiarModalCronograma()">
        <i class="bi bi-plus-lg me-1"></i> Nueva Actividad
    </button>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php
    $alertasCron = [
        'creado'      => ['success', 'Actividad registrada correctamente en el cronograma.'],
        'editado'     => ['info',    'Actividad actualizada correctamente.'],
        'eliminado'   => ['danger',  'Actividad eliminada del cronograma.'],
        'error_datos' => ['warning', 'Verifica que el título, la fecha y el rango horario (fin >= inicio) sean válidos.']
    ];
    if (isset($alertasCron[$_GET['msg']])): $ac = $alertasCron[$_GET['msg']]; ?>
        <div class="alert alert-<?= $ac[0] ?> alert-dismissible fade show shadow-sm py-2">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $ac[1] ?>
            <button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="card shadow-sm border-0 rounded-4 mb-4 bg-body-tertiary">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="btn-group shadow-sm">
                <a href="?fecha_filtro=<?= urlencode($ayer) ?>" class="btn btn-outline-secondary btn-sm px-3 fw-bold"><i class="bi bi-arrow-left me-1"></i> Anterior</a>
                <a href="?fecha_filtro=<?= urlencode($hoy) ?>" class="btn btn-outline-primary btn-sm px-3 fw-bold <?= ($fechaFiltro == $hoy) ? 'active' : '' ?>"><i class="bi bi-calendar-check me-1"></i> Hoy</a>
                <a href="?fecha_filtro=<?= urlencode($manana) ?>" class="btn btn-outline-secondary btn-sm px-3 fw-bold">Siguiente <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
            <form method="GET" class="d-flex align-items-center gap-2 m-0">
                <span class="small fw-bold text-muted"><i class="bi bi-calendar3 me-1"></i>Ir a fecha:</span>
                <input type="date" name="fecha_filtro" class="form-control form-control-sm shadow-sm" value="<?= htmlspecialchars($fechaFiltro) ?>" onchange="this.form.submit()" style="width: 155px;">
            </form>
        </div>

        <div class="d-flex overflow-auto gap-2 text-center pb-1">
            <?php 
            for ($i = -3; $i <= 3; $i++): 
                $diaActual = date('Y-m-d', strtotime($fechaFiltro . " $i day"));
                $esSeleccionado = ($diaActual == $fechaFiltro);
                $esHoy = ($diaActual == $hoy);
                $cantEventos = $eventosSemaforo[$diaActual] ?? 0;
                $diasEsp = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
                $nombreDia = $diasEsp[date('w', strtotime($diaActual))];
                $fechaNum = date('d/m', strtotime($diaActual));
            ?>
            <a href="?fecha_filtro=<?= urlencode($diaActual) ?>" class="day-card text-decoration-none flex-fill p-2 border <?= $esSeleccionado ? 'border-primary border-2 bg-primary text-white shadow' : 'bg-body border-secondary-subtle text-body' ?>">
                <span class="small fw-bold <?= $esSeleccionado ? 'text-white' : ($esHoy ? 'text-primary' : 'text-muted') ?>"><?= $nombreDia ?> <?= $esHoy ? '★' : '' ?></span>
                <h6 class="mb-2 fw-black <?= $esSeleccionado ? 'text-white' : '' ?>"><?= $fechaNum ?></h6>
                <div class="d-flex justify-content-center align-items-center" style="min-height: 14px;">
                    <?php if ($cantEventos > 0): ?>
                        <span class="badge <?= $esSeleccionado ? 'bg-white text-primary' : 'bg-primary' ?> rounded-pill px-2" style="font-size:0.65rem;"><?= $cantEventos ?> <?= $cantEventos === 1 ? 'actividad' : 'actividades' ?></span>
                    <?php else: ?>
                        <span class="text-muted" style="font-size: 0.65rem;">Libre</span>
                    <?php endif; ?>
                </div>
            </a>
            <?php endfor; ?>
        </div>
    </div>
</div>

<div class="container-fluid px-0 mt-3">
    <?php if (count($datos) > 0): ?>
        <?php foreach ($datos as $d): ?>
        <div class="agenda-row">
            <div class="agenda-time">
                <?= date('h:i A', strtotime($d['hora_inicio'])) ?>
                <small>Hasta <?= date('h:i A', strtotime($d['hora_fin'])) ?></small>
            </div>
            <div class="agenda-card">
                <div class="d-flex justify-content-between align-items-start">
                    <h4 class="fw-bold mb-2 text-body"><?= htmlspecialchars($d['titulo']) ?></h4>
                    <?php if ($puedeEditar || $puedeEliminar): ?>
                    <div class="d-flex align-items-center">
                        <?php if ($puedeEditar): ?>
                        <button type="button" class="btn btn-sm text-warning border-0 p-0 fs-5 me-2" onclick='cargarEdicionCronograma(<?= htmlspecialchars(json_encode($d), ENT_QUOTES, 'UTF-8') ?>)' title="Editar actividad"><i class="bi bi-pencil-fill"></i></button>
                        <?php endif; ?>
                        <?php if ($puedeEliminar): ?>
                        <form action="" method="POST" onsubmit="return confirm('¿Borrar actividad?');">
                            <?= campoCSRF() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                            <input type="hidden" name="fecha_filtro" value="<?= htmlspecialchars($fechaFiltro) ?>">
                            <button class="btn btn-sm text-danger border-0 p-0 fs-5" title="Eliminar"><i class="bi bi-x-circle-fill"></i></button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <p class="text-muted mb-3"><?= htmlspecialchars($d['descripcion']) ?: 'Sin descripción detallada.' ?></p>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <i class="bi bi-people text-secondary"></i>
                    <?php 
                    if ($d['lista_nombres']) {
                        foreach (explode('||', $d['lista_nombres']) as $inv) echo "<span class='badge bg-primary-subtle text-primary border rounded-pill'>" . htmlspecialchars($inv) . "</span>";
                    } else { echo "<span class='text-muted small'>Público General</span>"; }
                    ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="text-center py-5 opacity-50">
            <i class="bi bi-calendar2-check fs-1 mb-2 d-block text-muted"></i>
            <h4>Día Despejado</h4>
            <p>No hay eventos registrados para el <?= date('d/m/Y', strtotime($fechaFiltro)) ?>.</p>
        </div>
    <?php endif; ?>
</div>

<?php if ($puedeCrear || $puedeEditar): ?>
<div class="modal fade" id="modalRegistro" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="cronModalTitulo">Agregar Actividad</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
    </div>
    <form action="" method="POST"><div class="modal-body">
        <?= campoCSRF() ?>
        <input type="hidden" name="accion" id="cron_accion" value="crear">
        <input type="hidden" name="id" id="cron_id">
        <div class="mb-3"><label class="form-label small fw-bold">Título</label><input type="text" name="titulo" id="cron_titulo" class="form-control" maxlength="150" required></div>
        <div class="row mb-3"><div class="col-md-6"><label class="form-label small fw-bold">Inicio</label><input type="time" name="hora_inicio" id="cron_inicio" class="form-control" required></div><div class="col-md-6"><label class="form-label small fw-bold">Fin</label><input type="time" name="hora_fin" id="cron_fin" class="form-control" required></div></div>
        <div class="mb-3"><label class="form-label small fw-bold">Fecha</label><input type="date" name="fecha" id="cron_fecha" class="form-control" value="<?= htmlspecialchars($fechaFiltro) ?>" required></div>
        <div class="mb-3">
            <label class="form-label small fw-bold">Vincular Personal</label>
            <select name="involucrados[]" id="cron_involucrados" class="form-select" multiple size="4">
                <?php foreach ($todo_personal as $p): ?><option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option><?php endforeach; ?>
            </select>
            <small class="text-muted d-block mt-1">Mantenga presionada la tecla Ctrl para seleccionar varios.</small>
        </div>
        <div class="mb-3"><label class="form-label small fw-bold">Notas</label><textarea name="descripcion" id="cron_descripcion" class="form-control" rows="2"></textarea></div>
    </div><div class="modal-footer"><button type="submit" class="btn btn-primary w-100 fw-bold">Guardar Actividad</button></div></form>
</div></div></div>
<?php endif; ?>

<script>
const PUEDE_CREAR_CRON = <?= $puedeCrear ? 'true' : 'false' ?>;
const PUEDE_EDITAR_CRON = <?= $puedeEditar ? 'true' : 'false' ?>;

function limpiarModalCronograma() {
    if (!PUEDE_CREAR_CRON || !document.getElementById('cron_accion')) return;
    document.getElementById('cronModalTitulo').innerText = 'Agregar Actividad';
    document.getElementById('cron_accion').value = 'crear';
    document.getElementById('cron_id').value = '';
    document.getElementById('cron_titulo').value = '';
    document.getElementById('cron_inicio').value = '';
    document.getElementById('cron_fin').value = '';
    document.getElementById('cron_fecha').value = '<?= htmlspecialchars($fechaFiltro) ?>';
    document.getElementById('cron_descripcion').value = '';
    Array.from(document.getElementById('cron_involucrados').options).forEach(opt => opt.selected = false);
}
function cargarEdicionCronograma(d) {
    if (!PUEDE_EDITAR_CRON || !document.getElementById('cron_accion')) return;
    document.getElementById('cronModalTitulo').innerText = 'Editar Actividad';
    document.getElementById('cron_accion').value = 'editar';
    document.getElementById('cron_id').value = d.id;
    document.getElementById('cron_titulo').value = d.titulo;
    document.getElementById('cron_inicio').value = d.hora_inicio;
    document.getElementById('cron_fin').value = d.hora_fin;
    document.getElementById('cron_fecha').value = d.fecha;
    document.getElementById('cron_descripcion').value = d.descripcion || '';
    let ids = d.lista_ids ? d.lista_ids.split(',').map(Number) : [];
    Array.from(document.getElementById('cron_involucrados').options).forEach(opt => { opt.selected = ids.includes(Number(opt.value)); });
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRegistro')).show();
}
</script>

<?php include '../Includes/footer.php'; ?>