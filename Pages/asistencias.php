<?php
require_once '../PHP/connection.php';
date_default_timezone_set('America/Caracas');

// 1. RESPALDO DEFENSIVO DE CONFIGURACIÓN DE JORNADA
if (!function_exists('asegurarTablaConfigSistema')) {
    function asegurarTablaConfigSistema($pdo) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `configuracion_sistema` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `clave` VARCHAR(60) NOT NULL UNIQUE,
            `valor` VARCHAR(255) NOT NULL,
            `descripcion` VARCHAR(255) DEFAULT NULL,
            `actualizado_en` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }
}
if (!function_exists('obtenerHoraInicioJornada')) {
    function obtenerHoraInicioJornada($pdo) {
        try {
            $st = $pdo->prepare("SELECT valor FROM configuracion_sistema WHERE clave = 'hora_inicio_jornada' LIMIT 1");
            $st->execute();
            $val = trim((string)$st->fetchColumn());
            if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', $val)) {
                return strlen($val) === 5 ? ($val . ':00') : $val;
            }
        } catch (Exception $e) {}
        return '07:00:00';
    }
}
if (!function_exists('obtenerHoraFinJornada')) {
    function obtenerHoraFinJornada($pdo) {
        try {
            $st = $pdo->prepare("SELECT valor FROM configuracion_sistema WHERE clave = 'hora_fin_jornada' LIMIT 1");
            $st->execute();
            $val = trim((string)$st->fetchColumn());
            if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', $val)) {
                return strlen($val) === 5 ? ($val . ':00') : $val;
            }
        } catch (Exception $e) {}
        return '18:00:00';
    }
}
if (!function_exists('obtenerDiasCierreJornada')) {
    function obtenerDiasCierreJornada($pdo) {
        try {
            $st = $pdo->prepare("SELECT valor FROM configuracion_sistema WHERE clave = 'dias_cierre_jornada' LIMIT 1");
            $st->execute();
            $val = trim((string)$st->fetchColumn());
            if ($val === 'lun_vie') return '1,2,3,4,5';
            if ($val === 'lun_sab') return '1,2,3,4,5,6';
            if ($val === 'todos')   return '1,2,3,4,5,6,7';
            if ($val !== '') return $val;
        } catch (Exception $e) {}
        return '1,2,3,4,5';
    }
}

// 2. PROTECCIÓN RBAC DE LA VISTA (HTTP 403)
exigirAccesoVista($pdo, '/Pages/asistencias.php', 'LEER');
$uid = $_SESSION['admin_id'] ?? 0;

$puedeCrear               = tienePermisoVista($pdo, $uid, '/Pages/asistencias.php', 'CREAR');
$puedeEditar              = tienePermisoVista($pdo, $uid, '/Pages/asistencias.php', 'EDITAR');
$puedeEliminar            = tienePermisoVista($pdo, $uid, '/Pages/asistencias.php', 'ELIMINAR');
$puedeConfigHorarioCierre = ($puedeEditar || tienePermisoVista($pdo, $uid, '/Pages/configuracion.php', 'CREAR'));

$hora_inicio_jornada = obtenerHoraInicioJornada($pdo);
$hora_fin_jornada    = obtenerHoraFinJornada($pdo);
$dias_cierre_jornada = obtenerDiasCierreJornada($pdo);

$hoy         = date('Y-m-d');
$hora_actual = date('H:i:s');

$fechaFiltro = $_GET['fecha_filtro'] ?? $hoy;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFiltro)) {
    $fechaFiltro = $hoy;
}

// Helper para convertir el string de días en array de enteros (1=Lun .. 7=Dom)
function parsearDiasJornada($diasStr) {
    if ($diasStr === 'todos' || $diasStr === '1,2,3,4,5,6,7') return [1,2,3,4,5,6,7];
    if ($diasStr === 'lun_sab') return [1,2,3,4,5,6];
    if ($diasStr === 'lun_vie') return [1,2,3,4,5];
    $arr = array_filter(array_map('intval', explode(',', (string)$diasStr)), fn($d) => $d >= 1 && $d <= 7);
    return !empty($arr) ? array_values(array_unique($arr)) : [1,2,3,4,5];
}

$diasActivosArray = parsearDiasJornada($dias_cierre_jornada);

function fechaAplicaParaCierre($fechaEvaluar, $diasActivos) {
    $diaSemana = (int)date('N', strtotime($fechaEvaluar)); // 1=Lun .. 7=Dom
    return in_array($diaSemana, $diasActivos, true);
}

function procesarCierreAutomatico($pdo, $fechaEvaluar, $horaCierre = '18:00:00', $diasActivos = [1,2,3,4,5], $forzar = false) {
    if (!$forzar && !fechaAplicaParaCierre($fechaEvaluar, $diasActivos)) return ['cerradas' => 0, 'ausentes' => 0];
    try {
        $pdo->beginTransaction();

        $stUpd = $pdo->prepare("
            UPDATE asistencias 
            SET hora_salida = ?, 
                cierre_automatico = 1, 
                observaciones = TRIM(CONCAT(IFNULL(observaciones, ''), ' [Salida cerrada automáticamente]'))
            WHERE fecha = ? AND hora_entrada IS NOT NULL AND hora_salida IS NULL
        ");
        $stUpd->execute([$horaCierre, $fechaEvaluar]);
        $cerradas = $stUpd->rowCount();

        $stIns = $pdo->prepare("
            INSERT IGNORE INTO asistencias (personal_id, fecha, estado_asistencia, cierre_automatico, observaciones)
            SELECT p.id, ?, 'Ausente', 1, '[Inasistencia automática al finalizar la jornada]'
            FROM personal p
            WHERE p.estado_laboral = 'Activo'
              AND p.fecha_ingreso <= ?
              AND NOT EXISTS (SELECT 1 FROM asistencias a WHERE a.personal_id = p.id AND a.fecha = ?)
        ");
        $stIns->execute([$fechaEvaluar, $fechaEvaluar, $fechaEvaluar]);
        $ausentes = $stIns->rowCount();

        if ($cerradas > 0 || $ausentes > 0) {
            registrarHistorial($pdo, 'Asistencias', 'ACTUALIZAR', "Cierre de jornada ($fechaEvaluar): $cerradas salidas cerradas, $ausentes ausencias automáticas.");
        }

        $pdo->commit();
        return ['cerradas' => $cerradas, 'ausentes' => $ausentes];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['cerradas' => 0, 'ausentes' => 0];
    }
}

$diaAplicaCierre = fechaAplicaParaCierre($fechaFiltro, $diasActivosArray);
$limitePasado    = date('Y-m-d', strtotime($hoy . ' -7 days'));

// Ejecutar cierre automático al terminar la jornada de hoy o en días recientes pasados
if (($puedeCrear || $puedeEditar) && $diaAplicaCierre && $fechaFiltro >= $limitePasado && ($fechaFiltro < $hoy || ($fechaFiltro === $hoy && $hora_actual >= $hora_fin_jornada))) {
    procesarCierreAutomatico($pdo, $fechaFiltro, $hora_fin_jornada, $diasActivosArray, false);
}

// 3. PROCESAMIENTO POST CON VALIDACIÓN CSRF Y RBAC ESTRICTA (HTTP 403)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCSRF();
    $a = $_POST['accion'] ?? '';
    $estadosValidos = ['Presente', 'Ausente', 'Retardo', 'Falta Justificada'];

    try {
        if ($a === 'actualizar_horario_jornada') {
            if (!$puedeConfigHorarioCierre) {
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para modificar el horario de jornada.");
            }
            asegurarTablaConfigSistema($pdo);

            $horaIniRaw  = trim($_POST['hora_inicio_jornada'] ?? '');
            $horaFinRaw  = trim($_POST['hora_fin_jornada'] ?? '');
            $diasSelRaw  = $_POST['dias_semana_cierre'] ?? [];
            $fechaRet    = $_POST['fecha_filtro'] ?? $fechaFiltro;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRet)) $fechaRet = $hoy;

            // Procesar los 7 días seleccionados
            $diasValidados = [];
            if (is_array($diasSelRaw)) {
                foreach ($diasSelRaw as $dNum) {
                    $dInt = intval($dNum);
                    if ($dInt >= 1 && $dInt <= 7) $diasValidados[] = $dInt;
                }
            }
            sort($diasValidados);
            if (empty($diasValidados)) {
                $diasValidados = [1, 2, 3, 4, 5]; // Fallback por defecto a Lunes-Viernes
            }
            $diasGuardar = implode(',', array_unique($diasValidados));

            if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', $horaIniRaw) ||
                !preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', $horaFinRaw)) {
                header("Location: asistencias.php?fecha_filtro=" . urlencode($fechaRet) . "&msg=error_datos");
                exit;
            }

            $horaIni = strlen($horaIniRaw) === 5 ? ($horaIniRaw . ':00') : $horaIniRaw;
            $horaFin = strlen($horaFinRaw) === 5 ? ($horaFinRaw . ':00') : $horaFinRaw;
            if ($horaFin <= $horaIni) {
                header("Location: asistencias.php?fecha_filtro=" . urlencode($fechaRet) . "&msg=error_horario");
                exit;
            }

            $pdo->beginTransaction();
            $stCfg = $pdo->prepare("
                INSERT INTO configuracion_sistema (clave, valor, descripcion)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE valor = VALUES(valor)
            ");
            $stCfg->execute(['hora_inicio_jornada', $horaIni, 'Hora oficial de inicio de la jornada laboral']);
            $stCfg->execute(['hora_fin_jornada', $horaFin, 'Hora oficial de cierre automático de la jornada laboral']);
            $stCfg->execute(['dias_cierre_jornada', $diasGuardar, 'Días con cierre automático de jornada (1=Lun .. 7=Dom)']);

            registrarHistorial($pdo, 'configuracion_sistema', 'ACTUALIZAR', "Actualizó jornada laboral: $horaIni a $horaFin (Días: $diasGuardar).");
            $pdo->commit();

            // Si la hora de cierre ya pasó hoy y hoy es uno de los días marcados, ejecutarlo
            if ($fechaRet === $hoy && $hora_actual >= $horaFin && fechaAplicaParaCierre($hoy, $diasValidados)) {
                procesarCierreAutomatico($pdo, $hoy, $horaFin, $diasValidados, false);
            }

            header("Location: asistencias.php?fecha_filtro=" . urlencode($fechaRet) . "&msg=hora_actualizada");
            exit;
        }
        elseif ($a === 'cerrar_jornada_ahora') {
            if (!$puedeConfigHorarioCierre) {
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para ejecutar el cierre manual de jornada.");
            }
            $fechaRet = $_POST['fecha_filtro'] ?? $fechaFiltro;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRet)) $fechaRet = $hoy;

            $res = procesarCierreAutomatico($pdo, $fechaRet, $hora_fin_jornada, $diasActivosArray, true);
            header("Location: asistencias.php?fecha_filtro=" . urlencode($fechaRet) . "&msg=cierre_ejecutado&cerr=" . (int)$res['cerradas'] . "&aus=" . (int)$res['ausentes']);
            exit;
        }

        $pdo->beginTransaction();

        if ($a === 'registro_rapido_cedula') {
            if (!$puedeCrear && !$puedeEditar) {
                $pdo->rollBack(); http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para registrar asistencias.");
            }
            $fecha_reg = $_POST['fecha_rapida'] ?? $hoy;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_reg)) $fecha_reg = $hoy;

            $cedula_limpia = preg_replace('/[^0-9]/', '', $_POST['cedula_rapida'] ?? '');
            if (empty($cedula_limpia)) {
                $pdo->commit();
                header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha_reg) . "&msg=cedula_vacia");
                exit;
            }

            $stmtP = $pdo->prepare("SELECT id, nombres, apellidos FROM personal WHERE REPLACE(REPLACE(REPLACE(UPPER(cedula), 'V', ''), '-', ''), '.', '') = ? AND estado_laboral = 'Activo' LIMIT 1");
            $stmtP->execute([$cedula_limpia]);
            $trabajador = $stmtP->fetch();

            if (!$trabajador) {
                $pdo->commit();
                header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha_reg) . "&msg=no_encontrado");
                exit;
            }

            $pid = (int)$trabajador['id'];
            $nombreComp = $trabajador['nombres'] . ' ' . $trabajador['apellidos'];
            $stmtAsist = $pdo->prepare("SELECT * FROM asistencias WHERE personal_id = ? AND fecha = ?");
            $stmtAsist->execute([$pid, $fecha_reg]);
            $existe = $stmtAsist->fetch();

            if (!$existe) {
                if (!$puedeCrear) {
                    $pdo->rollBack(); http_response_code(403);
                    die("Acceso denegado (HTTP 403): Sin permiso para crear registros de asistencia.");
                }
                $pdo->prepare("INSERT INTO asistencias (personal_id, fecha, hora_entrada, estado_asistencia, observaciones) VALUES (?, ?, ?, 'Presente', 'Registro rápido por cédula')")
                    ->execute([$pid, $fecha_reg, $hora_actual]);
                registrarHistorial($pdo, 'Asistencias', 'CREAR', "Entrada rápida por cédula ($cedula_limpia - $nombreComp).", $pdo->lastInsertId());
                $pdo->commit();
                header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha_reg) . "&msg=rapido_entrada&emp=" . urlencode($nombreComp));
                exit;
            } else {
                if (!$puedeEditar) {
                    $pdo->rollBack(); http_response_code(403);
                    die("Acceso denegado (HTTP 403): Sin permiso para actualizar asistencias existentes.");
                }
                if ($existe['estado_asistencia'] === 'Ausente' && (int)$existe['cierre_automatico'] === 1) {
                    $pdo->prepare("UPDATE asistencias SET estado_asistencia = 'Presente', hora_entrada = ?, cierre_automatico = 0, observaciones = 'Presente (Actualizado por cédula)' WHERE id = ?")
                        ->execute([$hora_actual, $existe['id']]);
                    registrarHistorial($pdo, 'Asistencias', 'ACTUALIZAR', "Actualizó entrada rápida ($nombreComp).", $existe['id']);
                    $pdo->commit();
                    header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha_reg) . "&msg=rapido_entrada&emp=" . urlencode($nombreComp));
                    exit;
                } elseif (empty($existe['hora_salida']) && !empty($existe['hora_entrada'])) {
                    $pdo->prepare("UPDATE asistencias SET hora_salida = ?, cierre_automatico = 0 WHERE id = ?")
                        ->execute([$hora_actual, $existe['id']]);
                    registrarHistorial($pdo, 'Asistencias', 'ACTUALIZAR', "Salida rápida por cédula ($cedula_limpia - $nombreComp).", $existe['id']);
                    $pdo->commit();
                    header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha_reg) . "&msg=rapido_salida&emp=" . urlencode($nombreComp));
                    exit;
                } else {
                    $pdo->commit();
                    header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha_reg) . "&msg=ya_completo&emp=" . urlencode($nombreComp));
                    exit;
                }
            }
        }
        elseif ($a === 'crear' || $a === 'editar') {
            $personal_id = intval($_POST['personal_id'] ?? 0);
            $fecha       = trim($_POST['fecha'] ?? '');
            $estado      = trim($_POST['estado_asistencia'] ?? '');
            $obs         = substr(trim($_POST['observaciones'] ?? ''), 0, 255);
            $hEntRaw     = trim($_POST['hora_entrada'] ?? '');
            $hSalRaw     = trim($_POST['hora_salida'] ?? '');
            $hora_entrada = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hEntRaw) ? $hEntRaw : null;
            $hora_salida  = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hSalRaw) ? $hSalRaw : null;

            $chkP = $pdo->prepare("SELECT id FROM personal WHERE id = ? LIMIT 1");
            $chkP->execute([$personal_id]);
            if (!$chkP->fetchColumn() || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !in_array($estado, $estadosValidos, true)) {
                $pdo->rollBack();
                header("Location: asistencias.php?fecha_filtro=" . urlencode($fechaFiltro) . "&msg=error_datos");
                exit;
            }

            if ($a === 'crear') {
                $stmtCheck = $pdo->prepare("SELECT id FROM asistencias WHERE personal_id = ? AND fecha = ?");
                $stmtCheck->execute([$personal_id, $fecha]);
                $existeId = $stmtCheck->fetchColumn();

                if ($existeId) {
                    if (!$puedeEditar) {
                        $pdo->rollBack(); http_response_code(403);
                        die("Acceso denegado (HTTP 403): Sin permiso para modificar asistencias existentes.");
                    }
                    $pdo->prepare("UPDATE asistencias SET hora_entrada=?, hora_salida=?, estado_asistencia=?, cierre_automatico=0, observaciones=? WHERE id=?")
                        ->execute([$hora_entrada, $hora_salida, $estado, $obs, $existeId]);
                    registrarHistorial($pdo, 'Asistencias', 'ACTUALIZAR', "Actualizó novedad automáticamente el $fecha.", $existeId);
                    $pdo->commit();
                    header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha) . "&msg=auto_editado");
                    exit;
                } else {
                    if (!$puedeCrear) {
                        $pdo->rollBack(); http_response_code(403);
                        die("Acceso denegado (HTTP 403): Sin permiso para registrar asistencias.");
                    }
                    $pdo->prepare("INSERT INTO asistencias (personal_id, fecha, hora_entrada, hora_salida, estado_asistencia, observaciones) VALUES (?, ?, ?, ?, ?, ?)")
                        ->execute([$personal_id, $fecha, $hora_entrada, $hora_salida, $estado, $obs]);
                    registrarHistorial($pdo, 'Asistencias', 'CREAR', "Registró $estado el $fecha.", $pdo->lastInsertId());
                    $pdo->commit();
                    header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha) . "&msg=creado");
                    exit;
                }
            } else {
                if (!$puedeEditar) {
                    $pdo->rollBack(); http_response_code(403);
                    die("Acceso denegado (HTTP 403): Sin permiso para editar asistencias.");
                }
                $id = intval($_POST['id'] ?? 0);
                if ($id <= 0) {
                    $pdo->rollBack();
                    header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha) . "&msg=error_datos");
                    exit;
                }
                $pdo->prepare("UPDATE asistencias SET personal_id=?, fecha=?, hora_entrada=?, hora_salida=?, estado_asistencia=?, cierre_automatico=0, observaciones=? WHERE id=?")
                    ->execute([$personal_id, $fecha, $hora_entrada, $hora_salida, $estado, $obs, $id]);
                registrarHistorial($pdo, 'Asistencias', 'ACTUALIZAR', "Actualizó novedad de $estado.", $id);
                $pdo->commit();
                header("Location: asistencias.php?fecha_filtro=" . urlencode($fecha) . "&msg=editado");
                exit;
            }
        }
        elseif ($a === 'eliminar') {
            if (!$puedeEliminar) {
                $pdo->rollBack(); http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para eliminar asistencias.");
            }
            $id = intval($_POST['id'] ?? 0);
            $fechaRet = $_POST['fecha_filtro'] ?? $fechaFiltro;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRet)) $fechaRet = $hoy;

            if ($id > 0) {
                $pdo->prepare("DELETE FROM asistencias WHERE id=?")->execute([$id]);
                registrarHistorial($pdo, 'Asistencias', 'ELIMINAR', "Eliminó un registro de asistencia #$id.", $id);
            }
            $pdo->commit();
            header("Location: asistencias.php?fecha_filtro=" . urlencode($fechaRet) . "&msg=eliminado");
            exit;
        }
        $pdo->rollBack();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Error DB: " . htmlspecialchars($e->getMessage()));
    }
}

$ayer   = date('Y-m-d', strtotime($fechaFiltro . ' -1 day'));
$manana = date('Y-m-d', strtotime($fechaFiltro . ' +1 day'));

$asistencias = $pdo->prepare("
    SELECT a.*, p.nombres, p.apellidos, p.cedula,
           COALESCE(MAX(t.nombre), 'Sin Categoría') as tipo_personal,
           MAX(t.id) as tipo_personal_id 
    FROM asistencias a 
    JOIN personal p ON a.personal_id = p.id
    LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
    LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
    LEFT JOIN cat_tipos_personal t ON c.cat_tipo_personal_id = t.id
    WHERE a.fecha = ? 
    GROUP BY a.id, a.personal_id, a.fecha, a.hora_entrada, a.hora_salida, a.estado_asistencia, a.cierre_automatico, a.observaciones, p.nombres, p.apellidos, p.cedula
    ORDER BY a.id DESC
");
$asistencias->execute([$fechaFiltro]);
$datos = $asistencias->fetchAll();

// Verificar si quedan trabajadores activos sin listar o sin hora de salida hoy para disparo automático al terminar la jornada
$stFalt = $pdo->prepare("
    SELECT COUNT(*)
    FROM personal p
    WHERE p.estado_laboral = 'Activo'
      AND p.fecha_ingreso <= ?
      AND NOT EXISTS (SELECT 1 FROM asistencias a WHERE a.personal_id = p.id AND a.fecha = ?)
");
$stFalt->execute([$fechaFiltro, $fechaFiltro]);
$faltantesFecha = (int)$stFalt->fetchColumn();

$stSinSal = $pdo->prepare("SELECT COUNT(*) FROM asistencias WHERE fecha = ? AND hora_entrada IS NOT NULL AND hora_salida IS NULL");
$stSinSal->execute([$fechaFiltro]);
$sinSalidaFecha = (int)$stSinSal->fetchColumn();

$pendienteCierreEnVivo = ($fechaFiltro === $hoy && ($puedeCrear || $puedeEditar) && $diaAplicaCierre && ($faltantesFecha > 0 || $sinSalidaFecha > 0));

$todo_personal_raw = ($puedeCrear || $puedeEditar)
    ? $pdo->query("
        SELECT p.id, p.cedula, CONCAT(p.apellidos, ', ', p.nombres) as nombre,
               COALESCE(MAX(t.nombre), 'Sin Categoría') as tipo
        FROM personal p 
        LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id 
        LEFT JOIN cat_tipos_personal t ON c.cat_tipo_personal_id = t.id 
        WHERE p.estado_laboral = 'Activo' 
        GROUP BY p.id, p.cedula, p.nombres, p.apellidos
        ORDER BY p.apellidos ASC
    ")->fetchAll()
    : [];

$personal_agrupado = [];
foreach ($todo_personal_raw as $p) {
    $personal_agrupado[$p['tipo']][] = ['id' => (int)$p['id'], 'nombre' => $p['nombre']];
}

$kpi_ausentes = 0; $kpi_retardos = 0; $kpi_justificados = 0; $kpi_presentes = 0;
foreach ($datos as $d) {
    if ($d['estado_asistencia'] == 'Ausente') $kpi_ausentes++;
    if ($d['estado_asistencia'] == 'Retardo') $kpi_retardos++;
    if ($d['estado_asistencia'] == 'Falta Justificada') $kpi_justificados++;
    if ($d['estado_asistencia'] == 'Presente') $kpi_presentes++;
}

$dia_inicio = date('Y-m-d', strtotime($fechaFiltro . ' -3 days'));
$dia_fin    = date('Y-m-d', strtotime($fechaFiltro . ' +3 days'));

$stmtSem = $pdo->prepare("
    SELECT fecha, SUM(estado_asistencia = 'Ausente') as ausentes, SUM(estado_asistencia = 'Retardo') as retardos,
           SUM(estado_asistencia = 'Falta Justificada') as justificados, SUM(estado_asistencia = 'Presente') as presentes, COUNT(*) as total
    FROM asistencias WHERE fecha BETWEEN ? AND ? GROUP BY fecha
");
$stmtSem->execute([$dia_inicio, $dia_fin]);
$diasSemaforo = [];
foreach ($stmtSem->fetchAll(PDO::FETCH_ASSOC) as $s) $diasSemaforo[$s['fecha']] = $s;

// Nombres y abreviaturas para los 7 días
$diasSemanaCatalogo = [
    1 => ['abr' => 'LUN', 'nombre' => 'Lunes'],
    2 => ['abr' => 'MAR', 'nombre' => 'Martes'],
    3 => ['abr' => 'MIÉ', 'nombre' => 'Miércoles'],
    4 => ['abr' => 'JUE', 'nombre' => 'Jueves'],
    5 => ['abr' => 'VIE', 'nombre' => 'Viernes'],
    6 => ['abr' => 'SÁB', 'nombre' => 'Sábado'],
    7 => ['abr' => 'DOM', 'nombre' => 'Domingo']
];

// Generar texto descriptivo de los días activos
if (count($diasActivosArray) === 7) {
    $resumenDiasTexto = 'Toda la semana (Lun–Dom)';
} elseif ($diasActivosArray === [1,2,3,4,5]) {
    $resumenDiasTexto = 'Lunes a Viernes';
} elseif ($diasActivosArray === [1,2,3,4,5,6]) {
    $resumenDiasTexto = 'Lunes a Sábado';
} else {
    $abrs = [];
    foreach ($diasActivosArray as $dNum) {
        if (isset($diasSemanaCatalogo[$dNum])) $abrs[] = $diasSemanaCatalogo[$dNum]['abr'];
    }
    $resumenDiasTexto = !empty($abrs) ? implode(', ', $abrs) : 'Sin días configurados';
}

if ($hora_actual < $hora_inicio_jornada) {
    $estadoJornadaBadge = '<span class="badge bg-secondary-subtle text-secondary border">Por iniciar</span>';
} elseif ($hora_actual < $hora_fin_jornada) {
    $estadoJornadaBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle">En curso</span>';
} else {
    $estadoJornadaBadge = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Finalizada</span>';
}

include '../Includes/header.php'; include '../Includes/sidebar.php';
?>
<style>
.pulse-badge { animation: pulse 2s infinite; }
@keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.4); } 70% { box-shadow: 0 0 0 6px rgba(220, 53, 69, 0); } 100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); } }
.pulse-warning { animation: pulse-w 2s infinite; }
@keyframes pulse-w { 0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.4); } 70% { box-shadow: 0 0 0 6px rgba(255, 193, 7, 0); } 100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); } }
.day-card { transition: all 0.2s ease-in-out; border-radius: 12px; min-width: 105px; }
.day-card:hover { transform: translateY(-3px); }
.dot-indicator { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }

/* 7 CUADROS AZULES DE DÍAS DE LA SEMANA */
.grid-7-dias {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 0.5rem;
}
@media (max-width: 576px) {
    .grid-7-dias {
        grid-template-columns: repeat(4, 1fr);
    }
}
.box-dia-semana {
    border: 2px solid var(--bs-border-color);
    background-color: var(--bs-body-bg);
    color: var(--bs-body-color);
    border-radius: 0.85rem;
    padding: 0.65rem 0.25rem;
    cursor: pointer;
    user-select: none;
    text-align: center;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 72px;
}
.box-dia-semana:hover {
    border-color: var(--bs-primary);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(var(--bs-primary-rgb), 0.18);
}
.btn-check-dia:checked + .box-dia-semana {
    background-color: var(--bs-primary) !important;
    border-color: var(--bs-primary) !important;
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(var(--bs-primary-rgb), 0.35);
    transform: translateY(-2px);
}
.btn-check-dia:checked + .box-dia-semana .dia-indicador {
    background-color: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}
.dia-indicador {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background-color: var(--bs-secondary-bg);
    color: var(--bs-secondary-color);
    font-size: 0.7rem;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-top: 4px;
}
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-person-bounding-box me-2 text-primary"></i> Control de Asistencias</h2>
        <div class="text-muted small d-flex flex-wrap align-items-center gap-2">
            <span>
                Jornada: <strong><?= date('h:i A', strtotime($hora_inicio_jornada)) ?></strong> – <strong><?= date('h:i A', strtotime($hora_fin_jornada)) ?></strong>
                <span class="text-muted">(<?= htmlspecialchars($resumenDiasTexto) ?>)</span>
            </span>
            <?= $estadoJornadaBadge ?>
            <span>| Reloj: <span id="relojVivo" class="fw-bold text-primary"><?= date('h:i:s A') ?></span></span>
            <?php if ($puedeConfigHorarioCierre): ?>
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill py-0 px-2 fw-bold" data-bs-toggle="modal" data-bs-target="#modalHorarioJornada" title="Editar inicio, fin y días de jornada">
                    <i class="bi bi-clock-history me-1"></i> Editar Jornada
                </button>
                <?php if ($faltantesFecha > 0 || $sinSalidaFecha > 0): ?>
                <form action="" method="POST" class="d-inline" onsubmit="return confirm('¿Ejecutar el cierre de jornada ahora para el <?= date('d/m/Y', strtotime($fechaFiltro)) ?>? Los trabajadores activos sin registro quedarán como Ausentes y se cerrarán las salidas abiertas.');">
                    <?= campoCSRF() ?>
                    <input type="hidden" name="accion" value="cerrar_jornada_ahora">
                    <input type="hidden" name="fecha_filtro" value="<?= htmlspecialchars($fechaFiltro) ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill py-0 px-2 fw-bold" title="Marcar ausentes no listados y cerrar salidas abiertas ahora">
                        <i class="bi bi-door-closed-fill me-1"></i> Cerrar Jornada Ahora (<?= $faltantesFecha + $sinSalidaFecha ?>)
                    </button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($puedeCrear): ?>
    <button class="btn btn-outline-primary shadow-sm rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalRegistro" onclick="limpiarModalAsistencia()">
        <i class="bi bi-clipboard-plus me-1"></i> Reportar Novedad Manual
    </button>
    <?php endif; ?>
</div>

<?php if ($puedeCrear): ?>
<div class="card shadow-sm border-0 rounded-4 mb-4 border-start border-5 border-success bg-success-subtle">
    <div class="card-body p-3">
        <form action="" method="POST" class="row g-2 align-items-center">
            <?= campoCSRF() ?>
            <input type="hidden" name="accion" value="registro_rapido_cedula">
            <input type="hidden" name="fecha_rapida" value="<?= htmlspecialchars($fechaFiltro) ?>">
            <div class="col-md-4">
                <div class="d-flex align-items-center text-success-emphasis">
                    <i class="bi bi-lightning-charge-fill fs-2 me-2"></i>
                    <div><h6 class="fw-bold mb-0">Asistencia Rápida por Cédula</h6><small class="opacity-75">Escribe la cédula y presiona <strong>Enter</strong> (Entrada / Salida).</small></div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="input-group input-group-lg shadow-sm">
                    <span class="input-group-text bg-body border-0 text-success fw-bold"><i class="bi bi-person-vcard"></i></span>
                    <input type="text" name="cedula_rapida" list="listaCedulasRapidas" class="form-control border-0 fw-bold" placeholder="Ej: 12345678..." autocomplete="off" autofocus required>
                    <datalist id="listaCedulasRapidas">
                        <?php foreach ($todo_personal_raw as $pr): ?><option value="<?= htmlspecialchars($pr['cedula']) ?>"><?= htmlspecialchars($pr['nombre']) ?> (<?= htmlspecialchars($pr['tipo']) ?>)</option><?php endforeach; ?>
                    </datalist>
                </div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-success btn-lg w-100 fw-bold shadow-sm rounded-3"><i class="bi bi-check2-circle me-1"></i> Marcar Presente</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): $empName = htmlspecialchars($_GET['emp'] ?? ''); ?>
    <?php if ($_GET['msg'] == 'rapido_entrada'): ?><div class="alert alert-success alert-dismissible shadow-sm fade show py-2"><i class="bi bi-box-arrow-in-right me-2 fs-5"></i> <strong>¡Entrada Registrada!</strong> Se marcó como <b>Presente</b> a <strong><?= $empName ?></strong>.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'rapido_salida'): ?><div class="alert alert-primary alert-dismissible shadow-sm fade show py-2"><i class="bi bi-box-arrow-right me-2 fs-5"></i> <strong>¡Salida Registrada!</strong> Se cerró la jornada laboral de <strong><?= $empName ?></strong>.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'ya_completo'): ?><div class="alert alert-info alert-dismissible shadow-sm fade show py-2"><i class="bi bi-info-circle-fill me-2"></i> <strong><?= $empName ?></strong> ya tiene registrada tanto su entrada como su salida hoy.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'no_encontrado'): ?><div class="alert alert-danger alert-dismissible shadow-sm fade show py-2"><i class="bi bi-person-x-fill me-2"></i> <strong>No encontrado:</strong> No existe ningún trabajador <b>Activo</b> con esa cédula.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'creado'): ?><div class="alert alert-success alert-dismissible shadow-sm fade show py-2"><i class="bi bi-check-circle-fill me-2"></i> Asistencia registrada correctamente.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'editado'): ?><div class="alert alert-info alert-dismissible shadow-sm fade show py-2"><i class="bi bi-pencil-fill me-2"></i> Registro actualizado.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'auto_editado'): ?><div class="alert alert-warning alert-dismissible border-warning shadow-sm fade show py-2"><i class="bi bi-exclamation-triangle-fill me-2"></i> <strong>Aviso:</strong> El trabajador ya tenía un registro en esta fecha; la información fue actualizada.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'eliminado'): ?><div class="alert alert-danger alert-dismissible shadow-sm fade show py-2"><i class="bi bi-trash-fill me-2"></i> Novedad eliminada.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'hora_actualizada'): ?><div class="alert alert-success alert-dismissible shadow-sm fade show py-2"><i class="bi bi-clock-fill me-2"></i> Horario de jornada actualizado: <strong><?= date('h:i A', strtotime($hora_inicio_jornada)) ?></strong> – <strong><?= date('h:i A', strtotime($hora_fin_jornada)) ?></strong> (<?= htmlspecialchars($resumenDiasTexto) ?>).<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'cierre_ejecutado'): ?><div class="alert alert-info alert-dismissible shadow-sm fade show py-2"><i class="bi bi-door-closed-fill me-2"></i> <strong>Cierre de jornada completado:</strong> <?= intval($_GET['cerr'] ?? 0) ?> salidas cerradas y <?= intval($_GET['aus'] ?? 0) ?> trabajadores no listados marcados como <b>Ausentes</b>.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'cierre_auto_ejecutado'): ?><div class="alert alert-warning alert-dismissible shadow-sm fade show py-2"><i class="bi bi-alarm-fill me-2"></i> <strong>Fin de jornada alcanzado:</strong> El cierre automático se ejecutó marcando como <b>Ausentes</b> a los trabajadores activos no listados y cerrando salidas abiertas.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'error_horario'): ?><div class="alert alert-warning alert-dismissible shadow-sm fade show py-2"><i class="bi bi-exclamation-triangle-fill me-2"></i> La hora de fin de jornada debe ser posterior a la hora de inicio.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php elseif ($_GET['msg'] == 'error_datos'): ?><div class="alert alert-warning alert-dismissible shadow-sm fade show py-2"><i class="bi bi-exclamation-circle-fill me-2"></i> Verifica los datos ingresados antes de guardar.<button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
<?php endif; ?>

<?php if ($fechaFiltro === $hoy && !$diaAplicaCierre && ($faltantesFecha > 0 || $sinSalidaFecha > 0)): ?>
<div class="alert alert-secondary py-2 px-3 small shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-calendar2-week me-1"></i> Hoy no corresponde al rango automático configurado (<strong><?= htmlspecialchars($resumenDiasTexto) ?></strong>). Puedes marcar el día en <em>Editar Jornada</em> o presionar <em>Cerrar Jornada Ahora</em>.</span>
</div>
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
                <span class="small fw-bold text-muted"><i class="bi bi-calendar3 me-1"></i>Seleccionar Fecha:</span>
                <input type="date" name="fecha_filtro" class="form-control form-control-sm shadow-sm" value="<?= htmlspecialchars($fechaFiltro) ?>" onchange="this.form.submit()" style="width: 155px;">
            </form>
        </div>

        <div class="d-flex overflow-auto gap-2 text-center pb-1">
            <?php 
            for ($i = -3; $i <= 3; $i++): 
                $diaActual = date('Y-m-d', strtotime($fechaFiltro . " $i day"));
                $esSeleccionado = ($diaActual == $fechaFiltro);
                $esHoy = ($diaActual == $hoy);
                $datosSemaforo = $diasSemaforo[$diaActual] ?? null;
                $diasEsp = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
                $nombreDia = $diasEsp[date('w', strtotime($diaActual))];
                $fechaNum = date('d/m', strtotime($diaActual));
            ?>
            <a href="?fecha_filtro=<?= urlencode($diaActual) ?>" class="day-card text-decoration-none flex-fill p-2 border <?= $esSeleccionado ? 'border-primary border-2 bg-primary text-white shadow' : 'bg-body border-secondary-subtle text-body' ?>">
                <span class="small fw-bold <?= $esSeleccionado ? 'text-white' : ($esHoy ? 'text-primary' : 'text-muted') ?>"><?= $nombreDia ?> <?= $esHoy ? '★' : '' ?></span>
                <h6 class="mb-2 fw-black <?= $esSeleccionado ? 'text-white' : '' ?>"><?= $fechaNum ?></h6>
                <div class="d-flex justify-content-center align-items-center gap-1" style="min-height: 14px;">
                    <?php if ($datosSemaforo && $datosSemaforo['total'] > 0): ?>
                        <?php if ($datosSemaforo['presentes'] > 0): ?><span class="dot-indicator bg-success" title="<?= (int)$datosSemaforo['presentes'] ?> Presentes"></span><?php endif; ?>
                        <?php if ($datosSemaforo['retardos'] > 0): ?><span class="dot-indicator bg-warning" title="<?= (int)$datosSemaforo['retardos'] ?> Retardos"></span><?php endif; ?>
                        <?php if ($datosSemaforo['justificados'] > 0): ?><span class="dot-indicator bg-info" title="<?= (int)$datosSemaforo['justificados'] ?> Justificados"></span><?php endif; ?>
                        <?php if ($datosSemaforo['ausentes'] > 0): ?><span class="dot-indicator bg-danger" title="<?= (int)$datosSemaforo['ausentes'] ?> Ausencias"></span><?php endif; ?>
                    <?php else: ?><span class="text-muted" style="font-size: 0.65rem;">—</span><?php endif; ?>
                </div>
            </a>
            <?php endfor; ?>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3 mb-2"><div class="card border-0 bg-success-subtle text-success shadow-sm rounded-4 h-100"><div class="card-body d-flex justify-content-between align-items-center p-3"><div><h6 class="fw-bold mb-1">Personal Presente</h6><h2 class="mb-0 fw-black"><?= $kpi_presentes ?></h2></div><i class="bi bi-person-check-fill fs-1 opacity-50"></i></div></div></div>
    <div class="col-md-3 mb-2"><div class="card border-0 bg-info-subtle text-info-emphasis shadow-sm rounded-4 h-100"><div class="card-body d-flex justify-content-between align-items-center p-3"><div><h6 class="fw-bold mb-1">Faltas Justificadas</h6><h2 class="mb-0 fw-black"><?= $kpi_justificados ?></h2></div><i class="bi bi-file-medical-fill fs-1 opacity-50"></i></div></div></div>
    <div class="col-md-3 mb-2"><div class="card border-0 bg-warning-subtle text-warning-emphasis shadow-sm rounded-4 h-100"><div class="card-body d-flex justify-content-between align-items-center p-3"><div><h6 class="fw-bold mb-1">Llegadas Tardías</h6><h2 class="mb-0 fw-black"><?= $kpi_retardos ?></h2></div><i class="bi bi-clock-history fs-1 opacity-50"></i></div></div></div>
    <div class="col-md-3 mb-2"><div class="card border-0 bg-danger-subtle text-danger shadow-sm rounded-4 h-100"><div class="card-body d-flex justify-content-between align-items-center p-3"><div><h6 class="fw-bold mb-1">Ausencias / Inasist.</h6><h2 class="mb-0 fw-black"><?= $kpi_ausentes ?></h2></div><i class="bi bi-person-x-fill fs-1 opacity-50"></i></div></div></div>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light text-secondary">
                <tr>
                    <th class="ps-4">Cédula</th><th>Categoría</th><th>Trabajador Involucrado</th><th>Entrada / Salida</th><th>Condición</th><th>Observaciones</th>
                    <?php if ($puedeEditar || $puedeEliminar): ?><th class="text-center">Acción</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (count($datos) > 0): ?>
                    <?php foreach ($datos as $d): ?>
                    <tr>
                        <td class="ps-4 fw-bold text-muted">V-<?= htmlspecialchars($d['cedula']) ?></td>
                        <td><span class="badge bg-body-secondary text-body border rounded-pill"><?= htmlspecialchars($d['tipo_personal'] ?? 'N/A') ?></span></td>
                        <td class="fw-bold"><?= htmlspecialchars($d['apellidos'] . ', ' . $d['nombres']) ?></td>
                        <td class="small">
                            <?php if ($d['hora_entrada'] || $d['hora_salida']): ?>
                                <span class="text-success fw-bold"><i class="bi bi-box-arrow-in-right"></i> <?= $d['hora_entrada'] ? date('h:i A', strtotime($d['hora_entrada'])) : '--' ?></span><br>
                                <span class="text-primary fw-bold"><i class="bi bi-box-arrow-right"></i> <?= $d['hora_salida'] ? date('h:i A', strtotime($d['hora_salida'])) : '<span class="text-warning">En turno</span>' ?></span>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            if ($d['estado_asistencia'] == 'Ausente') echo "<span class='badge bg-danger pulse-badge rounded-pill px-3 py-2'><i class='bi bi-x-circle me-1'></i> AUSENTE</span>";
                            elseif ($d['estado_asistencia'] == 'Retardo') echo "<span class='badge bg-warning text-dark pulse-warning rounded-pill px-3 py-2'><i class='bi bi-clock me-1'></i> RETARDO</span>";
                            elseif ($d['estado_asistencia'] == 'Falta Justificada') echo "<span class='badge bg-info text-dark rounded-pill px-3 py-2'><i class='bi bi-file-medical me-1'></i> JUSTIFICADO</span>";
                            elseif ($d['estado_asistencia'] == 'Presente') echo "<span class='badge bg-success rounded-pill px-3 py-2'><i class='bi bi-check-circle me-1'></i> PRESENTE</span>";
                            if (!empty($d['cierre_automatico']) && (int)$d['cierre_automatico'] === 1) echo " <span class='badge bg-secondary-subtle text-secondary border ms-1'>Auto</span>";
                            ?>
                        </td>
                        <td class="text-muted small"><i class="bi bi-quote opacity-50 me-1"></i><?= htmlspecialchars($d['observaciones'] ?? '') ?: 'Sin observaciones.' ?></td>
                        <?php if ($puedeEditar || $puedeEliminar): ?>
                        <td class="text-center text-nowrap">
                            <?php if ($puedeEditar): ?>
                            <button class="btn btn-sm btn-icon-theme text-warning rounded-circle me-1" onclick='cargarEdicionAsistencia(<?= htmlspecialchars(json_encode($d), ENT_QUOTES, 'UTF-8') ?>)' title="Editar Registro"><i class="bi bi-pencil"></i></button>
                            <?php endif; ?>
                            <?php if ($puedeEliminar): ?>
                            <form action="" method="POST" class="d-inline" onsubmit="return confirm('¿Deshacer este registro?');">
                                <?= campoCSRF() ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                <input type="hidden" name="fecha_filtro" value="<?= htmlspecialchars($fechaFiltro) ?>">
                                <button class="btn btn-sm btn-icon-theme text-danger rounded-circle" title="Eliminar"><i class="bi bi-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="<?= ($puedeEditar || $puedeEliminar) ? 7 : 6 ?>" class="text-center text-muted py-5"><i class="bi bi-calendar-x fs-1 opacity-25 d-block mb-3"></i><h5 class="fw-bold">Sin Registros aún</h5><p>No hay asistencias guardadas para el <?= date('d/m/Y', strtotime($fechaFiltro)) ?>.</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($puedeCrear || $puedeEditar): ?>
<div class="modal fade" id="modalRegistro" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header bg-primary text-white"><h5 class="modal-title" id="asistModalTitulo">Registrar Control de Asistencia</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <form action="" method="POST"><div class="modal-body">
        <?= campoCSRF() ?>
        <input type="hidden" name="accion" id="asist_accion" value="crear"><input type="hidden" name="id" id="asist_id">
        <div id="alertaEdicion" class="alert alert-warning d-none py-2 px-3 small mb-3 border-warning shadow-sm"><i class="bi bi-exclamation-triangle-fill me-1 fs-6"></i> <strong>Aviso:</strong> Esta persona ya tiene un reporte hoy. Al guardar, se <b>actualizará (sobrescribirá)</b> el existente.</div>
        <div class="mb-3"><label class="form-label small fw-bold">Fecha</label><input type="date" name="fecha" id="asist_fecha" class="form-control" value="<?= htmlspecialchars($fechaFiltro) ?>" required></div>
        <div class="mb-3"><label class="form-label small fw-bold">Tipo de Personal</label><select id="select_tipo" class="form-select" required onchange="cargarPersonal()"><option value="">Seleccione...</option><?php foreach (array_keys($personal_agrupado) as $tipo): ?><option value="<?= htmlspecialchars($tipo) ?>"><?= htmlspecialchars($tipo) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label class="form-label small fw-bold">Seleccionar Persona</label><select name="personal_id" id="select_persona" class="form-select" required disabled><option value="">Primero seleccione el tipo...</option></select></div>
        <div class="row mb-3"><div class="col-6"><label class="form-label small fw-bold">Hora Entrada (Opcional)</label><input type="time" name="hora_entrada" id="asist_entrada" class="form-control"></div><div class="col-6"><label class="form-label small fw-bold">Hora Salida (Opcional)</label><input type="time" name="hora_salida" id="asist_salida" class="form-control"></div></div>
        <div class="mb-3"><label class="form-label small fw-bold">Estado Reportado</label><select name="estado_asistencia" id="asist_estado" class="form-select" required><option value="Presente">Presente (Asistencia Regular)</option><option value="Ausente">Ausente (Injustificada)</option><option value="Falta Justificada">Falta Justificada / Permiso</option><option value="Retardo">Llegada con Retardo</option></select></div>
        <div class="mb-3"><label class="form-label small fw-bold">Motivo / Observaciones</label><textarea name="observaciones" id="asist_observaciones" class="form-control" maxlength="255" rows="2"></textarea></div>
    </div><div class="modal-footer"><button type="submit" class="btn btn-primary w-100 fw-bold">Guardar Registro</button></div></form>
</div></div></div>
<?php endif; ?>

<!-- MODAL HORARIO DE JORNADA CON 7 CUADROS AZULES DE DÍAS -->
<?php if ($puedeConfigHorarioCierre): ?>
<div class="modal fade" id="modalHorarioJornada" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold"><i class="bi bi-clock-history me-2 text-warning"></i>Configurar Jornada Laboral</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST" id="formConfigJornada">
                <div class="modal-body bg-body-tertiary">
                    <?= campoCSRF() ?>
                    <input type="hidden" name="accion" value="actualizar_horario_jornada">
                    <input type="hidden" name="fecha_filtro" value="<?= htmlspecialchars($fechaFiltro) ?>">
                    
                    <div class="alert alert-info bg-info-subtle text-info-emphasis border-0 small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Al finalizar la jornada en los días activos, el sistema cerrará automáticamente las salidas y marcará como <strong>Ausente (Auto)</strong> a todo trabajador que no tenga asistencia registrada.
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold"><i class="bi bi-sunrise-fill text-warning me-1"></i>Inicio de Jornada:</label>
                            <input type="time" name="hora_inicio_jornada" class="form-control fw-bold" value="<?= htmlspecialchars(substr($hora_inicio_jornada, 0, 5)) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold"><i class="bi bi-sunset-fill text-danger me-1"></i>Fin de Jornada (Cierre):</label>
                            <input type="time" name="hora_fin_jornada" class="form-control fw-bold" value="<?= htmlspecialchars(substr($hora_fin_jornada, 0, 5)) ?>" required>
                        </div>
                    </div>

                    <!-- 7 CUADROS AZULES: UNO POR DÍA DE LA SEMANA -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label small fw-bold mb-0">
                                <i class="bi bi-calendar-week-fill text-primary me-1"></i>Días con Cierre Automático:
                            </label>
                            <span class="badge bg-primary-subtle text-primary" id="contadorDiasActivos">5 días</span>
                        </div>
                        
                        <div class="grid-7-dias mb-2">
                            <?php foreach ($diasSemanaCatalogo as $numDia => $infoDia): 
                                $marcado = in_array($numDia, $diasActivosArray, true);
                            ?>
                            <div>
                                <input type="checkbox" 
                                       class="btn-check btn-check-dia" 
                                       name="dias_semana_cierre[]" 
                                       id="dia_box_<?= $numDia ?>" 
                                       value="<?= $numDia ?>" 
                                       <?= $marcado ? 'checked' : '' ?> 
                                       autocomplete="off"
                                       onchange="actualizarContadorDiasModal()">
                                <label class="box-dia-semana" for="dia_box_<?= $numDia ?>" title="<?= htmlspecialchars($infoDia['nombre']) ?>">
                                    <span class="fw-bold" style="font-size: 0.85rem;"><?= htmlspecialchars($infoDia['abr']) ?></span>
                                    <span class="dia-indicador"><i class="bi bi-check-lg"></i></span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- BOTONES DE SELECCIÓN RÁPIDA -->
                        <div class="d-flex flex-wrap gap-1 justify-content-center pt-1">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 fw-semibold" style="font-size: 0.75rem;" onclick="marcarDiasJornadaPreset([1,2,3,4,5])">
                                Lunes a Viernes
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 fw-semibold" style="font-size: 0.75rem;" onclick="marcarDiasJornadaPreset([1,2,3,4,5,6])">
                                Lunes a Sábado
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 fw-semibold" style="font-size: 0.75rem;" onclick="marcarDiasJornadaPreset([1,2,3,4,5,6,7])">
                                Toda la semana
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2 fw-semibold" style="font-size: 0.75rem;" onclick="marcarDiasJornadaPreset([])">
                                Limpiar
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-body">
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Guardar Configuración de Jornada</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function actualizarContadorDiasModal() {
    const checks = document.querySelectorAll('.btn-check-dia:checked');
    const badge = document.getElementById('contadorDiasActivos');
    if (badge) {
        badge.innerText = checks.length === 1 ? '1 día' : `${checks.length} días`;
    }
}
function marcarDiasJornadaPreset(diasArray) {
    document.querySelectorAll('.btn-check-dia').forEach(chk => {
        const val = parseInt(chk.value, 10);
        chk.checked = diasArray.includes(val);
    });
    actualizarContadorDiasModal();
}
document.addEventListener("DOMContentLoaded", () => {
    actualizarContadorDiasModal();
});
</script>
<?php endif; ?>

<script>
const dataPersonal = <?= json_encode($personal_agrupado, JSON_UNESCAPED_UNICODE) ?>;
const asistenciasHoy = <?= json_encode($datos, JSON_UNESCAPED_UNICODE) ?>;
const HORA_FIN_JORNADA = <?= json_encode($hora_fin_jornada) ?>;
const FECHA_FILTRO_ACT = <?= json_encode($fechaFiltro) ?>;
const PENDIENTE_CIERRE_HOY = <?= $pendienteCierreEnVivo ? 'true' : 'false' ?>;
const SERVER_OFFSET_MS = <?= (time() * 1000) ?> - Date.now();

setInterval(() => {
    const ahora = new Date(Date.now() + SERVER_OFFSET_MS);
    const rel = document.getElementById('relojVivo');
    if (rel) rel.innerText = ahora.toLocaleTimeString('es-VE', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });

    if (PENDIENTE_CIERRE_HOY && !window.__cierreRecargado) {
        const hh = String(ahora.getHours()).padStart(2, '0');
        const mm = String(ahora.getMinutes()).padStart(2, '0');
        const ss = String(ahora.getSeconds()).padStart(2, '0');
        const actual24 = `${hh}:${mm}:${ss}`;
        if (actual24 >= HORA_FIN_JORNADA) {
            window.__cierreRecargado = true;
            window.location.href = '?fecha_filtro=' + encodeURIComponent(FECHA_FILTRO_ACT) + '&msg=cierre_auto_ejecutado';
        }
    }
}, 1000);

function cargarPersonal(selectedId = null) {
    const tipo = document.getElementById('select_tipo')?.value;
    const select = document.getElementById('select_persona');
    if (!select) return;
    select.innerHTML = '<option value="">Seleccione a la persona...</option>';
    if (tipo && dataPersonal[tipo]) {
        select.disabled = false;
        dataPersonal[tipo].forEach(p => { let opt = new Option(p.nombre, p.id); if (selectedId && selectedId == p.id) opt.selected = true; select.add(opt); });
    } else { select.disabled = true; }
    verificarDuplicado();
}
document.getElementById('select_persona')?.addEventListener('change', verificarDuplicado);
document.getElementById('asist_fecha')?.addEventListener('change', verificarDuplicado);

function verificarDuplicado() {
    let personalId = document.getElementById('select_persona')?.value;
    let fechaFiltroActual = <?= json_encode($fechaFiltro) ?>;
    let fechaInput = document.getElementById('asist_fecha')?.value;
    let alerta = document.getElementById('alertaEdicion');
    if (!alerta) return;
    if (personalId && fechaInput === fechaFiltroActual && document.getElementById('asist_accion')?.value === 'crear') {
        let reg = asistenciasHoy.find(a => a.personal_id == personalId);
        if (reg) {
            alerta.classList.remove('d-none');
            document.getElementById('asist_estado').value = reg.estado_asistencia;
            document.getElementById('asist_entrada').value = reg.hora_entrada ? reg.hora_entrada.substring(0,5) : '';
            document.getElementById('asist_salida').value = reg.hora_salida ? reg.hora_salida.substring(0,5) : '';
            document.getElementById('asist_observaciones').value = reg.observaciones || '';
        } else {
            alerta.classList.add('d-none');
            document.getElementById('asist_estado').value = 'Presente';
            document.getElementById('asist_entrada').value = '';
            document.getElementById('asist_salida').value = '';
            document.getElementById('asist_observaciones').value = '';
        }
    } else { alerta.classList.add('d-none'); }
}

function limpiarModalAsistencia() {
    if (!document.getElementById('asistModalTitulo')) return;
    document.getElementById('asistModalTitulo').innerText = 'Registrar Control de Asistencia';
    document.getElementById('asist_accion').value = 'crear';
    document.getElementById('asist_id').value = '';
    document.getElementById('asist_fecha').value = <?= json_encode($fechaFiltro) ?>;
    document.getElementById('select_tipo').value = '';
    document.getElementById('select_persona').innerHTML = '<option value="">Primero seleccione el tipo...</option>';
    document.getElementById('select_persona').disabled = true;
    document.getElementById('asist_estado').value = 'Presente';
    document.getElementById('asist_entrada').value = '';
    document.getElementById('asist_salida').value = '';
    document.getElementById('asist_observaciones').value = '';
    document.getElementById('alertaEdicion').classList.add('d-none');
}
function cargarEdicionAsistencia(d) {
    if (!document.getElementById('asistModalTitulo')) return;
    document.getElementById('asistModalTitulo').innerText = 'Editar Control de Asistencia';
    document.getElementById('asist_accion').value = 'editar';
    document.getElementById('asist_id').value = d.id;
    document.getElementById('asist_fecha').value = d.fecha;
    document.getElementById('asist_estado').value = d.estado_asistencia;
    document.getElementById('asist_entrada').value = d.hora_entrada ? d.hora_entrada.substring(0,5) : '';
    document.getElementById('asist_salida').value = d.hora_salida ? d.hora_salida.substring(0,5) : '';
    document.getElementById('asist_observaciones').value = d.observaciones || '';
    document.getElementById('alertaEdicion').classList.add('d-none');

    const tipoSel = document.getElementById('select_tipo');
    const tipoVal = (d.tipo_personal && dataPersonal[d.tipo_personal]) ? d.tipo_personal : (Object.keys(dataPersonal)[0] || '');
    tipoSel.value = tipoVal;
    cargarPersonal(d.personal_id);

    const selPers = document.getElementById('select_persona');
    if (selPers && String(selPers.value) !== String(d.personal_id)) {
        selPers.disabled = false;
        const optTemp = new Option(`${d.apellidos}, ${d.nombres} (No activo)`, String(d.personal_id), true, true);
        selPers.add(optTemp);
        selPers.value = String(d.personal_id);
    }

    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRegistro')).show();
}
</script>

<?php include '../Includes/footer.php'; ?>