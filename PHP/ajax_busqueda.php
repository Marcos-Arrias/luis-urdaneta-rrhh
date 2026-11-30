<?php
require_once 'connection.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Sesión no iniciada.']);
    exit;
}

$uid = (int)$_SESSION['admin_id'];
$esSuperAdmin = ((int)($_SESSION['rol_id'] ?? 0) === 1 || strcasecmp($_SESSION['rol_nombre'] ?? '', 'SuperAdmin') === 0);
$modo = $_GET['modo'] ?? 'global';
$q = trim($_GET['q'] ?? '');
$tabla = $_GET['tabla'] ?? 'todos';

$qSoloNumeros = preg_replace('/[^0-9]/', '', $q);
$like = '%' . $q . '%';
$likeNum = !empty($qSoloNumeros) ? '%' . $qSoloNumeros . '%' : $like;

$tiposPermitidos = obtenerTiposPersonalPermitidos($pdo, $uid, 'LEER');

// MODO 1: SELECTOR IMPORTABLE DE TRABAJADORES
if ($modo === 'selector_personal') {
    if (empty($tiposPermitidos)) {
        echo json_encode(['success' => true, 'resultados' => []]);
        exit;
    }

    $tipo_filtro = intval($_GET['tipo_personal_id'] ?? 0);
    if ($tipo_filtro > 0 && !in_array($tipo_filtro, $tiposPermitidos, true)) {
        echo json_encode(['success' => true, 'resultados' => []]);
        exit;
    }

    $solo_activos = ($_GET['solo_activos'] ?? '0') === '1';
    $phTipos = implode(',', array_fill(0, count($tiposPermitidos), '?'));

    $sql = "
        SELECT p.id, p.cedula, p.nombres, p.apellidos, p.estado_laboral,
               MAX(c.nombre) as cargo, MAX(t.id) as tipo_id, MAX(t.nombre) as tipo_nombre
        FROM personal p
        INNER JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        INNER JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
        INNER JOIN cat_tipos_personal t ON c.cat_tipo_personal_id = t.id
        LEFT JOIN personal_datos_adicionales pda ON p.id = pda.personal_id
        LEFT JOIN cat_cargos_nominales ccn ON pda.cat_cargo_nominal_id = ccn.id
        WHERE t.id IN ($phTipos)
    ";
    $params = $tiposPermitidos;

    if ($q !== '') {
        $sql .= " AND (
            p.cedula LIKE ? OR
            REPLACE(REPLACE(UPPER(p.cedula), 'V-', ''), '.', '') LIKE ? OR
            p.nombres LIKE ? OR
            p.apellidos LIKE ? OR
            CONCAT(p.nombres, ' ', p.apellidos) LIKE ? OR
            CONCAT(p.apellidos, ' ', p.nombres) LIKE ? OR
            c.nombre LIKE ? OR
            ccn.denominacion LIKE ?
        )";
        array_push($params, $like, $likeNum, $like, $like, $like, $like, $like, $like);
    }

    if ($tipo_filtro > 0) {
        $sql .= " AND t.id = ?";
        $params[] = $tipo_filtro;
    }
    if ($solo_activos) {
        $sql .= " AND p.estado_laboral = 'Activo'";
    }

    $sql .= " GROUP BY p.id, p.cedula, p.nombres, p.apellidos, p.estado_laboral ORDER BY p.apellidos ASC LIMIT 25";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['success' => true, 'resultados' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

// MODO 2: BÚSQUEDA GLOBAL AVANZADA (CON FILTRADO ESTRICTO RBAC POR VISTA Y CATEGORÍA)
$resultados = [
    'personal'    => [],
    'documentos'  => [],
    'asistencias' => [],
    'horarios'    => [],
    'cronograma'  => []
];

$limit = ($tabla === 'todos') ? 6 : 25;

// 1. PERSONAL
if (($tabla === 'todos' || $tabla === 'personal') && !empty($tiposPermitidos)) {
    $f_tipo   = intval($_GET['p_tipo'] ?? 0);
    $f_estado = trim($_GET['p_estado'] ?? '');

    if ($f_tipo === 0 || in_array($f_tipo, $tiposPermitidos, true)) {
        $phTipos = implode(',', array_fill(0, count($tiposPermitidos), '?'));
        $sql = "
            SELECT p.id, p.cedula, p.nombres, p.apellidos, p.estado_laboral, p.fecha_ingreso,
                   MAX(c.nombre) as cargo, MAX(t.id) as tipo_id, MAX(t.nombre) as tipo_nombre,
                   MAX(ccn.denominacion) as cargo_nominal, MAX(cm.nombre) as municipio, MAX(cp.nombre) as parroquia,
                   (SELECT valor FROM personal_contactos WHERE personal_id = p.id AND tipo_contacto = 'Email' LIMIT 1) as correo_electronico,
                   (SELECT valor FROM personal_contactos WHERE personal_id = p.id AND tipo_contacto = 'Teléfono Personal' LIMIT 1) as telefono
            FROM personal p
            INNER JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
            INNER JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
            INNER JOIN cat_tipos_personal t ON c.cat_tipo_personal_id = t.id
            LEFT JOIN personal_datos_adicionales pda ON p.id = pda.personal_id
            LEFT JOIN cat_cargos_nominales ccn ON pda.cat_cargo_nominal_id = ccn.id
            LEFT JOIN cat_parroquias cp ON pda.cat_parroquia_id = cp.id
            LEFT JOIN cat_municipios cm ON cp.cat_municipio_id = cm.id
            LEFT JOIN personal_contactos pcon ON p.id = pcon.personal_id
            LEFT JOIN personal_salud_patologias psp ON p.id = psp.personal_id
            LEFT JOIN cat_patologias cpat ON psp.cat_patologia_id = cpat.id
            WHERE t.id IN ($phTipos)
        ";
        $params = $tiposPermitidos;

        if ($q !== '') {
            $sql .= " AND (
                p.cedula LIKE ? OR
                REPLACE(REPLACE(UPPER(p.cedula), 'V-', ''), '.', '') LIKE ? OR
                p.nombres LIKE ? OR
                p.apellidos LIKE ? OR
                CONCAT(p.nombres, ' ', p.apellidos) LIKE ? OR
                CONCAT(p.apellidos, ' ', p.nombres) LIKE ? OR
                c.nombre LIKE ? OR
                ccn.denominacion LIKE ? OR
                ccn.codigo LIKE ? OR
                pcon.valor LIKE ? OR
                cm.nombre LIKE ? OR
                cp.nombre LIKE ? OR
                pda.nivel_academico LIKE ? OR
                cpat.nombre LIKE ?
            )";
            array_push($params, $like, $likeNum, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        if ($f_tipo > 0) { $sql .= " AND t.id = ?"; $params[] = $f_tipo; }
        if ($f_estado !== '') { $sql .= " AND p.estado_laboral = ?"; $params[] = $f_estado; }

        $sql .= " GROUP BY p.id, p.cedula, p.nombres, p.apellidos, p.estado_laboral, p.fecha_ingreso ORDER BY p.apellidos ASC LIMIT $limit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultados['personal'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// 2. DOCUMENTOS (ARCO EXCLUSIVO + FILTRO RBAC POR TIPO DE PERSONAL Y VISTA)
if (($tabla === 'todos' || $tabla === 'documentos') && tienePermisoVista($pdo, $uid, '/Pages/documentos.php', 'LEER')) {
    $verCronograma  = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'LEER');
    $verAsistencias = tienePermisoVista($pdo, $uid, '/Pages/asistencias.php', 'LEER');

    $f_doc_tipo = intval($_GET['d_tipo'] ?? 0);
    $f_doc_ent  = trim($_GET['d_entidad'] ?? '');

    $bloqueadoPorEntidad = false;
    if (!$esSuperAdmin) {
        if ($f_doc_ent === 'personal' && empty($tiposPermitidos)) $bloqueadoPorEntidad = true;
        if ($f_doc_ent === 'cronograma_eventos' && !$verCronograma) $bloqueadoPorEntidad = true;
        if ($f_doc_ent === 'asistencias' && !$verAsistencias) $bloqueadoPorEntidad = true;
    }

    if (!$bloqueadoPorEntidad) {
        $sql = "
            SELECT d.id, d.codigo_archivo, d.nombre_original, d.ruta_archivo, d.mime_type, d.fecha_subida,
                   td.clave as tipo_clave, td.nombre as tipo_nombre,
                   GROUP_CONCAT(DISTINCT 
                       CASE 
                           WHEN de.personal_id IS NOT NULL THEN CONCAT('👤 ', p.apellidos, ', ', p.nombres)
                           WHEN de.cronograma_evento_id IS NOT NULL THEN CONCAT('📅 ', ce.titulo)
                           WHEN de.asistencia_id IS NOT NULL THEN CONCAT('📋 Asistencia ', DATE_FORMAT(a.fecha, '%d/%m/%Y'))
                           WHEN de.es_institucional = 1 THEN '🏛️ Documento General'
                           ELSE ''
                       END SEPARATOR ' | '
                   ) as vinculos_txt
            FROM documentos d
            JOIN cat_tipos_documentos td ON d.cat_tipo_documento_id = td.id
            LEFT JOIN documentos_enlaces de ON d.id = de.documento_id
            LEFT JOIN personal p ON de.personal_id = p.id
            LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
            LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
            LEFT JOIN cronograma_eventos ce ON de.cronograma_evento_id = ce.id
            LEFT JOIN asistencias a ON de.asistencia_id = a.id
            WHERE 1=1
        ";
        $params = [];

        if (!$esSuperAdmin) {
            $condsVis = ["de.id IS NULL", "de.es_institucional = 1"];
            if (!empty($tiposPermitidos)) {
                $phT = implode(',', array_fill(0, count($tiposPermitidos), '?'));
                $condsVis[] = "(de.personal_id IS NOT NULL AND (c.cat_tipo_personal_id IN ($phT) OR c.cat_tipo_personal_id IS NULL))";
                $params = array_merge($params, $tiposPermitidos);
            }
            if ($verCronograma) {
                $condsVis[] = "de.cronograma_evento_id IS NOT NULL";
            }
            if ($verAsistencias) {
                $condsVis[] = "de.asistencia_id IS NOT NULL";
            }
            $sql .= " AND (" . implode(' OR ', $condsVis) . ")";
        }

        if ($q !== '') {
            $sql .= " AND (
                d.codigo_archivo LIKE ? OR d.nombre_original LIKE ? OR td.clave LIKE ? OR
                td.nombre LIKE ? OR de.notas LIKE ? OR p.cedula LIKE ? OR
                p.nombres LIKE ? OR p.apellidos LIKE ? OR ce.titulo LIKE ?
            )";
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        if ($f_doc_tipo > 0) { $sql .= " AND td.id = ?"; $params[] = $f_doc_tipo; }
        if ($f_doc_ent === 'personal') { $sql .= " AND de.personal_id IS NOT NULL"; }
        elseif ($f_doc_ent === 'cronograma_eventos') { $sql .= " AND de.cronograma_evento_id IS NOT NULL"; }
        elseif ($f_doc_ent === 'institucional') { $sql .= " AND de.es_institucional = 1"; }
        elseif ($f_doc_ent === 'asistencias') { $sql .= " AND de.asistencia_id IS NOT NULL"; }

        $sql .= " GROUP BY d.id, d.codigo_archivo, d.nombre_original, d.ruta_archivo, d.mime_type, d.fecha_subida, td.clave, td.nombre ORDER BY d.fecha_subida DESC LIMIT $limit";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultados['documentos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// 3. ASISTENCIAS
if (($tabla === 'todos' || $tabla === 'asistencias') && tienePermisoVista($pdo, $uid, '/Pages/asistencias.php', 'LEER')) {
    $f_as_estado = trim($_GET['a_estado'] ?? '');
    $f_desde = trim($_GET['a_desde'] ?? '');
    $f_hasta = trim($_GET['a_hasta'] ?? '');

    $sql = "
        SELECT a.id, a.fecha, a.hora_entrada, a.hora_salida, a.estado_asistencia, a.observaciones,
               p.cedula, p.nombres, p.apellidos
        FROM asistencias a
        JOIN personal p ON a.personal_id = p.id
        WHERE 1=1
    ";
    $params = [];

    if ($q !== '') {
        $sql .= " AND (
            p.cedula LIKE ? OR p.nombres LIKE ? OR p.apellidos LIKE ? OR
            CONCAT(p.apellidos, ' ', p.nombres) LIKE ? OR
            a.estado_asistencia LIKE ? OR a.observaciones LIKE ? OR a.fecha LIKE ?
        )";
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }

    if ($f_as_estado !== '') { $sql .= " AND a.estado_asistencia = ?"; $params[] = $f_as_estado; }
    if ($f_desde !== '') { $sql .= " AND a.fecha >= ?"; $params[] = $f_desde; }
    if ($f_hasta !== '') { $sql .= " AND a.fecha <= ?"; $params[] = $f_hasta; }

    $sql .= " ORDER BY a.fecha DESC, a.id DESC LIMIT $limit";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultados['asistencias'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 4. HORARIOS
if (($tabla === 'todos' || $tabla === 'horarios') && tienePermisoVista($pdo, $uid, '/Pages/calendario.php', 'LEER')) {
    $f_dia = trim($_GET['h_dia'] ?? '');

    $sql = "
        SELECT h.id, h.dia_semana, h.hora_inicio, h.hora_fin, h.actividad,
               p.cedula, p.nombres, p.apellidos, MAX(c.nombre) as cargo
        FROM horarios_laborales h
        JOIN personal p ON h.personal_id = p.id
        LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
        WHERE 1=1
    ";
    $params = [];

    if ($q !== '') {
        $sql .= " AND (
            h.actividad LIKE ? OR h.dia_semana LIKE ? OR
            p.cedula LIKE ? OR p.nombres LIKE ? OR p.apellidos LIKE ? OR c.nombre LIKE ?
        )";
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    if ($f_dia !== '') { $sql .= " AND h.dia_semana = ?"; $params[] = $f_dia; }

    $sql .= " GROUP BY h.id, h.dia_semana, h.hora_inicio, h.hora_fin, h.actividad, p.cedula, p.nombres, p.apellidos ORDER BY FIELD(h.dia_semana,'Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'), h.hora_inicio ASC LIMIT $limit";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultados['horarios'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 5. CRONOGRAMA
if (($tabla === 'todos' || $tabla === 'cronograma') && tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'LEER')) {
    $f_desde = trim($_GET['c_desde'] ?? '');
    $f_hasta = trim($_GET['c_hasta'] ?? '');

    $sql = "
        SELECT e.id, e.fecha, e.hora_inicio, e.hora_fin, e.titulo, e.descripcion,
               GROUP_CONCAT(DISTINCT CONCAT(p.apellidos, ' ', p.nombres) SEPARATOR ', ') as participantes
        FROM cronograma_eventos e
        LEFT JOIN cronograma_participantes cp ON e.id = cp.cronograma_evento_id
        LEFT JOIN personal p ON cp.personal_id = p.id
        WHERE 1=1
    ";
    $params = [];

    if ($q !== '') {
        $sql .= " AND (
            e.titulo LIKE ? OR e.descripcion LIKE ? OR e.fecha LIKE ? OR
            p.nombres LIKE ? OR p.apellidos LIKE ? OR p.cedula LIKE ?
        )";
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    if ($f_desde !== '') { $sql .= " AND e.fecha >= ?"; $params[] = $f_desde; }
    if ($f_hasta !== '') { $sql .= " AND e.fecha <= ?"; $params[] = $f_hasta; }

    $sql .= " GROUP BY e.id, e.fecha, e.hora_inicio, e.hora_fin, e.titulo, e.descripcion ORDER BY e.fecha DESC, e.hora_inicio ASC LIMIT $limit";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultados['cronograma'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode(['success' => true, 'resultados' => $resultados]);
?>