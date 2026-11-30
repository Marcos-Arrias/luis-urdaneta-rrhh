<?php
require_once '../PHP/connection.php';

// 1. PROTECCIÓN RBAC DE LA VISTA (HTTP 403)
exigirAccesoVista($pdo, '/Pages/calendario.php', 'LEER');
$uid = (int)($_SESSION['admin_id'] ?? 0);

$puedeCrear    = tienePermisoVista($pdo, $uid, '/Pages/calendario.php', 'CREAR');
$puedeEditar   = tienePermisoVista($pdo, $uid, '/Pages/calendario.php', 'EDITAR');
$puedeEliminar = tienePermisoVista($pdo, $uid, '/Pages/calendario.php', 'ELIMINAR');

$dias_semana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
$colores_validos = ['bg-primary', 'bg-success', 'bg-danger', 'bg-warning text-dark', 'bg-secondary'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCSRF();
    $a = $_POST['accion'] ?? '';
    try {
        $pdo->beginTransaction();

        if ($a === 'crear' || $a === 'editar') {
            if ($a === 'crear' && !$puedeCrear) {
                $pdo->rollBack(); http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para asignar turnos.");
            }
            if ($a === 'editar' && !$puedeEditar) {
                $pdo->rollBack(); http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para editar turnos.");
            }

            $personal_id = intval($_POST['personal_id'] ?? 0);
            $dia_semana  = $_POST['dia_semana'] ?? '';
            $hora_inicio = trim($_POST['hora_inicio'] ?? '');
            $hora_fin    = trim($_POST['hora_fin'] ?? '');
            $actividad   = substr(trim($_POST['actividad'] ?? ''), 0, 150);
            $color_fondo = in_array($_POST['color_fondo'] ?? '', $colores_validos, true) ? $_POST['color_fondo'] : 'bg-primary';
            $usrGuardar  = ($uid > 0) ? $uid : null;

            $chkP = $pdo->prepare("SELECT id FROM personal WHERE id = ? LIMIT 1");
            $chkP->execute([$personal_id]);

            if (!$chkP->fetchColumn() || !in_array($dia_semana, $dias_semana, true) || $actividad === '' ||
                !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora_inicio) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora_fin) || $hora_fin <= $hora_inicio) {
                $pdo->rollBack();
                header("Location: calendario.php?msg=error_datos");
                exit;
            }

            if ($a === 'crear') {
                $pdo->prepare("INSERT INTO horarios_laborales (personal_id, dia_semana, hora_inicio, hora_fin, actividad, color_fondo, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$personal_id, $dia_semana, $hora_inicio, $hora_fin, $actividad, $color_fondo, $usrGuardar]);
                registrarHistorial($pdo, 'Horarios', 'CREAR', "Turno agregado el $dia_semana.", $pdo->lastInsertId());
                $pdo->commit();
                header("Location: calendario.php?msg=creado");
                exit;
            } else {
                $id = intval($_POST['id'] ?? 0);
                if ($id <= 0) {
                    $pdo->rollBack();
                    header("Location: calendario.php?msg=error_datos");
                    exit;
                }
                $pdo->prepare("UPDATE horarios_laborales SET personal_id=?, dia_semana=?, hora_inicio=?, hora_fin=?, actividad=?, color_fondo=?, usuario_id=? WHERE id=?")
                    ->execute([$personal_id, $dia_semana, $hora_inicio, $hora_fin, $actividad, $color_fondo, $usrGuardar, $id]);
                registrarHistorial($pdo, 'Horarios', 'ACTUALIZAR', "Turno #$id modificado.", $id);
                $pdo->commit();
                header("Location: calendario.php?msg=editado");
                exit;
            }
        } elseif ($a === 'eliminar') {
            if (!$puedeEliminar) {
                $pdo->rollBack(); http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para eliminar turnos.");
            }
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM horarios_laborales WHERE id=?")->execute([$id]);
                registrarHistorial($pdo, 'Horarios', 'ELIMINAR', "Turno #$id eliminado.", $id);
            }
            $pdo->commit();
            header("Location: calendario.php?msg=eliminado");
            exit;
        }
        $pdo->rollBack();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Error DB: " . htmlspecialchars($e->getMessage()));
    }
}

$turnos_raw = $pdo->query("
    SELECT h.*, p.nombres, p.apellidos, MAX(c.nombre) as cargo 
    FROM horarios_laborales h 
    INNER JOIN personal p ON h.personal_id = p.id 
    LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
    LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id 
    GROUP BY h.id, h.personal_id, h.dia_semana, h.hora_inicio, h.hora_fin, h.actividad, h.color_fondo, h.usuario_id, p.nombres, p.apellidos
    ORDER BY h.hora_inicio ASC, h.hora_fin ASC
")->fetchAll();

$matriz = [];
$intervalos_ordenados = [];

foreach ($turnos_raw as $t) {
    $clave24 = $t['hora_inicio'] . '|' . $t['hora_fin'];
    $hIniFmt = date('h:i A', strtotime($t['hora_inicio']));
    $hFinFmt = date('h:i A', strtotime($t['hora_fin']));
    $intervalos_ordenados[$clave24] = ['ini' => $hIniFmt, 'fin' => $hFinFmt, 'txt' => "$hIniFmt - $hFinFmt"];
    $matriz[$clave24][$t['dia_semana']][] = $t;
}
ksort($intervalos_ordenados);

$personal_lista = ($puedeCrear || $puedeEditar)
    ? $pdo->query("SELECT p.id, CONCAT(p.apellidos, ', ', p.nombres) as nombre FROM personal p WHERE p.estado_laboral='Activo' ORDER BY p.apellidos ASC")->fetchAll()
    : [];

include '../Includes/header.php'; include '../Includes/sidebar.php';
?>

<style>
.schedule-grid { display: flex; overflow-x: auto; gap: 1rem; padding-bottom: 1rem; }
.day-col { flex: 1; min-width: 270px; background: var(--bs-body-tertiary); border-radius: 1.2rem; padding: 1rem; border: 1px solid var(--bs-border-color); }
.day-header { text-align: center; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px dashed var(--bs-border-color); }
.shift-card { background: var(--bs-body-bg); border-radius: 1rem; padding: 0.9rem 1rem; margin-bottom: 1rem; border-left: 5px solid; box-shadow: 0 4px 15px rgba(0,0,0,0.05); cursor: pointer; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); position: relative; overflow: hidden; color: #fff; }
.shift-card.bg-warning { color: #000 !important; }
.shift-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
.shift-card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.45rem; }
.shift-time { font-size: 0.78rem; font-weight: 700; opacity: 0.95; display: flex; flex-wrap: wrap; align-items: center; gap: 0.25rem; line-height: 1.25; min-width: 0; }
.shift-count { flex-shrink: 0; background: rgba(0,0,0,0.22); color: inherit; font-weight: 700; border-radius: 50px; padding: 0.2rem 0.6rem; font-size: 0.78rem; white-space: nowrap; }
.shift-title { font-weight: 800; font-size: 1.08rem; margin-bottom: 0.25rem; overflow-wrap: anywhere; }
.badge-member { background: rgba(0,0,0,0.15); color: inherit; border: 1px solid rgba(255,255,255,0.2); font-size: 0.75rem; font-weight: 600; padding: 3px 8px; }
.bg-primary { border-left-color: #0d6efd !important; } .bg-success { border-left-color: #198754 !important; } .bg-danger { border-left-color: #dc3545 !important; } .bg-warning { border-left-color: #ffc107 !important; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-calendar-week me-2 text-primary"></i> Horario Dinámico</h2>
        <p class="text-muted small mb-0">Organización visual de turnos semanales.</p>
    </div>
    <?php if ($puedeCrear): ?>
    <button class="btn btn-primary shadow-sm rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalTurno" onclick="limpiarFormularioTurno()">
        <i class="bi bi-plus-lg me-1"></i> Asignar Turno
    </button>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php
    $alertasCal = [
        'creado'      => ['success', 'Turno asignado correctamente al horario semanal.'],
        'editado'     => ['info',    'Turno actualizado correctamente.'],
        'eliminado'   => ['danger',  'Turno eliminado del horario.'],
        'error_datos' => ['warning', 'Verifica los datos del turno (la hora de salida debe ser posterior a la entrada).']
    ];
    if (isset($alertasCal[$_GET['msg']])): $ac = $alertasCal[$_GET['msg']]; ?>
        <div class="alert alert-<?= $ac[0] ?> alert-dismissible fade show shadow-sm py-2">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $ac[1] ?>
            <button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="schedule-grid">
    <?php foreach ($dias_semana as $dia): ?>
    <div class="day-col shadow-sm">
        <div class="day-header <?= ($dia=='Sábado'||$dia=='Domingo')?'text-danger':'text-primary' ?>"><?= $dia ?></div>
        <?php 
        $hay_turnos = false;
        foreach ($intervalos_ordenados as $clave24 => $horaInfo): 
            if (isset($matriz[$clave24][$dia])): 
                $hay_turnos = true;
                $empleados = $matriz[$clave24][$dia]; 
                $total = count($empleados);
                $color = in_array($empleados[0]['color_fondo'], $colores_validos, true) ? $empleados[0]['color_fondo'] : 'bg-primary';
        ?>
            <div class="shift-card <?= htmlspecialchars($color) ?>" onclick='abrirModalGestion(<?= htmlspecialchars(json_encode($empleados), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($dia), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($horaInfo['txt']), ENT_QUOTES, 'UTF-8') ?>)'>
                <div class="shift-card-top">
                    <div class="shift-time">
                        <i class="bi bi-clock-fill"></i>
                        <span class="text-nowrap"><?= htmlspecialchars($horaInfo['ini']) ?></span>
                        <i class="bi bi-arrow-right"></i>
                        <span class="text-nowrap"><?= htmlspecialchars($horaInfo['fin']) ?></span>
                    </div>
                    <div class="shift-count"><i class="bi bi-people-fill me-1"></i><?= $total ?></div>
                </div>
                <div class="shift-title"><?= htmlspecialchars($empleados[0]['actividad']) ?></div>
                <div class="d-flex flex-wrap gap-1 mt-2">
                    <?php 
                    $mostrados = 0;
                    foreach ($empleados as $e) {
                        if ($mostrados < 3) echo '<span class="badge badge-member rounded-pill">'.htmlspecialchars(explode(" ", $e['nombres'])[0], ENT_QUOTES, 'UTF-8').'</span>';
                        $mostrados++;
                    }
                    if ($total > 3) echo '<span class="badge bg-light text-dark border rounded-pill">+'.($total-3).'</span>';
                    ?>
                </div>
            </div>
        <?php 
            endif;
        endforeach; 
        if (!$hay_turnos): ?>
            <div class="text-center p-4 opacity-50"><i class="bi bi-cup-hot fs-1 d-block mb-2"></i><small class="fw-bold d-block">Día Libre</small></div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($puedeCrear || $puedeEditar): ?>
<div class="modal fade" id="modalTurno" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-primary text-white"><h5 class="modal-title" id="tituloModalTurno">Asignar Turno</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <form action="" method="POST"><div class="modal-body">
        <?= campoCSRF() ?>
        <input type="hidden" name="accion" id="accion" value="crear"><input type="hidden" name="id" id="turno_id">
        <div class="mb-3"><label>Trabajador</label><select name="personal_id" id="personal_id" class="form-select" required><option value="">Seleccione...</option><?php foreach ($personal_lista as $p): ?><option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label>Día</label><select name="dia_semana" id="dia_semana" class="form-select" required><?php foreach ($dias_semana as $d) echo "<option value='$d'>$d</option>"; ?></select></div>
        <div class="row mb-3"><div class="col-6"><label>Entrada</label><input type="time" name="hora_inicio" id="hora_inicio" class="form-control" required></div><div class="col-6"><label>Salida</label><input type="time" name="hora_fin" id="hora_fin" class="form-control" required></div></div>
        <div class="mb-3"><label>Actividad</label><input type="text" name="actividad" id="actividad" class="form-control" maxlength="150" required></div>
        <div class="mb-3"><label>Color</label><select name="color_fondo" id="color_fondo" class="form-select"><option value="bg-primary">Azul</option><option value="bg-success">Verde</option><option value="bg-danger">Rojo</option><option value="bg-warning text-dark">Amarillo</option><option value="bg-secondary">Gris</option></select></div>
    </div><div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Guardar Turno</button></div></form>
</div></div></div>
<?php endif; ?>

<div class="modal fade" id="modalGestionGrupo" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header bg-dark text-white"><h5 class="modal-title">Personal Asignado</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body bg-body-tertiary"><div class="alert alert-secondary text-center"><strong id="grupoDia"></strong> | <span id="grupoHora"></span></div><table class="table bg-body"><thead><tr><th>Empleado</th><th>Cargo</th><th>Actividad</th><?php if ($puedeEditar || $puedeEliminar): ?><th>Acciones</th><?php endif; ?></tr></thead><tbody id="tablaEmpleadosGrupo"></tbody></table></div></div></div></div>

<?php if ($puedeEliminar): ?>
<form id="formEliminar" action="" method="POST" style="display:none;">
    <?= campoCSRF() ?>
    <input type="hidden" name="accion" value="eliminar">
    <input type="hidden" name="id" id="delete_id">
</form>
<?php endif; ?>

<script>
const PUEDE_EDITAR_CAL = <?= $puedeEditar ? 'true' : 'false' ?>;
const PUEDE_ELIMINAR_CAL = <?= $puedeEliminar ? 'true' : 'false' ?>;

function limpiarOpcionesTempPersonal() {
    const sel = document.getElementById("personal_id");
    if (!sel) return;
    sel.querySelectorAll('option[data-temp="1"]').forEach(o => o.remove());
}

function limpiarFormularioTurno() {
    if (!document.getElementById("accion")) return;
    limpiarOpcionesTempPersonal();
    document.getElementById("tituloModalTurno").innerText = "Asignar Turno";
    document.getElementById("accion").value = "crear";
    document.getElementById("turno_id").value = "";
    document.getElementById("personal_id").value = "";
    document.getElementById("hora_inicio").value = "";
    document.getElementById("hora_fin").value = "";
    document.getElementById("actividad").value = "";
    document.getElementById("color_fondo").value = "bg-primary";
}

function cargarEdicion(datos) {
    if (!PUEDE_EDITAR_CAL || !document.getElementById("accion")) return;
    bootstrap.Modal.getInstance(document.getElementById('modalGestionGrupo'))?.hide();
    limpiarOpcionesTempPersonal();

    document.getElementById("tituloModalTurno").innerText = "Editar Turno";
    document.getElementById("accion").value = "editar";
    document.getElementById("turno_id").value = datos.id;

    const selPers = document.getElementById("personal_id");
    const pidStr = String(datos.personal_id);
    if (selPers && !Array.from(selPers.options).some(o => o.value === pidStr)) {
        const tempOpt = new Option(`${datos.apellidos}, ${datos.nombres} (No activo)`, pidStr, true, true);
        tempOpt.setAttribute('data-temp', '1');
        selPers.add(tempOpt);
    }
    if (selPers) selPers.value = pidStr;

    document.getElementById("dia_semana").value = datos.dia_semana;
    document.getElementById("hora_inicio").value = datos.hora_inicio ? datos.hora_inicio.substring(0, 5) : '';
    document.getElementById("hora_fin").value = datos.hora_fin ? datos.hora_fin.substring(0, 5) : '';
    document.getElementById("actividad").value = datos.actividad;
    document.getElementById("color_fondo").value = datos.color_fondo;
    new bootstrap.Modal(document.getElementById('modalTurno')).show();
}

function eliminarTurno(id) {
    if (!PUEDE_ELIMINAR_CAL) return;
    if (confirm('¿Eliminar turno?')) { document.getElementById('delete_id').value = id; document.getElementById('formEliminar').submit(); }
}

function abrirModalGestion(empleados, dia, hora) {
    document.getElementById('grupoDia').textContent = dia;
    document.getElementById('grupoHora').textContent = hora;
    let tbody = document.getElementById('tablaEmpleadosGrupo');
    tbody.innerHTML = '';

    empleados.forEach(emp => {
        const tr = document.createElement('tr');

        const tdNombre = document.createElement('td');
        tdNombre.textContent = `${emp.apellidos}, ${emp.nombres}`;
        tr.appendChild(tdNombre);

        const tdCargo = document.createElement('td');
        tdCargo.textContent = emp.cargo || 'S/C';
        tr.appendChild(tdCargo);

        const tdAct = document.createElement('td');
        tdAct.textContent = emp.actividad;
        tr.appendChild(tdAct);

        if (PUEDE_EDITAR_CAL || PUEDE_ELIMINAR_CAL) {
            const tdAcc = document.createElement('td');
            if (PUEDE_EDITAR_CAL) {
                const btnEdit = document.createElement('button');
                btnEdit.type = 'button';
                btnEdit.className = 'btn btn-sm btn-warning me-1';
                btnEdit.innerHTML = '<i class="bi bi-pencil"></i>';
                btnEdit.addEventListener('click', () => cargarEdicion(emp));
                tdAcc.appendChild(btnEdit);
            }
            if (PUEDE_ELIMINAR_CAL) {
                const btnDel = document.createElement('button');
                btnDel.type = 'button';
                btnDel.className = 'btn btn-sm btn-danger';
                btnDel.innerHTML = '<i class="bi bi-trash"></i>';
                btnDel.addEventListener('click', () => eliminarTurno(emp.id));
                tdAcc.appendChild(btnDel);
            }
            tr.appendChild(tdAcc);
        }
        tbody.appendChild(tr);
    });
    new bootstrap.Modal(document.getElementById('modalGestionGrupo')).show();
}
</script>
<?php include '../Includes/footer.php'; ?>