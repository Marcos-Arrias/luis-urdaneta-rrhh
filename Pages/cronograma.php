<?php
require_once '../PHP/connection.php';
date_default_timezone_set('America/Caracas');

// 1. PROTECCIÓN RBAC DE LA VISTA (HTTP 403)
exigirAccesoVista($pdo, '/Pages/cronograma.php', 'LEER');
$uid = (int)($_SESSION['admin_id'] ?? 0);

$puedeCrear    = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'CREAR');
$puedeEditar   = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'EDITAR');
$puedeEliminar = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'ELIMINAR');
$puedeRolesRap = ($puedeCrear || $puedeEditar);

$coloresRolesMapa = [
    'primary'   => 'bg-primary-subtle text-primary border border-primary-subtle',
    'info'      => 'bg-info-subtle text-info-emphasis border border-info-subtle',
    'success'   => 'bg-success-subtle text-success border border-success-subtle',
    'warning'   => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
    'danger'    => 'bg-danger-subtle text-danger border border-danger-subtle',
    'secondary' => 'bg-body-secondary text-body border'
];

// =========================================================================
// 2. ACTUALIZACIÓN AUTOMÁTICA DE ESQUEMA PARA ROLES INDIVIDUALES Y RÁPIDOS
// =========================================================================
function asegurarEsquemaRolesParticipacion($pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `cat_roles_participacion` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `nombre` VARCHAR(60) NOT NULL UNIQUE,
            `color_badge` VARCHAR(20) NOT NULL DEFAULT 'secondary',
            `es_sistema` TINYINT(1) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        INSERT IGNORE INTO `cat_roles_participacion` (`nombre`, `color_badge`, `es_sistema`) VALUES
        ('Organizador', 'primary', 1),
        ('Ponente', 'info', 1),
        ('Asistente', 'secondary', 1),
        ('Apoyo', 'warning', 1)
    ");

    // Si la columna aún es ENUM, ampliarla a VARCHAR(60) conservando los datos existentes
    $stCol = $pdo->query("
        SELECT DATA_TYPE
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'cronograma_participantes'
          AND COLUMN_NAME = 'rol_participacion'
        LIMIT 1
    ");
    $dataType = strtolower((string)$stCol->fetchColumn());
    if ($dataType === 'enum') {
        $pdo->exec("
            ALTER TABLE `cronograma_participantes`
            MODIFY COLUMN `rol_participacion` VARCHAR(60) NOT NULL DEFAULT 'Asistente'
        ");
    }
}

try {
    asegurarEsquemaRolesParticipacion($pdo);
} catch (PDOException $e) {
    // Continuar con respaldo seguro si no tuviera privilegios ALTER
}

$hoy = date('Y-m-d');
$fechaFiltro = $_GET['fecha_filtro'] ?? $hoy;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFiltro)) {
    $fechaFiltro = $hoy;
}

// =========================================================================
// 3. ENDPOINTS AJAX PARA ROLES RÁPIDOS (CON CSRF + RBAC + ACID)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_accion'])) {
    if (ob_get_level() > 0) ob_clean();
    header('Content-Type: application/json; charset=utf-8');

    exigirOrigenLocal(true);
    exigirCSRF(true);

    $ajaxAccion = $_POST['ajax_accion'] ?? '';

    if ($ajaxAccion === 'crear_rol_rapido') {
        if (!$puedeRolesRap) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Acceso denegado (HTTP 403): Sin permiso para crear roles de participación.']);
            exit;
        }

        $nombreRol = substr(trim($_POST['nombre'] ?? ''), 0, 60);
        $colorRol  = trim($_POST['color_badge'] ?? 'secondary');
        if (!array_key_exists($colorRol, $coloresRolesMapa)) {
            $colorRol = 'secondary';
        }

        if ($nombreRol === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Escribe el nombre del rol.']);
            exit;
        }

        try {
            $chkDup = $pdo->prepare("SELECT id FROM cat_roles_participacion WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
            $chkDup->execute([$nombreRol]);
            if ($chkDup->fetchColumn()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Ya existe un rol con ese nombre.']);
                exit;
            }

            $pdo->beginTransaction();
            $stIns = $pdo->prepare("INSERT INTO cat_roles_participacion (nombre, color_badge, es_sistema) VALUES (?, ?, 0)");
            $stIns->execute([$nombreRol, $colorRol]);
            $nuevoId = (int)$pdo->lastInsertId();

            registrarHistorial($pdo, 'Cronograma', 'CREAR', "Creó rol rápido de participación: '$nombreRol'.", $nuevoId);
            $pdo->commit();

            echo json_encode([
                'success' => true,
                'rol' => [
                    'id'          => $nuevoId,
                    'nombre'      => $nombreRol,
                    'color_badge' => $colorRol,
                    'es_sistema'  => 0
                ]
            ]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'No se pudo guardar el rol rápido.']);
        }
        exit;
    }

    if ($ajaxAccion === 'eliminar_rol_rapido') {
        if (!$puedeEliminar) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Acceso denegado (HTTP 403): Sin permiso para eliminar roles.']);
            exit;
        }

        $rolId = intval($_POST['id'] ?? 0);
        try {
            $stRol = $pdo->prepare("SELECT id, nombre, es_sistema FROM cat_roles_participacion WHERE id = ? LIMIT 1");
            $stRol->execute([$rolId]);
            $rowRol = $stRol->fetch(PDO::FETCH_ASSOC);

            if (!$rowRol) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'El rol no existe.']);
                exit;
            }
            if ((int)$rowRol['es_sistema'] === 1) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Los roles base del sistema no se pueden eliminar.']);
                exit;
            }

            $stUso = $pdo->prepare("SELECT COUNT(*) FROM cronograma_participantes WHERE LOWER(rol_participacion) = LOWER(?)");
            $stUso->execute([$rowRol['nombre']]);
            if ((int)$stUso->fetchColumn() > 0) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'No se puede eliminar porque está asignado en actividades existentes.']);
                exit;
            }

            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM cat_roles_participacion WHERE id = ? AND es_sistema = 0")->execute([$rolId]);
            registrarHistorial($pdo, 'Cronograma', 'ELIMINAR', "Eliminó rol rápido de participación: '{$rowRol['nombre']}'.", $rolId);
            $pdo->commit();

            echo json_encode(['success' => true, 'id' => $rolId, 'nombre' => $rowRol['nombre']]);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error al eliminar el rol.']);
        }
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Acción AJAX no reconocida.']);
    exit;
}

// =========================================================================
// 4. PROCESAMIENTO POST DE ACTIVIDADES (CSRF + RBAC + ROLES INDIVIDUALES)
// =========================================================================
$rolesDisponibles = $pdo->query("SELECT id, nombre, color_badge, es_sistema FROM cat_roles_participacion ORDER BY es_sistema DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$mapaRolesPorNombreLower = [];
foreach ($rolesDisponibles as $rd) {
    $mapaRolesPorNombreLower[mb_strtolower($rd['nombre'], 'UTF-8')] = $rd;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCSRF();
    $accion = $_POST['accion'] ?? '';

    try {
        $pdo->beginTransaction();

        if ($accion === 'crear' || $accion === 'editar') {
            if ($accion === 'crear' && !$puedeCrear) {
                $pdo->rollBack();
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para programar actividades.");
            }
            if ($accion === 'editar' && !$puedeEditar) {
                $pdo->rollBack();
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para modificar actividades.");
            }

            $titulo      = substr(trim($_POST['titulo'] ?? ''), 0, 150);
            $fecha       = trim($_POST['fecha'] ?? '');
            $horaInicio  = trim($_POST['hora_inicio'] ?? '');
            $horaFin     = trim($_POST['hora_fin'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');

            if ($titulo === '' ||
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ||
                !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $horaInicio) ||
                !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $horaFin)) {
                $pdo->rollBack();
                header("Location: cronograma.php?fecha_filtro=" . urlencode($fechaFiltro) . "&msg=error_datos");
                exit;
            }

            $hIniNorm = strlen($horaInicio) === 5 ? ($horaInicio . ':00') : $horaInicio;
            $hFinNorm = strlen($horaFin) === 5 ? ($horaFin . ':00') : $horaFin;
            if ($hFinNorm <= $hIniNorm) {
                $pdo->rollBack();
                header("Location: cronograma.php?fecha_filtro=" . urlencode($fecha) . "&msg=error_hora");
                exit;
            }

            // Leer mapa individual [personal_id => rol_individual] desde JSON o inputs individuales
            $asignacionesRaw = [];
            if (!empty($_POST['participantes_json'])) {
                $dec = json_decode($_POST['participantes_json'], true);
                if (is_array($dec)) {
                    foreach ($dec as $item) {
                        if (!is_array($item)) continue;
                        $pid = intval($item['id'] ?? 0);
                        $rol = substr(trim((string)($item['rol'] ?? 'Asistente')), 0, 60);
                        if ($pid > 0) {
                            $asignacionesRaw[$pid] = $rol !== '' ? $rol : 'Asistente';
                        }
                    }
                }
            } elseif (!empty($_POST['participantes_roles']) && is_array($_POST['participantes_roles'])) {
                foreach ($_POST['participantes_roles'] as $pidKey => $rolVal) {
                    $pid = intval($pidKey);
                    $rol = substr(trim((string)$rolVal), 0, 60);
                    if ($pid > 0) {
                        $asignacionesRaw[$pid] = $rol !== '' ? $rol : 'Asistente';
                    }
                }
            }

            // Validar que cada personal_id exista realmente en BD y normalizar rol contra catálogo
            $asignacionesValidas = [];
            if (!empty($asignacionesRaw)) {
                $idsSolicitados = array_keys($asignacionesRaw);
                $ph = implode(',', array_fill(0, count($idsSolicitados), '?'));
                $stValP = $pdo->prepare("SELECT id FROM personal WHERE id IN ($ph)");
                $stValP->execute($idsSolicitados);

                foreach ($stValP->fetchAll(PDO::FETCH_COLUMN) as $pidOk) {
                    $pidOk = (int)$pidOk;
                    $rolTxt = $asignacionesRaw[$pidOk] ?? 'Asistente';
                    $rolKey = mb_strtolower($rolTxt, 'UTF-8');
                    $rolFinal = isset($mapaRolesPorNombreLower[$rolKey])
                        ? $mapaRolesPorNombreLower[$rolKey]['nombre']
                        : $rolTxt;
                    $asignacionesValidas[$pidOk] = $rolFinal;
                }
            }

            $descGuardar = ($descripcion !== '') ? $descripcion : null;

            if ($accion === 'crear') {
                $stmtIns = $pdo->prepare("
                    INSERT INTO cronograma_eventos (fecha, hora_inicio, hora_fin, titulo, descripcion, usuario_id)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmtIns->execute([$fecha, $hIniNorm, $hFinNorm, $titulo, $descGuardar, ($uid > 0 ? $uid : null)]);
                $eventoId = (int)$pdo->lastInsertId();

                if (!empty($asignacionesValidas)) {
                    $stmtPart = $pdo->prepare("
                        INSERT INTO cronograma_participantes (evento_id, personal_id, rol_participacion)
                        VALUES (?, ?, ?)
                    ");
                    foreach ($asignacionesValidas as $pid => $rolIndividual) {
                        $stmtPart->execute([$eventoId, $pid, $rolIndividual]);
                    }
                }

                registrarHistorial($pdo, 'Cronograma', 'CREAR', "Programó la actividad '$titulo' para el $fecha (" . count($asignacionesValidas) . " participantes).", $eventoId);
                $pdo->commit();
                header("Location: cronograma.php?fecha_filtro=" . urlencode($fecha) . "&msg=creado");
                exit;
            } else {
                $eventoId = intval($_POST['id'] ?? 0);
                if ($eventoId <= 0) {
                    $pdo->rollBack();
                    header("Location: cronograma.php?fecha_filtro=" . urlencode($fecha) . "&msg=error_datos");
                    exit;
                }

                $chkEv = $pdo->prepare("SELECT id FROM cronograma_eventos WHERE id = ? LIMIT 1");
                $chkEv->execute([$eventoId]);
                if (!$chkEv->fetchColumn()) {
                    $pdo->rollBack();
                    header("Location: cronograma.php?fecha_filtro=" . urlencode($fechaFiltro) . "&msg=error_datos");
                    exit;
                }

                $pdo->prepare("
                    UPDATE cronograma_eventos
                    SET fecha = ?, hora_inicio = ?, hora_fin = ?, titulo = ?, descripcion = ?
                    WHERE id = ?
                ")->execute([$fecha, $hIniNorm, $hFinNorm, $titulo, $descGuardar, $eventoId]);

                $pdo->prepare("DELETE FROM cronograma_participantes WHERE evento_id = ?")->execute([$eventoId]);

                if (!empty($asignacionesValidas)) {
                    $stmtPart = $pdo->prepare("
                        INSERT INTO cronograma_participantes (evento_id, personal_id, rol_participacion)
                        VALUES (?, ?, ?)
                    ");
                    foreach ($asignacionesValidas as $pid => $rolIndividual) {
                        $stmtPart->execute([$eventoId, $pid, $rolIndividual]);
                    }
                }

                registrarHistorial($pdo, 'Cronograma', 'ACTUALIZAR', "Actualizó la actividad '$titulo' ($fecha).", $eventoId);
                $pdo->commit();
                header("Location: cronograma.php?fecha_filtro=" . urlencode($fecha) . "&msg=editado");
                exit;
            }
        }
        elseif ($accion === 'eliminar') {
            if (!$puedeEliminar) {
                $pdo->rollBack();
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para eliminar actividades.");
            }

            $eventoId = intval($_POST['id'] ?? 0);
            $fechaRet = trim($_POST['fecha_filtro'] ?? $fechaFiltro);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRet)) {
                $fechaRet = $hoy;
            }

            if ($eventoId > 0) {
                $stTit = $pdo->prepare("SELECT titulo FROM cronograma_eventos WHERE id = ? LIMIT 1");
                $stTit->execute([$eventoId]);
                $tituloDel = $stTit->fetchColumn() ?: ('#' . $eventoId);

                $pdo->prepare("DELETE FROM documentos_enlaces WHERE tabla_destino = 'cronograma_eventos' AND registro_id = ?")
                    ->execute([$eventoId]);
                $pdo->prepare("DELETE FROM cronograma_eventos WHERE id = ?")
                    ->execute([$eventoId]);

                registrarHistorial($pdo, 'Cronograma', 'ELIMINAR', "Eliminó la actividad '$tituloDel' del cronograma.", $eventoId);
            }

            $pdo->commit();
            header("Location: cronograma.php?fecha_filtro=" . urlencode($fechaRet) . "&msg=eliminado");
            exit;
        }

        $pdo->rollBack();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Error DB: " . htmlspecialchars($e->getMessage()));
    }
}

// =========================================================================
// 5. CONSULTAS DE LECTURA PARA LA AGENDA DIARIA Y TIRA DE 7 DÍAS
// =========================================================================
$ayer   = date('Y-m-d', strtotime($fechaFiltro . ' -1 day'));
$manana = date('Y-m-d', strtotime($fechaFiltro . ' +1 day'));

$stEv = $pdo->prepare("
    SELECT e.*, u.nombre AS creador_nombre
    FROM cronograma_eventos e
    LEFT JOIN usuario u ON e.usuario_id = u.id
    WHERE e.fecha = ?
    ORDER BY e.hora_inicio ASC, e.hora_fin ASC, e.id ASC
");
$stEv->execute([$fechaFiltro]);
$eventos = $stEv->fetchAll(PDO::FETCH_ASSOC);

$participantesPorEvento = [];
$docsPorEvento = [];

if (!empty($eventos)) {
    $evIds = array_map(fn($ev) => (int)$ev['id'], $eventos);
    $phEv  = implode(',', array_fill(0, count($evIds), '?'));

    $stPart = $pdo->prepare("
        SELECT cp.evento_id, cp.personal_id, cp.rol_participacion,
               p.nombres, p.apellidos, p.cedula
        FROM cronograma_participantes cp
        JOIN personal p ON cp.personal_id = p.id
        WHERE cp.evento_id IN ($phEv)
        ORDER BY FIELD(cp.rol_participacion, 'Organizador', 'Ponente', 'Asistente', 'Apoyo'), cp.rol_participacion ASC, p.apellidos ASC, p.nombres ASC
    ");
    $stPart->execute($evIds);
    foreach ($stPart->fetchAll(PDO::FETCH_ASSOC) as $rowP) {
        $participantesPorEvento[(int)$rowP['evento_id']][] = $rowP;
    }

    $stDocs = $pdo->prepare("
        SELECT de.registro_id AS evento_id, d.id AS documento_id, d.codigo_archivo,
               d.nombre_original, d.ruta_archivo, td.clave
        FROM documentos_enlaces de
        JOIN documentos d ON de.documento_id = d.id
        JOIN cat_tipos_documentos td ON d.tipo_documento_id = td.id
        WHERE de.tabla_destino = 'cronograma_eventos' AND de.registro_id IN ($phEv)
        ORDER BY d.id DESC
    ");
    $stDocs->execute($evIds);
    foreach ($stDocs->fetchAll(PDO::FETCH_ASSOC) as $rowD) {
        $docsPorEvento[(int)$rowD['evento_id']][] = $rowD;
    }
}

$diaInicio = date('Y-m-d', strtotime($fechaFiltro . ' -3 days'));
$diaFin    = date('Y-m-d', strtotime($fechaFiltro . ' +3 days'));

$stSem = $pdo->prepare("
    SELECT fecha, COUNT(*) AS total
    FROM cronograma_eventos
    WHERE fecha BETWEEN ? AND ?
    GROUP BY fecha
");
$stSem->execute([$diaInicio, $diaFin]);
$conteoSemana = [];
foreach ($stSem->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $conteoSemana[$s['fecha']] = (int)$s['total'];
}

$proximosEventos = $pdo->query("
    SELECT e.id, e.fecha, e.hora_inicio, e.hora_fin, e.titulo,
           (SELECT COUNT(*) FROM cronograma_participantes cp WHERE cp.evento_id = e.id) AS total_part
    FROM cronograma_eventos e
    WHERE e.fecha >= CURDATE()
    ORDER BY e.fecha ASC, e.hora_inicio ASC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$personalActivo = ($puedeCrear || $puedeEditar)
    ? $pdo->query("
        SELECT p.id, p.cedula, p.nombres, p.apellidos,
               COALESCE(MAX(c.nombre), 'Sin cargo') AS cargo,
               COALESCE(MAX(t.id), 0) AS tipo_id,
               COALESCE(MAX(t.nombre), 'Sin Categoría') AS tipo_nombre
        FROM personal p
        LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        LEFT JOIN cat_cargos_areas c ON pc.cargo_area_id = c.id
        LEFT JOIN cat_tipos_personal t ON c.tipo_personal_id = t.id
        WHERE p.estado_laboral = 'Activo'
        GROUP BY p.id, p.cedula, p.nombres, p.apellidos
        ORDER BY p.apellidos ASC, p.nombres ASC
    ")->fetchAll(PDO::FETCH_ASSOC)
    : [];

$diasEsp   = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
$mesesEsp  = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$tsFiltro  = strtotime($fechaFiltro);
$fechaBonita = $diasEsp[(int)date('w', $tsFiltro)] . ' ' . date('j', $tsFiltro) . ' de ' . $mesesEsp[(int)date('n', $tsFiltro)] . ' de ' . date('Y', $tsFiltro);

$verDocumentos = tienePermisoVista($pdo, $uid, '/Pages/documentos.php', 'LEER');

include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
.day-card {
    transition: all 0.2s ease-in-out;
    border-radius: 12px;
    min-width: 105px;
}
.day-card:hover {
    transform: translateY(-3px);
}
.crono-event-card {
    border-left: 5px solid var(--bs-primary) !important;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.crono-event-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(0, 0, 0, 0.08) !important;
}
.crono-picker-box,
.crono-assigned-box {
    max-height: 240px;
    overflow-y: auto;
}
.crono-worker-item:hover {
    background-color: rgba(var(--bs-primary-rgb), 0.06);
}
</style>

<!-- CABECERA -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-calendar-event me-2 text-primary"></i> Cronograma Institucional</h2>
        <p class="text-muted small mb-0">Agenda diaria de consejos docentes, reuniones, jornadas y roles individuales por participante.</p>
    </div>
    <?php if ($puedeCrear): ?>
    <button type="button" class="btn btn-primary shadow-sm rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalRegistro" onclick="limpiarModalCronograma()">
        <i class="bi bi-plus-lg me-1"></i> Nueva Actividad
    </button>
    <?php endif; ?>
</div>

<!-- ALERTAS -->
<?php if (isset($_GET['msg'])): ?>
    <?php
    $alertasCrono = [
        'creado'      => ['success', 'Actividad programada correctamente en el cronograma.'],
        'editado'     => ['info',    'Actividad y roles individuales actualizados correctamente.'],
        'eliminado'   => ['danger',  'Actividad eliminada del cronograma.'],
        'error_hora'  => ['warning', 'La hora de finalización debe ser posterior a la hora de inicio.'],
        'error_datos' => ['warning', 'Verifica que el título, la fecha y el horario tengan un formato válido.']
    ];
    if (isset($alertasCrono[$_GET['msg']])): $ac = $alertasCrono[$_GET['msg']]; ?>
        <div class="alert alert-<?= $ac[0] ?> alert-dismissible fade show shadow-sm py-2">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $ac[1] ?>
            <button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- TIRA SEMANAL DE 7 DÍAS -->
<div class="card shadow-sm border-0 rounded-4 mb-4 bg-body-tertiary">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="btn-group shadow-sm">
                <a href="?fecha_filtro=<?= urlencode($ayer) ?>" class="btn btn-outline-secondary btn-sm px-3 fw-bold"><i class="bi bi-arrow-left me-1"></i> Anterior</a>
                <a href="?fecha_filtro=<?= urlencode($hoy) ?>" class="btn btn-outline-primary btn-sm px-3 fw-bold <?= ($fechaFiltro === $hoy) ? 'active' : '' ?>"><i class="bi bi-calendar-check me-1"></i> Hoy</a>
                <a href="?fecha_filtro=<?= urlencode($manana) ?>" class="btn btn-outline-secondary btn-sm px-3 fw-bold">Siguiente <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
            <form method="GET" class="d-flex align-items-center gap-2 m-0">
                <span class="small fw-bold text-muted"><i class="bi bi-calendar3 me-1"></i>Ir a Fecha:</span>
                <input type="date" name="fecha_filtro" class="form-control form-control-sm shadow-sm" value="<?= htmlspecialchars($fechaFiltro) ?>" onchange="this.form.submit()" style="width: 155px;">
            </form>
        </div>

        <div class="d-flex overflow-auto gap-2 text-center pb-1">
            <?php
            for ($i = -3; $i <= 3; $i++):
                $diaActual      = date('Y-m-d', strtotime($fechaFiltro . " $i day"));
                $esSeleccionado = ($diaActual === $fechaFiltro);
                $esHoy          = ($diaActual === $hoy);
                $totalDia       = $conteoSemana[$diaActual] ?? 0;
                $nombreDia      = $diasEsp[(int)date('w', strtotime($diaActual))];
                $fechaNum       = date('d/m', strtotime($diaActual));
            ?>
            <a href="?fecha_filtro=<?= urlencode($diaActual) ?>" class="day-card text-decoration-none flex-fill p-2 border <?= $esSeleccionado ? 'border-primary border-2 bg-primary text-white shadow' : 'bg-body border-secondary-subtle text-body' ?>">
                <span class="small fw-bold <?= $esSeleccionado ? 'text-white' : ($esHoy ? 'text-primary' : 'text-muted') ?>">
                    <?= $nombreDia ?> <?= $esHoy ? '★' : '' ?>
                </span>
                <h6 class="mb-2 fw-bold <?= $esSeleccionado ? 'text-white' : '' ?>"><?= $fechaNum ?></h6>
                <div style="min-height: 22px;">
                    <?php if ($totalDia > 0): ?>
                        <span class="badge rounded-pill <?= $esSeleccionado ? 'bg-white text-primary' : 'bg-primary-subtle text-primary border border-primary-subtle' ?>">
                            <?= $totalDia ?> <?= $totalDia === 1 ? 'evento' : 'eventos' ?>
                        </span>
                    <?php else: ?>
                        <span class="small <?= $esSeleccionado ? 'text-white-50' : 'text-muted opacity-75' ?>" style="font-size: 0.72rem;">Libre</span>
                    <?php endif; ?>
                </div>
            </a>
            <?php endfor; ?>
        </div>
    </div>
</div>

<!-- CUERPO PRINCIPAL: AGENDA DEL DÍA + PRÓXIMOS EVENTOS -->
<div class="row g-4 align-items-start">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-list-task me-2 text-primary"></i>Agenda: <?= htmlspecialchars($fechaBonita) ?>
            </h5>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">
                <?= count($eventos) ?> <?= count($eventos) === 1 ? 'actividad' : 'actividades' ?>
            </span>
        </div>

        <?php if (!empty($eventos)): ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($eventos as $ev):
                    $evId          = (int)$ev['id'];
                    $participantes = $participantesPorEvento[$evId] ?? [];
                    $docsEv        = $docsPorEvento[$evId] ?? [];
                    $payloadEdit   = [
                        'id'            => $evId,
                        'fecha'         => $ev['fecha'],
                        'hora_inicio'   => substr($ev['hora_inicio'], 0, 5),
                        'hora_fin'      => substr($ev['hora_fin'], 0, 5),
                        'titulo'        => $ev['titulo'],
                        'descripcion'   => $ev['descripcion'] ?? '',
                        'participantes' => array_map(fn($p) => [
                            'id'     => (int)$p['personal_id'],
                            'nombre' => $p['apellidos'] . ', ' . $p['nombres'],
                            'cedula' => $p['cedula'],
                            'rol'    => $p['rol_participacion']
                        ], $participantes)
                    ];
                ?>
                <div class="card border-0 shadow-sm rounded-4 crono-event-card">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge bg-primary text-white rounded-pill px-3 py-1">
                                        <i class="bi bi-clock-fill me-1"></i>
                                        <?= date('h:i A', strtotime($ev['hora_inicio'])) ?> – <?= date('h:i A', strtotime($ev['hora_fin'])) ?>
                                    </span>
                                    <?php if (!empty($ev['creador_nombre'])): ?>
                                        <small class="text-muted"><i class="bi bi-person-circle me-1"></i>Por: <?= htmlspecialchars($ev['creador_nombre']) ?></small>
                                    <?php endif; ?>
                                </div>
                                <h5 class="fw-bold mb-1"><?= htmlspecialchars($ev['titulo']) ?></h5>
                            </div>

                            <?php if ($puedeEditar || $puedeEliminar): ?>
                            <div class="d-flex align-items-center gap-1">
                                <?php if ($puedeEditar): ?>
                                <button type="button" class="btn btn-sm btn-icon-theme text-warning rounded-circle"
                                        onclick="cargarEdicionCronograma(this)"
                                        data-evento="<?= htmlspecialchars(json_encode($payloadEdit, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
                                        title="Editar actividad">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($puedeEliminar): ?>
                                <form action="" method="POST" class="d-inline" onsubmit="return confirm('¿Seguro que desea eliminar esta actividad del cronograma?');">
                                    <?= campoCSRF() ?>
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?= $evId ?>">
                                    <input type="hidden" name="fecha_filtro" value="<?= htmlspecialchars($fechaFiltro) ?>">
                                    <button type="submit" class="btn btn-sm btn-icon-theme text-danger rounded-circle" title="Eliminar actividad">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($ev['descripcion'])): ?>
                            <p class="text-muted small mb-3" style="white-space: pre-line;"><?= htmlspecialchars($ev['descripcion']) ?></p>
                        <?php endif; ?>

                        <!-- Participantes vinculados con su rol individual -->
                        <div class="pt-2 border-top">
                            <div class="small fw-bold text-secondary mb-2">
                                <i class="bi bi-people-fill me-1 text-primary"></i>Personal Convocado (<?= count($participantes) ?>):
                            </div>
                            <?php if (!empty($participantes)): ?>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($participantes as $part):
                                        $rolTxt = $part['rol_participacion'] ?: 'Asistente';
                                        $rolKey = mb_strtolower($rolTxt, 'UTF-8');
                                        $colorClave = $mapaRolesPorNombreLower[$rolKey]['color_badge'] ?? 'secondary';
                                        $badgeRol = $coloresRolesMapa[$colorClave] ?? $coloresRolesMapa['secondary'];
                                    ?>
                                        <span class="badge <?= $badgeRol ?> rounded-pill px-2 py-1 fw-medium">
                                            <?= htmlspecialchars($part['apellidos'] . ', ' . $part['nombres']) ?>
                                            <span class="opacity-75 ms-1">· <?= htmlspecialchars($rolTxt) ?></span>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span class="small text-muted">Sin participantes específicos vinculados.</span>
                            <?php endif; ?>
                        </div>

                        <!-- Documentos vinculados al evento -->
                        <?php if (!empty($docsEv)): ?>
                        <div class="pt-2 mt-2 border-top">
                            <div class="small fw-bold text-secondary mb-1">
                                <i class="bi bi-paperclip me-1 text-warning-emphasis"></i>Documentos Asociados:
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($docsEv as $doc): ?>
                                    <a href="<?= $verDocumentos ? ('documentos.php?q=' . urlencode($doc['codigo_archivo'])) : htmlspecialchars($doc['ruta_archivo']) ?>"
                                       <?= $verDocumentos ? '' : 'target="_blank" rel="noopener noreferrer"' ?>
                                       class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle text-decoration-none rounded-pill px-2 py-1">
                                        <i class="bi bi-file-earmark-text me-1"></i>[<?= htmlspecialchars($doc['clave']) ?>] <?= htmlspecialchars($doc['nombre_original']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body text-center text-muted py-5">
                    <i class="bi bi-calendar2-check fs-1 opacity-25 d-block mb-3"></i>
                    <h5 class="fw-bold">Agenda Despejada</h5>
                    <p class="small mb-3">No hay actividades programadas para el <?= date('d/m/Y', strtotime($fechaFiltro)) ?>.</p>
                    <?php if ($puedeCrear): ?>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalRegistro" onclick="limpiarModalCronograma()">
                        <i class="bi bi-plus-lg me-1"></i> Programar Actividad en esta Fecha
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- COLUMNA DERECHA: PRÓXIMOS EVENTOS -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-transparent border-0 pt-3 pb-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-week-fill me-2 text-warning"></i>Próximas Actividades</h6>
            </div>
            <div class="card-body pt-0">
                <?php if (!empty($proximosEventos)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($proximosEventos as $pe):
                            $esMisma = ($pe['fecha'] === $fechaFiltro);
                        ?>
                        <a href="?fecha_filtro=<?= urlencode($pe['fecha']) ?>" class="list-group-item list-group-item-action px-2 py-2 border-0 rounded-3 mb-1 <?= $esMisma ? 'bg-primary-subtle' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong class="small text-truncate me-2"><?= htmlspecialchars($pe['titulo']) ?></strong>
                                <span class="badge bg-warning-subtle text-warning-emphasis border"><?= date('d/m', strtotime($pe['fecha'])) ?></span>
                            </div>
                            <div class="d-flex justify-content-between small text-muted">
                                <span><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($pe['hora_inicio'])) ?></span>
                                <span><i class="bi bi-people me-1"></i><?= (int)$pe['total_part'] ?></span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4 small">
                        <i class="bi bi-cup-hot fs-2 opacity-25 d-block mb-1"></i>
                        No hay actividades futuras registradas.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: CREAR / EDITAR ACTIVIDAD CON ROLES INDIVIDUALES -->
<?php if ($puedeCrear || $puedeEditar): ?>
<div class="modal fade" id="modalRegistro" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form action="" method="POST" class="modal-content border-0 shadow-lg" id="formCronograma">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="cronoModalTitulo"><i class="bi bi-calendar-plus me-2"></i>Nueva Actividad Institucional</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <?= campoCSRF() ?>
                <input type="hidden" name="accion" id="crono_accion" value="crear">
                <input type="hidden" name="id" id="crono_id">
                <input type="hidden" name="participantes_json" id="crono_participantes_json" value="[]">

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Título de la Actividad</label>
                        <input type="text" name="titulo" id="crono_titulo" class="form-control shadow-sm" maxlength="150" placeholder="Ej: Consejo Técnico Docente" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Fecha</label>
                        <input type="date" name="fecha" id="crono_fecha" class="form-control shadow-sm" value="<?= htmlspecialchars($fechaFiltro) ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Hora Inicio</label>
                        <input type="time" name="hora_inicio" id="crono_hora_inicio" class="form-control shadow-sm" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Hora Fin</label>
                        <input type="time" name="hora_fin" id="crono_hora_fin" class="form-control shadow-sm" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Descripción / Notas</label>
                    <textarea name="descripcion" id="crono_descripcion" class="form-control shadow-sm" rows="2" placeholder="Puntos a tratar, lugar o indicaciones..."></textarea>
                </div>

                <!-- GESTOR DE PARTICIPANTES CON ROL INDIVIDUAL + ROLES RÁPIDOS -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-primary mb-0"><i class="bi bi-people-fill me-1"></i>Participantes y Rol Individual</h6>
                                <small class="text-muted">Agrega trabajadores y asigna un rol específico a cada uno.</small>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <div class="input-group input-group-sm" style="width: auto;">
                                    <span class="input-group-text bg-body">Rol al añadir:</span>
                                    <select id="cronoRolDefecto" class="form-select form-select-sm fw-bold">
                                        <?php foreach ($rolesDisponibles as $rd): ?>
                                            <option value="<?= htmlspecialchars($rd['nombre']) ?>" <?= $rd['nombre'] === 'Asistente' ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($rd['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-outline-success fw-bold" onclick="abrirModalRolRapido()" title="Crear nuevo rol rápido">
                                        <i class="bi bi-plus-lg"></i> Rol Rápido
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <!-- COLUMNA IZQUIERDA: BUSCAR Y AÑADIR TRABAJADORES -->
                            <div class="col-lg-5">
                                <label class="form-label small fw-bold text-secondary mb-1">1. Seleccionar Trabajadores</label>
                                <div class="row g-1 mb-2">
                                    <div class="col-7">
                                        <input type="text" id="cronoFiltroPart" class="form-control form-control-sm" placeholder="Nombre, cédula o cargo...">
                                    </div>
                                    <div class="col-5">
                                        <select id="cronoFiltroCat" class="form-select form-select-sm">
                                            <option value="0">Todas las áreas</option>
                                            <option value="1">Docente</option>
                                            <option value="2">Administrativo</option>
                                            <option value="3">Obrero</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="list-group crono-picker-box border rounded-3 bg-body" id="cronoListaDisponibles"></div>
                            </div>

                            <!-- COLUMNA DERECHA: CONVOCADOS CON SU ROL INDIVIDUAL -->
                            <div class="col-lg-7">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-bold text-success mb-0">
                                        2. Convocados al Evento <span class="badge bg-primary-subtle text-primary ms-1" id="cronoContPart">0 seleccionados</span>
                                    </label>
                                    <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0" onclick="limpiarSeleccionParticipantes()">Quitar todos</button>
                                </div>

                                <div class="crono-assigned-box border rounded-3 bg-body p-2 d-flex flex-column gap-2" id="cronoListaAsignados"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-body border-top">
                <button type="submit" class="btn btn-primary w-100 fw-bold">Guardar Actividad y Participantes</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL SECUNDARIO: CREAR / GESTIONAR ROLES RÁPIDOS DE PARTICIPACIÓN -->
<div class="modal fade" id="modalQuickAddRol" tabindex="-1" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-badge-fill me-2"></i>Nuevo Rol Rápido</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <div class="mb-2">
                    <label class="form-label small fw-bold text-muted">Nombre del Rol en la Actividad</label>
                    <input type="text" id="quick_nombre_rol" class="form-control form-control-sm" maxlength="60" placeholder="Ej: Moderador, Relator, Secretario...">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Color de Insignia</label>
                    <select id="quick_color_rol" class="form-select form-select-sm fw-bold">
                        <option value="primary">🔵 Azul (Principal)</option>
                        <option value="info">🩵 Celeste (Informativo)</option>
                        <option value="success">🟢 Verde (Coordinación)</option>
                        <option value="warning">🟡 Amarillo (Apoyo)</option>
                        <option value="danger">🔴 Rojo (Especial)</option>
                        <option value="secondary" selected>⚫ Gris (Estándar)</option>
                    </select>
                </div>
                <button type="button" class="btn btn-success btn-sm w-100 fw-bold mb-3" id="btnGuardarQuickRol" onclick="guardarRolRapido()">
                    <i class="bi bi-check-lg me-1"></i> Guardar y Usar Rol
                </button>

                <div class="border-top pt-2">
                    <div class="small fw-bold text-muted mb-1">Roles creados rápidamente:</div>
                    <div id="listaRolesRapidosCustom" class="d-flex flex-column gap-1" style="max-height: 120px; overflow-y: auto;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const FECHA_CRONO_ACTUAL = <?= json_encode($fechaFiltro) ?>;
const PERSONAL_ACTIVO_CRONO = <?= json_encode($personalActivo, JSON_UNESCAPED_UNICODE) ?>;
const PUEDE_ELIMINAR_ROL_CRONO = <?= $puedeEliminar ? 'true' : 'false' ?>;
let ROLES_DISPONIBLES_CRONO = <?= json_encode($rolesDisponibles, JSON_UNESCAPED_UNICODE) ?>;
let participantesSeleccionados = [];

const COLORES_ROLES_MAPA = {
    primary:   'bg-primary-subtle text-primary border border-primary-subtle',
    info:      'bg-info-subtle text-info-emphasis border border-info-subtle',
    success:   'bg-success-subtle text-success border border-success-subtle',
    warning:   'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
    danger:    'bg-danger-subtle text-danger border border-danger-subtle',
    secondary: 'bg-body-secondary text-body border'
};

function sincronizarJsonParticipantes(dispararEvento = true) {
    const inp = document.getElementById('crono_participantes_json');
    if (!inp) return;
    inp.value = JSON.stringify(participantesSeleccionados.map(p => ({ id: p.id, rol: p.rol })));
    if (dispararEvento) {
        inp.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

function actualizarContadorParticipantes() {
    const bdg = document.getElementById('cronoContPart');
    if (!bdg) return;
    const count = participantesSeleccionados.length;
    bdg.innerText = count === 1 ? '1 seleccionado' : `${count} seleccionados`;
}

function renderizarDisponiblesCronograma() {
    const cont = document.getElementById('cronoListaDisponibles');
    if (!cont) return;

    const q = (document.getElementById('cronoFiltroPart')?.value || '').trim().toLowerCase();
    const cat = parseInt(document.getElementById('cronoFiltroCat')?.value || '0', 10);
    const idsAgregados = new Set(participantesSeleccionados.map(p => Number(p.id)));

    const filtrados = PERSONAL_ACTIVO_CRONO.filter(p => {
        if (cat > 0 && Number(p.tipo_id) !== cat) return false;
        if (q) {
            const txt = `${p.apellidos} ${p.nombres} ${p.cedula} ${p.cargo}`.toLowerCase();
            if (!txt.includes(q)) return false;
        }
        return true;
    });

    cont.innerHTML = '';
    if (filtrados.length === 0) {
        cont.innerHTML = '<div class="p-3 text-center small text-muted">No hay trabajadores que coincidan.</div>';
        return;
    }

    filtrados.forEach(p => {
        const yaEsta = idsAgregados.has(Number(p.id));
        const row = document.createElement('div');
        row.className = 'list-group-item d-flex justify-content-between align-items-center gap-2 py-2 px-2 crono-worker-item';

        const info = document.createElement('div');
        info.className = 'text-truncate';
        const nom = document.createElement('div');
        nom.className = 'small fw-bold text-truncate';
        nom.textContent = `${p.apellidos}, ${p.nombres}`;
        const sub = document.createElement('small');
        sub.className = 'text-muted d-block text-truncate';
        sub.style.fontSize = '0.72rem';
        sub.textContent = `V-${p.cedula} · ${p.cargo}`;
        info.appendChild(nom);
        info.appendChild(sub);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = yaEsta
            ? 'btn btn-sm btn-success rounded-pill px-2 py-0 text-nowrap disabled'
            : 'btn btn-sm btn-outline-primary rounded-pill px-2 py-0 text-nowrap fw-bold';
        btn.innerHTML = yaEsta ? '<i class="bi bi-check-lg"></i>' : '<i class="bi bi-plus-lg me-1"></i>Agregar';
        if (!yaEsta) {
            btn.addEventListener('click', () => agregarParticipanteCrono(p));
        }

        row.appendChild(info);
        row.appendChild(btn);
        cont.appendChild(row);
    });
}

function renderizarAsignadosCronograma() {
    const cont = document.getElementById('cronoListaAsignados');
    if (!cont) return;

    actualizarContadorParticipantes();
    cont.innerHTML = '';

    if (participantesSeleccionados.length === 0) {
        cont.innerHTML = `
            <div class="text-center text-muted py-4 small">
                <i class="bi bi-person-plus fs-3 opacity-25 d-block mb-1"></i>
                Haz clic en <strong>+ Agregar</strong> en la lista izquierda para convocar participantes y asignarles un rol individual.
            </div>
        `;
        return;
    }

    participantesSeleccionados.forEach(part => {
        const item = document.createElement('div');
        item.className = 'd-flex flex-wrap flex-sm-nowrap justify-content-between align-items-center gap-2 p-2 rounded-3 bg-body-tertiary border';

        const info = document.createElement('div');
        info.className = 'flex-grow-1 text-truncate';
        info.style.minWidth = '140px';

        const nom = document.createElement('div');
        nom.className = 'small fw-bold text-truncate';
        nom.textContent = part.nombre;
        if (part.inactivo) {
            const bdg = document.createElement('span');
            bdg.className = 'badge bg-secondary ms-1';
            bdg.textContent = 'No activo';
            nom.appendChild(bdg);
        }

        const ced = document.createElement('small');
        ced.className = 'text-muted';
        ced.style.fontSize = '0.72rem';
        ced.textContent = `V-${part.cedula || ''}`;

        info.appendChild(nom);
        info.appendChild(ced);

        const controles = document.createElement('div');
        controles.className = 'd-flex align-items-center gap-2';

        const selRol = document.createElement('select');
        selRol.className = 'form-select form-select-sm fw-semibold';
        selRol.style.minWidth = '155px';
        selRol.setAttribute('aria-label', 'Rol de ' + part.nombre);

        let existeEnCat = false;
        ROLES_DISPONIBLES_CRONO.forEach(r => {
            const opt = new Option(r.nombre, r.nombre);
            if (r.nombre.toLowerCase() === (part.rol || '').toLowerCase()) {
                opt.selected = true;
                existeEnCat = true;
            }
            selRol.add(opt);
        });
        if (!existeEnCat && part.rol) {
            const optExtra = new Option(part.rol, part.rol, true, true);
            selRol.add(optExtra);
        }

        selRol.addEventListener('change', () => {
            part.rol = selRol.value;
            sincronizarJsonParticipantes(true);
        });

        const btnDel = document.createElement('button');
        btnDel.type = 'button';
        btnDel.className = 'btn btn-sm btn-outline-danger rounded-circle';
        btnDel.title = 'Quitar participante';
        btnDel.innerHTML = '<i class="bi bi-x-lg"></i>';
        btnDel.addEventListener('click', () => {
            participantesSeleccionados = participantesSeleccionados.filter(x => Number(x.id) !== Number(part.id));
            sincronizarJsonParticipantes(true);
            renderizarAsignadosCronograma();
            renderizarDisponiblesCronograma();
        });

        controles.appendChild(selRol);
        controles.appendChild(btnDel);
        item.appendChild(info);
        item.appendChild(controles);
        cont.appendChild(item);
    });
}

function agregarParticipanteCrono(p) {
    if (participantesSeleccionados.some(x => Number(x.id) === Number(p.id))) return;
    const rolDefecto = document.getElementById('cronoRolDefecto')?.value || 'Asistente';
    participantesSeleccionados.push({
        id: Number(p.id),
        nombre: `${p.apellidos}, ${p.nombres}`,
        cedula: p.cedula,
        rol: rolDefecto,
        inactivo: false
    });
    sincronizarJsonParticipantes(true);
    renderizarAsignadosCronograma();
    renderizarDisponiblesCronograma();
}

function limpiarSeleccionParticipantes() {
    participantesSeleccionados = [];
    sincronizarJsonParticipantes(true);
    renderizarAsignadosCronograma();
    renderizarDisponiblesCronograma();
}

function refrescarSelectorRolDefecto(seleccionarNombre = null) {
    const sel = document.getElementById('cronoRolDefecto');
    if (!sel) return;
    const valPrevio = seleccionarNombre || sel.value || 'Asistente';
    sel.innerHTML = '';
    ROLES_DISPONIBLES_CRONO.forEach(r => {
        const opt = new Option(r.nombre, r.nombre);
        if (r.nombre === valPrevio) opt.selected = true;
        sel.add(opt);
    });
}

function limpiarModalCronograma() {
    if (!document.getElementById('crono_accion')) return;
    document.getElementById('cronoModalTitulo').innerHTML = '<i class="bi bi-calendar-plus me-2"></i>Nueva Actividad Institucional';
    document.getElementById('crono_accion').value = 'crear';
    document.getElementById('crono_id').value = '';
    document.getElementById('crono_titulo').value = '';
    document.getElementById('crono_fecha').value = FECHA_CRONO_ACTUAL;
    document.getElementById('crono_hora_inicio').value = '';
    document.getElementById('crono_hora_fin').value = '';
    document.getElementById('crono_descripcion').value = '';

    const filtro = document.getElementById('cronoFiltroPart');
    const fCat   = document.getElementById('cronoFiltroCat');
    if (filtro) filtro.value = '';
    if (fCat) fCat.value = '0';

    participantesSeleccionados = [];
    sincronizarJsonParticipantes(false);
    renderizarAsignadosCronograma();
    renderizarDisponiblesCronograma();
}

function cargarEdicionCronograma(btn) {
    if (!document.getElementById('crono_accion')) return;
    let ev = null;
    try {
        ev = JSON.parse(btn.getAttribute('data-evento'));
    } catch (e) {
        return;
    }

    document.getElementById('cronoModalTitulo').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Editar Actividad';
    document.getElementById('crono_accion').value = 'editar';
    document.getElementById('crono_id').value = ev.id;
    document.getElementById('crono_titulo').value = ev.titulo || '';
    document.getElementById('crono_fecha').value = ev.fecha || FECHA_CRONO_ACTUAL;
    document.getElementById('crono_hora_inicio').value = ev.hora_inicio || '';
    document.getElementById('crono_hora_fin').value = ev.hora_fin || '';
    document.getElementById('crono_descripcion').value = ev.descripcion || '';

    const filtro = document.getElementById('cronoFiltroPart');
    const fCat   = document.getElementById('cronoFiltroCat');
    if (filtro) filtro.value = '';
    if (fCat) fCat.value = '0';

    const idsActivos = new Set(PERSONAL_ACTIVO_CRONO.map(p => Number(p.id)));
    participantesSeleccionados = (ev.participantes || []).map(p => ({
        id: Number(p.id),
        nombre: p.nombre,
        cedula: p.cedula,
        rol: p.rol || 'Asistente',
        inactivo: !idsActivos.has(Number(p.id))
    }));

    sincronizarJsonParticipantes(false);
    renderizarAsignadosCronograma();
    renderizarDisponiblesCronograma();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRegistro')).show();
}

function abrirModalRolRapido() {
    document.getElementById('quick_nombre_rol').value = '';
    document.getElementById('quick_color_rol').value = 'secondary';
    renderizarListaRolesCustom();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalQuickAddRol')).show();
    setTimeout(() => document.getElementById('quick_nombre_rol')?.focus(), 200);
}

function renderizarListaRolesCustom() {
    const cont = document.getElementById('listaRolesRapidosCustom');
    if (!cont) return;
    const customs = ROLES_DISPONIBLES_CRONO.filter(r => Number(r.es_sistema) !== 1);
    cont.innerHTML = '';

    if (customs.length === 0) {
        cont.innerHTML = '<small class="text-muted">Aún no hay roles personalizados.</small>';
        return;
    }

    customs.forEach(r => {
        const row = document.createElement('div');
        row.className = 'd-flex justify-content-between align-items-center bg-body px-2 py-1 rounded border';

        const bdg = document.createElement('span');
        bdg.className = 'badge rounded-pill ' + (COLORES_ROLES_MAPA[r.color_badge] || COLORES_ROLES_MAPA.secondary);
        bdg.textContent = r.nombre;
        row.appendChild(bdg);

        if (PUEDE_ELIMINAR_ROL_CRONO) {
            const btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'btn btn-sm p-0 text-danger border-0';
            btnDel.title = 'Eliminar rol';
            btnDel.innerHTML = '<i class="bi bi-trash"></i>';
            btnDel.addEventListener('click', () => eliminarRolRapido(r.id));
            row.appendChild(btnDel);
        }
        cont.appendChild(row);
    });
}

async function guardarRolRapido() {
    const nombre = document.getElementById('quick_nombre_rol')?.value.trim() || '';
    const color  = document.getElementById('quick_color_rol')?.value || 'secondary';
    const btn    = document.getElementById('btnGuardarQuickRol');

    if (!nombre) {
        alert('Escribe el nombre del nuevo rol.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    try {
        const fd = new FormData();
        fd.append('csrf_token', window.CSRF_TOKEN || '');
        fd.append('ajax_accion', 'crear_rol_rapido');
        fd.append('nombre', nombre);
        fd.append('color_badge', color);

        const res = await fetch('cronograma.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        const data = await res.json();

        if (res.ok && data.success && data.rol) {
            ROLES_DISPONIBLES_CRONO.push(data.rol);
            refrescarSelectorRolDefecto(data.rol.nombre);
            renderizarAsignadosCronograma();
            renderizarListaRolesCustom();
            bootstrap.Modal.getInstance(document.getElementById('modalQuickAddRol'))?.hide();
        } else {
            alert('Error: ' + (data.error || 'No se pudo guardar el rol.'));
        }
    } catch (err) {
        alert('Error de conexión al guardar el rol rápido.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Guardar y Usar Rol';
    }
}

async function eliminarRolRapido(id) {
    if (!confirm('¿Eliminar este rol personalizado?')) return;
    try {
        const fd = new FormData();
        fd.append('csrf_token', window.CSRF_TOKEN || '');
        fd.append('ajax_accion', 'eliminar_rol_rapido');
        fd.append('id', id);

        const res = await fetch('cronograma.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        const data = await res.json();
        if (res.ok && data.success) {
            ROLES_DISPONIBLES_CRONO = ROLES_DISPONIBLES_CRONO.filter(r => Number(r.id) !== Number(id));
            refrescarSelectorRolDefecto();
            renderizarAsignadosCronograma();
            renderizarListaRolesCustom();
        } else {
            alert(data.error || 'No se pudo eliminar el rol.');
        }
    } catch (err) {
        alert('Error de conexión al eliminar el rol.');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    renderizarDisponiblesCronograma();
    renderizarAsignadosCronograma();

    document.getElementById('cronoFiltroPart')?.addEventListener('input', renderizarDisponiblesCronograma);
    document.getElementById('cronoFiltroCat')?.addEventListener('change', renderizarDisponiblesCronograma);

    // Mantener scroll del modal principal al cerrar el modal secundario de rol rápido
    document.getElementById('modalQuickAddRol')?.addEventListener('hidden.bs.modal', () => {
        if (document.getElementById('modalRegistro')?.classList.contains('show')) {
            document.body.classList.add('modal-open');
        }
    });

    // Reconstruir filas si footer.php restauró un borrador guardado con participantes_json
    document.getElementById('modalRegistro')?.addEventListener('shown.bs.modal', () => {
        setTimeout(() => {
            const inpJson = document.getElementById('crono_participantes_json');
            const accion  = document.getElementById('crono_accion')?.value;
            if (!inpJson || accion !== 'crear') return;
            try {
                const arr = JSON.parse(inpJson.value || '[]');
                if (Array.isArray(arr) && arr.length > 0 && participantesSeleccionados.length === 0) {
                    const mapaPers = new Map(PERSONAL_ACTIVO_CRONO.map(p => [Number(p.id), p]));
                    participantesSeleccionados = arr
                        .filter(x => mapaPers.has(Number(x.id)))
                        .map(x => {
                            const p = mapaPers.get(Number(x.id));
                            return {
                                id: Number(p.id),
                                nombre: `${p.apellidos}, ${p.nombres}`,
                                cedula: p.cedula,
                                rol: x.rol || 'Asistente',
                                inactivo: false
                            };
                        });
                    renderizarAsignadosCronograma();
                    renderizarDisponiblesCronograma();
                }
            } catch (e) {}
        }, 110);
    });

    document.getElementById('formCronograma')?.addEventListener('submit', function(e) {
        const hIni = document.getElementById('crono_hora_inicio')?.value || '';
        const hFin = document.getElementById('crono_hora_fin')?.value || '';
        if (hIni && hFin && hFin <= hIni) {
            e.preventDefault();
            alert('La hora de finalización debe ser posterior a la hora de inicio.');
            return;
        }
        sincronizarJsonParticipantes(false);
    });
});
</script>

<?php include '../Includes/footer.php'; ?>