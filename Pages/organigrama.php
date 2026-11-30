<?php
require_once '../PHP/connection.php';

exigirAccesoVista($pdo, '/Pages/organigrama.php', 'LEER');
$uid = (int)($_SESSION['admin_id'] ?? 0);
$usrGuardar = ($uid > 0) ? $uid : null;
$esSuperAdmin = ((int)($_SESSION['rol_id'] ?? 0) === 1 || strcasecmp($_SESSION['rol_nombre'] ?? '', 'SuperAdmin') === 0);
$tiposPermitidos = obtenerTiposPersonalPermitidos($pdo, $uid, 'LEER');

$puedeCrear    = tienePermisoVista($pdo, $uid, '/Pages/organigrama.php', 'CREAR');
$puedeEditar   = tienePermisoVista($pdo, $uid, '/Pages/organigrama.php', 'EDITAR');
$puedeEliminar = tienePermisoVista($pdo, $uid, '/Pages/organigrama.php', 'ELIMINAR');
$puedeExportar = tienePermisoVista($pdo, $uid, '/Pages/organigrama.php', 'EXPORTAR');
$puedeGuardar  = ($puedeCrear || $puedeEditar || $puedeEliminar);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nodos'])) {
    if (ob_get_level() > 0) ob_clean();
    header('Content-Type: application/json; charset=utf-8');

    exigirOrigenLocal(true);
    exigirCSRF(true);

    if (!$puedeGuardar) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso denegado (HTTP 403): Tu rol no tiene permisos para modificar el organigrama.']);
        exit;
    }

    if (!$esSuperAdmin && empty($tiposPermitidos)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acceso denegado (HTTP 403): No tienes autorización sobre ninguna categoría de personal.']);
        exit;
    }

    try {
        $nodos = json_decode($_POST['nodos'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($nodos)) {
            throw new Exception("Formato de nodos inválido.");
        }

        // Mapa de personal existente y su categoría vigente
        $personalTipos = [];
        $stPT = $pdo->query("
            SELECT p.id, MAX(c.cat_tipo_personal_id) AS tipo_id
            FROM personal p
            LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
            LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
            GROUP BY p.id
        ");
        foreach ($stPT->fetchAll(PDO::FETCH_ASSOC) as $rowPT) {
            $personalTipos[(int)$rowPT['id']] = (int)($rowPT['tipo_id'] ?? 0);
        }

        $esVisibleParaRol = function($empId) use ($esSuperAdmin, $personalTipos, $tiposPermitidos) {
            if (!isset($personalTipos[$empId])) return false;
            if ($esSuperAdmin) return true;
            $t = $personalTipos[$empId];
            return ($t > 0) ? in_array($t, $tiposPermitidos, true) : !empty($tiposPermitidos);
        };

        $actualesTodos = [];
        $actualesVisibles = [];
        $preservadosOcultos = [];
        foreach ($pdo->query("SELECT personal_id, personal_jefe_id FROM organigrama_jerarquia")->fetchAll(PDO::FETCH_ASSOC) as $rowA) {
            $pId = (int)$rowA['personal_id'];
            $jId = $rowA['personal_jefe_id'] !== null ? (int)$rowA['personal_jefe_id'] : null;
            $actualesTodos[$pId] = $jId;
            if ($esVisibleParaRol($pId)) {
                $actualesVisibles[$pId] = $jId;
            } else {
                $preservadosOcultos[$pId] = $jId;
            }
        }

        $nuevosVisibles = [];
        foreach ($nodos as $n) {
            if (!is_array($n)) continue;
            $emp_id = intval($n['id'] ?? 0);
            if ($emp_id <= 0 || !$esVisibleParaRol($emp_id)) continue;

            $jefe_id = (!empty($n['pid'])) ? intval($n['pid']) : null;
            if ($jefe_id !== null && (!$esVisibleParaRol($jefe_id) || $jefe_id === $emp_id)) {
                $jefe_id = null;
            }
            // Si el trabajador reportaba en BD a un jefe de otra categoría oculta para este rol, conservar ese enlace
            if ($jefe_id === null && isset($actualesTodos[$emp_id]) && $actualesTodos[$emp_id] !== null && !$esVisibleParaRol($actualesTodos[$emp_id])) {
                $jefe_id = $actualesTodos[$emp_id];
            }
            $nuevosVisibles[$emp_id] = $jefe_id;
        }

        $agregados   = array_diff_key($nuevosVisibles, $actualesVisibles);
        $eliminados  = array_diff_key($actualesVisibles, $nuevosVisibles);
        $modificados = [];
        foreach ($nuevosVisibles as $empId => $jefeNuevo) {
            if (array_key_exists($empId, $actualesVisibles) && $actualesVisibles[$empId] !== $jefeNuevo) {
                $modificados[$empId] = $jefeNuevo;
            }
        }

        if (!empty($agregados) && !$puedeCrear) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Acceso denegado (HTTP 403): No tienes permiso para agregar personal al organigrama.']);
            exit;
        }
        if (!empty($eliminados) && !$puedeEliminar) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Acceso denegado (HTTP 403): No tienes permiso para quitar personal del organigrama.']);
            exit;
        }
        if (!empty($modificados) && !$puedeEditar) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Acceso denegado (HTTP 403): No tienes permiso para reasignar jerarquías en el organigrama.']);
            exit;
        }

        // Validación anti-ciclos en servidor antes de persistir
        $arbolCompleto = $preservadosOcultos + $nuevosVisibles;
        foreach ($arbolCompleto as $startId => $parentId) {
            $visitados = [$startId => true];
            $cursor = $parentId;
            while ($cursor !== null) {
                if (isset($visitados[$cursor])) {
                    throw new Exception("Jerarquía inválida: se detectó un ciclo en el organigrama.");
                }
                $visitados[$cursor] = true;
                $cursor = $arbolCompleto[$cursor] ?? null;
            }
        }

        $pdo->beginTransaction();

        if (!empty($eliminados)) {
            $idsDel = array_keys($eliminados);
            $phDel  = implode(',', array_fill(0, count($idsDel), '?'));
            $pdo->prepare("DELETE FROM organigrama_jerarquia WHERE personal_id IN ($phDel)")->execute($idsDel);
        }

        $stmtUpsert = $pdo->prepare("
            INSERT INTO organigrama_jerarquia (personal_id, personal_jefe_id, usuario_id)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
                personal_jefe_id = VALUES(personal_jefe_id),
                usuario_id = VALUES(usuario_id)
        ");

        foreach ($agregados as $empId => $jefeId) {
            $stmtUpsert->execute([$empId, $jefeId, $usrGuardar]);
        }
        foreach ($modificados as $empId => $jefeId) {
            $stmtUpsert->execute([$empId, $jefeId, $usrGuardar]);
        }

        $guardados = count($nuevosVisibles);
        registrarHistorial($pdo, 'Organigrama', 'ACTUALIZAR', "Jerarquía guardada ($guardados trabajadores visibles).");
        $pdo->commit();
        echo json_encode(['success' => true, 'total' => $guardados]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// CONSULTAS CON FILTRO RBAC POR CATEGORÍA DE PERSONAL
$queryArbol = [];
if ($esSuperAdmin || !empty($tiposPermitidos)) {
    $whereArbol = "";
    $paramsArbol = [];
    if (!$esSuperAdmin) {
        $phTipos = implode(',', array_fill(0, count($tiposPermitidos), '?'));
        $whereArbol = "WHERE c.cat_tipo_personal_id IN ($phTipos)";
        $paramsArbol = $tiposPermitidos;
    }

    $stArbol = $pdo->prepare("
        SELECT o.personal_id as id, o.personal_jefe_id as pid, 
               p.cedula, p.nombres, p.apellidos, c.nombre as cargo, c.cat_tipo_personal_id,
               pda.turno, p.fecha_ingreso, p.estado_laboral,
               pda.estado_civil, pda.nivel_academico, pda.tipo_sangre, cb.nombre as banco_nomina,
               (SELECT valor FROM personal_contactos WHERE personal_id = p.id AND tipo_contacto = 'Email' LIMIT 1) as correo_electronico,
               (SELECT valor FROM personal_contactos WHERE personal_id = p.id AND tipo_contacto IN ('Dirección Habitación','Dirección') LIMIT 1) as direccion_habitacion,
               (SELECT valor FROM personal_contactos WHERE personal_id = p.id AND tipo_contacto = 'Teléfono Personal' LIMIT 1) as telefono,
               (SELECT d.id FROM documentos d JOIN documentos_enlaces de ON d.id = de.documento_id JOIN cat_tipos_documentos td ON d.cat_tipo_documento_id = td.id WHERE de.personal_id = p.id AND td.clave = 'FOT' ORDER BY d.id DESC LIMIT 1) as foto_id
        FROM organigrama_jerarquia o
        JOIN personal p ON o.personal_id = p.id
        LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
        LEFT JOIN personal_datos_adicionales pda ON p.id = pda.personal_id
        LEFT JOIN cat_bancos cb ON pda.cat_banco_id = cb.id
        $whereArbol
    ");
    $stArbol->execute($paramsArbol);
    $queryArbol = $stArbol->fetchAll(PDO::FETCH_ASSOC);
}

$permEditPorTipo = [
    1 => tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=1', 'EDITAR'),
    2 => tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=2', 'EDITAR'),
    3 => tienePermisoVista($pdo, $uid, '/Pages/personal.php?tipo=3', 'EDITAR')
];

$data_tree = [];
foreach ($queryArbol as $row) {
    $rawIni = mb_strtoupper(mb_substr($row['nombres'], 0, 1, 'UTF-8') . mb_substr($row['apellidos'], 0, 1, 'UTF-8'), 'UTF-8');
    $iniciales = preg_replace('/[^A-Z0-9ÁÉÍÓÚÜÑ]/u', '', $rawIni) ?: 'LU';
    $color = '0d6efd'; $textoColor = 'ffffff';
    if ($row['cat_tipo_personal_id'] == 2) $color = '198754';
    if ($row['cat_tipo_personal_id'] == 3) { $color = 'ffc107'; $textoColor = '000000'; }
    
    $svgAvatar = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' fill='%23$color'/><text x='50%' y='50%' dominant-baseline='middle' text-anchor='middle' fill='%23$textoColor' font-size='40' font-family='Arial' font-weight='bold'>" . rawurlencode($iniciales) . "</text></svg>";
    $img = !empty($row['foto_id']) ? ('../PHP/descargar.php?id=' . (int)$row['foto_id'] . '&thumb=1') : $svgAvatar;
    $tPers = (int)($row['cat_tipo_personal_id'] ?: 1);

    $data_tree[] = [
        'id' => (int)$row['id'],
        'pid' => $row['pid'] ? (int)$row['pid'] : null,
        'name' => $row['apellidos'] . ', ' . $row['nombres'],
        'title' => $row['cargo'] ?? 'Sin cargo',
        'img' => $img,
        'tipo_personal' => $tPers,
        'can_edit_crud' => $permEditPorTipo[$tPers] ?? false,
        'cedula' => 'V-' . $row['cedula'],
        'telefono' => $row['telefono'] ?? 'S/R',
        'correo' => $row['correo_electronico'] ?? 'S/R',
        'ingreso' => !empty($row['fecha_ingreso']) ? date('d/m/Y', strtotime($row['fecha_ingreso'])) : 'S/R',
        'estado' => $row['estado_laboral'],
        'estado_civil' => $row['estado_civil'] ?? 'S/R',
        'nivel_academico' => $row['nivel_academico'] ?? 'S/R',
        'tipo_sangre' => $row['tipo_sangre'] ?? 'S/R',
        'banco' => $row['banco_nomina'] ?? 'S/R',
        'direccion' => $row['direccion_habitacion'] ?? 'S/R'
    ];
}
$jerarquia_actual = json_encode($data_tree, JSON_UNESCAPED_UNICODE);

$empleados = [];
if ($puedeCrear && ($esSuperAdmin || !empty($tiposPermitidos))) {
    $whereEmp = "WHERE p.estado_laboral = 'Activo'";
    $paramsEmp = [];
    if (!$esSuperAdmin) {
        $phTipos = implode(',', array_fill(0, count($tiposPermitidos), '?'));
        $whereEmp .= " AND c.cat_tipo_personal_id IN ($phTipos)";
        $paramsEmp = $tiposPermitidos;
    }

    $stEmp = $pdo->prepare("
        SELECT p.id, p.nombres, p.apellidos, c.nombre as cargo, c.cat_tipo_personal_id as tipo_personal_id,
               p.cedula, p.fecha_ingreso, p.estado_laboral,
               (SELECT valor FROM personal_contactos WHERE personal_id = p.id AND tipo_contacto = 'Teléfono Personal' LIMIT 1) as telefono,
               (SELECT valor FROM personal_contactos WHERE personal_id = p.id AND tipo_contacto = 'Email' LIMIT 1) as correo_electronico,
               (SELECT d.id FROM documentos d JOIN documentos_enlaces de ON d.id = de.documento_id JOIN cat_tipos_documentos td ON d.cat_tipo_documento_id = td.id WHERE de.personal_id = p.id AND td.clave = 'FOT' ORDER BY d.id DESC LIMIT 1) as foto_id
        FROM personal p 
        JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id 
        $whereEmp
        ORDER BY p.apellidos ASC
    ");
    $stEmp->execute($paramsEmp);
    $empleados = $stEmp->fetchAll(PDO::FETCH_ASSOC);
}
$personal_json = json_encode($empleados, JSON_UNESCAPED_UNICODE);

include '../Includes/header.php'; 
include '../Includes/sidebar.php';
?>

<!-- dabeng/OrgChart v8+ (Vanilla JS, sin jQuery) + html2canvas (100% Libre / MIT / Offline) -->
<link rel="stylesheet" href="../CSS/orgchart.min.css">
<script src="../JS/orgchart.min.js"></script>
<script src="../JS/html2canvas.min.js"></script>

<style>
    #tree-container {
        width: 100%;
        height: 750px;
        background-color: var(--bs-tertiary-bg, #f8f9fa);
        border-radius: 1rem;
        border: 1px solid var(--bs-border-color);
        position: relative;
        overflow: hidden;
    }
    #tree {
        width: 100%;
        height: 100%;
        overflow: auto;
        text-align: center;
    }
    .orgchart {
        background: transparent !important;
        background-image: none !important;
        padding: 35px 25px;
        display: inline-block;
        --oc-node-width: 215px;
        --oc-row-height: 72px;
        --oc-line-color: #adb5bd;
        --oc-hover-color: var(--bs-body-bg);
        --oc-control-color: #0d6efd;
        --oc-control-hover-color: rgba(13, 110, 253, 0.14);
    }
    .orgchart:not(.l2r):not(.r2l) {
        min-width: 100%;
    }

    .orgchart .node {
        width: 215px !important;
        min-height: auto;
        margin: 0 8px;
        padding: 0;
        border-radius: 1rem;
        background-color: var(--bs-body-bg) !important;
        border: 1.5px solid var(--bs-border-color) !important;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        cursor: pointer;
    }
    .orgchart .node:hover,
    .orgchart .node.focused {
        background-color: var(--bs-body-bg) !important;
        border-color: var(--bs-primary) !important;
        box-shadow: 0 8px 22px rgba(var(--bs-primary-rgb), 0.22);
        transform: translateY(-2px);
    }
    .orgchart .node.virtual-root-node {
        border-style: dashed !important;
        border-color: var(--bs-primary) !important;
        cursor: default;
    }
    .orgchart .node.oc-drop-target,
    .orgchart .node.allowedDrop {
        border: 2px dashed #198754 !important;
        box-shadow: 0 0 0 4px rgba(25, 135, 84, 0.25) !important;
    }
    .orgchart .node.matched-search {
        border: 2.5px solid #ffc107 !important;
        box-shadow: 0 0 0 4px rgba(255, 193, 7, 0.35) !important;
    }
    .orgchart .node .title,
    .orgchart .node .content {
        display: none !important;
    }
    .dabeng-card-body {
        padding: 12px 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        color: var(--bs-body-color);
        box-sizing: border-box;
    }
    .dabeng-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--bs-primary);
        background: #fff;
        flex-shrink: 0;
    }
    .dabeng-name {
        font-weight: 700;
        font-size: 0.84rem;
        line-height: 1.2;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: var(--bs-body-color);
    }
    .dabeng-title {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 2px 10px;
        border-radius: 50rem;
        background-color: var(--bs-secondary-bg);
        color: var(--bs-secondary-color);
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .dabeng-cedula {
        font-size: 0.68rem;
        color: var(--bs-secondary-color);
        opacity: 0.8;
    }

    .orgchart.l2r-rotated-fix .node {
        width: 144px !important;
        height: 215px !important;
        min-height: 215px !important;
    }
    .orgchart.l2r-rotated-fix .dabeng-card-body {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 215px;
        height: 144px;
        justify-content: center;
        transform: translate(-50%, -50%) rotate(-90deg) rotateY(180deg);
    }

    .orgchart ul li::before,
    .orgchart ul li::after,
    .orgchart ul ul::before,
    .orgchart .hierarchy::before,
    .orgchart .hierarchy::after,
    .orgchart .nodes::before {
        border-color: var(--oc-line-color, #adb5bd) !important;
    }

    [data-bs-theme="dark"] #tree-container { background-color: #161a1f; }
    [data-bs-theme="dark"] .orgchart {
        --oc-line-color: #6c757d;
        --oc-hover-color: #212529;
    }
    [data-bs-theme="dark"] .orgchart .node {
        background-color: #212529 !important;
        border-color: #495057 !important;
    }

    .orgchart .node .edge,
    .orgchart .node .toggleBtn {
        z-index: 5;
    }
    #tree.exporting-clean .edge,
    #tree.exporting-clean .toggleBtn,
    #tree.exporting-clean .oc-export-btn,
    #tree.exporting-clean .oc-minimap {
        display: none !important;
    }

    #tree.hide-avatars .dabeng-avatar { display: none !important; }
    #tree.mono-mode,
    #tree.exporting-clean { background-color: #ffffff !important; }
    #tree.mono-mode .orgchart {
        --oc-line-color: #000000;
        --oc-hover-color: #ffffff;
    }
    #tree.mono-mode .orgchart .node {
        background-color: #ffffff !important;
        border: 2px solid #000000 !important;
        box-shadow: none !important;
    }
    #tree.mono-mode .dabeng-name,
    #tree.mono-mode .dabeng-title,
    #tree.mono-mode .dabeng-cedula {
        color: #000000 !important;
        background-color: transparent !important;
    }

    .org-overlay-search {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 30;
        width: 270px;
        max-width: calc(100% - 28px);
    }
    .org-overlay-zoom {
        position: absolute;
        bottom: 16px;
        right: 16px;
        z-index: 30;
    }

    #print-container { display: none; }
    @media print {
        #wrapper, .modal, .modal-backdrop, #bulk-toolbar { display: none !important; }
        #print-container { display: flex !important; justify-content: center; align-items: center; width: 100vw; height: 100vh; position: fixed; top: 0; left: 0; background: white !important; z-index: 999999; }
        @page { size: landscape; margin: 5mm; }
    }

    @keyframes pulse-red { 0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); } 70% { box-shadow: 0 0 0 12px rgba(220, 53, 69, 0); } 100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); } }
    .pulse-warning { animation: pulse-red 1.5s infinite; }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i> Organigrama Institucional</h2>
        <p class="text-muted small mb-0">Rueda del ratón para Zoom. Arrastre para mover. Clic en empleado para opciones.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <?php if ($puedeEliminar): ?>
        <button class="btn btn-outline-danger rounded-pill fw-bold shadow-sm" onclick="vaciarArbol()" title="Vaciar organigrama"><i class="bi bi-trash"></i></button>
        <?php endif; ?>

        <button class="btn btn-outline-secondary rounded-pill fw-bold shadow-sm" onclick="abrirModalExportacion()">
            <i class="bi bi-sliders me-1"></i> <?= $puedeExportar ? 'Vista y Exportar' : 'Vista' ?>
        </button>

        <?php if ($puedeCrear && ($esSuperAdmin || !empty($tiposPermitidos))): ?>
        <button class="btn btn-success shadow-sm rounded-pill px-4 fw-bold" onclick="abrirModalAgregar()"><i class="bi bi-person-plus-fill me-1"></i> Añadir Personal</button>
        <?php endif; ?>

        <?php if ($puedeGuardar): ?>
        <button class="btn btn-primary shadow-sm rounded-pill px-4 fw-bold" onclick="guardarOrganigrama()" id="btnGuardar"><i class="bi bi-save me-1"></i> Guardar Cambios</button>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-body p-0">
        <div id="tree-container">
            <div class="org-overlay-search">
                <div class="input-group input-group-sm shadow-sm">
                    <span class="input-group-text bg-body border-secondary-subtle"><i class="bi bi-search text-primary"></i></span>
                    <input type="text" id="orgSearchInput" class="form-control bg-body border-secondary-subtle" placeholder="Buscar nombre, cargo o cédula...">
                </div>
            </div>

            <div class="org-overlay-zoom btn-group-vertical shadow-sm" role="group">
                <button type="button" class="btn btn-sm btn-icon-theme" onclick="resetZoomOrg()" title="Centrar y restablecer zoom"><i class="bi bi-fullscreen"></i></button>
                <button type="button" class="btn btn-sm btn-icon-theme" onclick="ajustarZoomOrg(1.15)" title="Acercar"><i class="bi bi-plus-lg"></i></button>
                <button type="button" class="btn btn-sm btn-icon-theme" onclick="ajustarZoomOrg(0.87)" title="Alejar"><i class="bi bi-dash-lg"></i></button>
            </div>

            <div id="tree"></div>
        </div>
    </div>
</div>

<!-- MODAL: VISTA Y EXPORTACIÓN -->
<div class="modal fade" id="modalExportacion" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-secondary text-white py-3">
                <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-2"></i><?= $puedeExportar ? 'Apariencia y Descarga' : 'Opciones de Visualización' ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary p-4">
                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-palette-fill me-2"></i>1. Opciones Visuales</h6>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <div class="form-check form-switch mb-3 fs-6">
                            <input class="form-check-input" type="checkbox" id="chkMonoMode" onchange="aplicarFiltrosVisuales()">
                            <label class="form-check-label fw-medium" for="chkMonoMode">Modo Blanco y Negro</label>
                        </div>
                        <div class="form-check form-switch fs-6">
                            <input class="form-check-input" type="checkbox" id="chkHideIcons" onchange="aplicarFiltrosVisuales()">
                            <label class="form-check-label fw-medium" for="chkHideIcons">Ocultar Fotos</label>
                        </div>
                    </div>
                </div>
                <h6 class="fw-bold text-success mb-3"><i class="bi bi-distribute-vertical me-2"></i>2. Distribución</h6>
                <div class="card border-0 shadow-sm <?= $puedeExportar ? 'mb-4' : '' ?>">
                    <div class="card-body">
                        <select id="selectEstructura" class="form-select shadow-sm" onchange="cambiarEstructuraArbol()">
                            <option value="mixed">Mixto (Automático)</option>
                            <option value="vertical">Vertical (De arriba hacia abajo)</option>
                            <option value="horizontal">Horizontal (De izquierda a derecha)</option>
                        </select>
                    </div>
                </div>
                <?php if ($puedeExportar): ?>
                <h6 class="fw-bold text-danger mb-3"><i class="bi bi-download me-2"></i>3. Guardar Documento</h6>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary flex-fill fw-bold py-2" onclick="exportarImagen('png')"><i class="bi bi-filetype-png d-block fs-3 mb-1"></i> Imagen PNG</button>
                    <button class="btn btn-outline-danger flex-fill fw-bold py-2" onclick="exportarPDF()"><i class="bi bi-printer d-block fs-3 mb-1"></i> Imprimir / PDF</button>
                    <button class="btn btn-outline-info flex-fill fw-bold py-2" onclick="exportarImagen('jpeg')"><i class="bi bi-filetype-jpg d-block fs-3 mb-1"></i> Imagen JPG</button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- MODAL OPCIONES NODO -->
<div class="modal fade" id="modalOpcionesNodo" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border border-secondary shadow-lg">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title fw-bold">Opciones del Empleado</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="opcionesNodeId">
                <p class="text-center fw-bold mb-3" id="opcionesNodeName"></p>
                <div class="d-grid gap-2">
                    <button class="btn btn-info text-white fw-bold text-start" onclick="abrirDesdeMenu('detalles')"><i class="bi bi-eye-fill me-2"></i> Ver Detalles</button>
                    <?php if ($puedeEditar): ?>
                    <button class="btn btn-warning text-dark fw-bold text-start" onclick="abrirDesdeMenu('editar')"><i class="bi bi-diagram-2-fill me-2"></i> Cambiar de Jefe</button>
                    <?php endif; ?>
                    <button class="btn btn-success fw-bold text-start d-none" id="btnMenuEditarPersonal" onclick="abrirDesdeMenu('redirigir_crud')"><i class="bi bi-pencil-square me-2"></i> Editar en Personal</button>
                    <?php if ($puedeEliminar): ?>
                    <button class="btn btn-danger fw-bold text-start mt-2" onclick="abrirDesdeMenu('eliminar')"><i class="bi bi-trash-fill me-2"></i> Quitar del Organigrama</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL VER DETALLES -->
<div class="modal fade" id="modalVerDetalles" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border border-info shadow-lg">
            <div class="modal-header bg-info text-white py-2">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-vcard me-2"></i>Ficha Detallada</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 bg-body-tertiary">
                <div class="d-flex align-items-center mb-3">
                    <img id="detImg" src="" class="rounded-circle shadow-sm me-3" style="width: 80px; height: 80px; object-fit: cover; border: 3px solid #0dcaf0;" alt="Foto">
                    <div>
                        <h4 class="fw-bold mb-0" id="detName">Nombre</h4>
                        <span class="badge bg-info text-dark mt-1" id="detTitle">Cargo</span>
                        <span class="badge bg-success mt-1" id="detEstado">Estado</span>
                    </div>
                </div>
                <div class="accordion shadow-sm" id="accordionDetalles">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button fw-bold py-2" type="button" data-bs-toggle="collapse" data-bs-target="#col1">Datos Principales</button></h2>
                        <div id="col1" class="accordion-collapse collapse show" data-bs-parent="#accordionDetalles">
                            <div class="accordion-body small bg-body">
                                <strong>Cédula:</strong> <span id="detCedula"></span><br>
                                <strong>Teléfono:</strong> <span id="detTelefono"></span><br>
                                <strong>Correo:</strong> <span id="detCorreo"></span><br>
                                <strong>Fecha Ingreso:</strong> <span id="detIngreso"></span>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed fw-bold py-2" type="button" data-bs-toggle="collapse" data-bs-target="#col2">Información Adicional</button></h2>
                        <div id="col2" class="accordion-collapse collapse" data-bs-parent="#accordionDetalles">
                            <div class="accordion-body small bg-body">
                                <strong>Estado Civil:</strong> <span id="detCivil"></span><br>
                                <strong>Académico:</strong> <span id="detAcademico"></span><br>
                                <strong>Dirección:</strong> <span id="detDir"></span><br>
                                <strong>Tipo Sangre:</strong> <span id="detSangre" class="text-danger fw-bold"></span><br>
                                <strong>Banco Nómina:</strong> <span id="detBanco"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer p-2 border-top">
                <button type="button" class="btn btn-secondary w-100 fw-bold" data-bs-dismiss="modal">Cerrar Ficha</button>
            </div>
        </div>
    </div>
</div>

<?php if ($puedeEditar): ?>
<div class="modal fade" id="modalEditPosition" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border border-warning shadow-lg">
            <div class="modal-header bg-warning text-dark py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Cambiar Jefe</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <input type="hidden" id="editNodeId">
                <p class="text-center fw-bold mb-3 text-primary" id="editNodeName"></p>
                <label class="form-label fw-bold small text-muted">Nuevo Supervisor:</label>
                <select id="selectNuevoJefe" class="form-select shadow-sm"></select>
            </div>
            <div class="modal-footer p-2 border-0">
                <button type="button" class="btn btn-warning w-100 fw-bold" onclick="confirmarEdicionPosicion()">Aplicar Cambio</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($puedeCrear): ?>
<div class="modal fade" id="modalAddNode" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border border-success shadow-lg">
            <div class="modal-header bg-success text-white py-2">
                <h5 class="modal-title"><i class="bi bi-diagram-3-fill me-2"></i>Agregar al Organigrama</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-primary">1. Seleccionar Trabajador:</label>
                    <select id="selectEmpleado" class="form-select border-primary shadow-sm">
                        <option value="">Seleccione a la persona...</option>
                        <?php foreach ($empleados as $e): ?>
                            <option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['apellidos'] . ', ' . $e['nombres'], ENT_QUOTES, 'UTF-8') ?> - (<?= htmlspecialchars($e['cargo'], ENT_QUOTES, 'UTF-8') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-success">2. Jefe Inmediato:</label>
                    <select id="selectJefeAgregar" class="form-select shadow-sm border-success"></select>
                </div>
            </div>
            <div class="modal-footer p-2 border-0">
                <button type="button" class="btn btn-success w-100 fw-bold" onclick="confirmarAgregar()">Añadir al Árbol</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    let nodosPlanos = <?= $jerarquia_actual ?>;
    const todosEmpleados = <?= $personal_json ?>;
    const CSRF_TOKEN_ORG = <?= json_encode(generarTokenCSRF()) ?>;
    const PERMISOS_EDIT_TIPO = <?= json_encode($permEditPorTipo) ?>;
    const PUEDE_CREAR_ORG = <?= $puedeCrear ? 'true' : 'false' ?>;
    const PUEDE_EDITAR_ORG = <?= $puedeEditar ? 'true' : 'false' ?>;
    const PUEDE_ELIMINAR_ORG = <?= $puedeEliminar ? 'true' : 'false' ?>;
    const PUEDE_EXPORTAR_ORG = <?= $puedeExportar ? 'true' : 'false' ?>;
    const PUEDE_GUARDAR_ORG = <?= $puedeGuardar ? 'true' : 'false' ?>;

    let ocInstance = null;
    let tieneCambiosSinGuardar = false;
    let estructuraActual = 'mixed';

    function marcarComoModificado() {
        if (!PUEDE_GUARDAR_ORG) return;
        tieneCambiosSinGuardar = true;
        const btn = document.getElementById('btnGuardar');
        if (!btn) return;
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-danger', 'pulse-warning');
        btn.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i> ¡Guardar Cambios!';
    }

    function marcarComoGuardado() {
        tieneCambiosSinGuardar = false;
        const btn = document.getElementById('btnGuardar');
        if (!btn) return;
        btn.classList.remove('btn-danger', 'pulse-warning');
        btn.classList.add('btn-primary');
        btn.innerHTML = '<i class="bi bi-save me-1"></i> Guardar Cambios';
    }

    window.addEventListener('beforeunload', function (e) {
        if (tieneCambiosSinGuardar) {
            e.preventDefault();
            e.returnValue = 'Tienes cambios en el organigrama sin guardar. ¿Seguro que quieres salir?';
        }
    });

    function construirArbolDabeng() {
        if (!nodosPlanos || nodosPlanos.length === 0) return null;

        const mapa = new Map();
        nodosPlanos.forEach(n => {
            mapa.set(Number(n.id), { ...n, id: Number(n.id), pid: n.pid ? Number(n.pid) : null, children: [] });
        });

        mapa.forEach(nodo => {
            const visitados = new Set([nodo.id]);
            let cursor = nodo.pid;
            while (cursor && mapa.has(cursor)) {
                if (visitados.has(cursor)) {
                    nodo.pid = null;
                    break;
                }
                visitados.add(cursor);
                cursor = mapa.get(cursor).pid;
            }
        });

        const raices = [];
        mapa.forEach(nodo => {
            if (nodo.pid && mapa.has(nodo.pid) && nodo.pid !== nodo.id) {
                mapa.get(nodo.pid).children.push(nodo);
            } else {
                nodo.pid = null;
                raices.push(nodo);
            }
        });

        if (raices.length === 1) return raices[0];

        return {
            id: 0,
            pid: null,
            isVirtualRoot: true,
            name: 'U.E.N. Luis Urdaneta',
            title: 'Estructura Institucional',
            img: "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' fill='%231e3c72'/><text x='50%' y='50%' dominant-baseline='middle' text-anchor='middle' fill='%23ffffff' font-size='38' font-family='Arial' font-weight='bold'>LU</text></svg>",
            children: raices
        };
    }

    function sincronizarDesdeOrgChart() {
        if (!ocInstance || typeof ocInstance.getFlatDatasource !== 'function') return;
        const flat = ocInstance.getFlatDatasource();
        if (!Array.isArray(flat)) return;

        const pidMap = new Map();
        flat.forEach(item => {
            const id = parseInt(item.id, 10);
            if (!id || id <= 0) return;
            const pidRaw = (item.parent_id !== null && item.parent_id !== undefined) ? parseInt(item.parent_id, 10) : null;
            pidMap.set(id, (pidRaw && pidRaw > 0) ? pidRaw : null);
        });

        let huboCambio = false;
        nodosPlanos.forEach(n => {
            const id = Number(n.id);
            if (pidMap.has(id) && n.pid !== pidMap.get(id)) {
                n.pid = pidMap.get(id);
                huboCambio = true;
            }
        });
        if (huboCambio) marcarComoModificado();
    }

    function renderizarArbol() {
        const treeEl = document.getElementById('tree');
        if (!treeEl) return;

        if (ocInstance && typeof ocInstance.destroy === 'function') {
            ocInstance.destroy();
            ocInstance = null;
        }

        if (typeof window.OrgChart !== 'function') {
            treeEl.innerHTML = `
                <div class="d-flex flex-column justify-content-center align-items-center h-100 p-4 text-center">
                    <div class="alert alert-warning border-warning shadow-sm text-start" style="max-width: 580px;">
                        <h5 class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Faltan archivos locales de dabeng/OrgChart (v6+/v8)</h5>
                        <p class="small mb-2">Descarga los archivos compilados desde la carpeta <code>dist/</code> del repositorio oficial y colócalos en tu proyecto:</p>
                        <ul class="small mb-0">
                            <li><code>CSS/orgchart.min.css</code> (desde <code>dist/css/orgchart.min.css</code>)</li>
                            <li><code>JS/orgchart.min.js</code> (desde <code>dist/js/orgchart.min.js</code>)</li>
                            <li><code>JS/html2canvas.min.js</code> (opcional, para exportar a PNG/JPG/PDF)</li>
                        </ul>
                    </div>
                </div>
            `;
            return;
        }

        treeEl.innerHTML = '';

        const dataRaiz = construirArbolDabeng();
        if (!dataRaiz) {
            treeEl.innerHTML = `
                <div class="d-flex flex-column justify-content-center align-items-center h-100 text-muted opacity-75 p-4">
                    <i class="bi bi-diagram-3 fs-1 mb-2"></i>
                    <h5 class="fw-bold">Organigrama Vacío</h5>
                    <p class="small mb-0">Haz clic en <strong>Añadir Personal</strong> para incorporar trabajadores al esquema.</p>
                </div>
            `;
            return;
        }

        const opts = {
            chartContainer: '#tree',
            data: dataRaiz,
            nodeTitle: 'name',
            nodeContent: 'title',
            nodeId: 'id',
            pan: true,
            zoom: true,
            zoominLimit: 2.5,
            zoomoutLimit: 0.45,
            draggable: PUEDE_EDITAR_ORG,
            direction: (estructuraActual === 'horizontal') ? 'l2r' : 't2b',
            nodeTemplate: function() {
                return '<div class="dabeng-card-body"></div>';
            },
            dropCriteria: function(draggedNode, dragZone, dropZone) {
                const draggedId = Number(draggedNode.getAttribute('data-emp-id') || draggedNode.id);
                if (!draggedId || draggedId === 0) return false;
                return true;
            },
            createNode: function(node, data) {
                node.setAttribute('data-emp-id', data.id);
                if (data.isVirtualRoot) {
                    node.classList.add('virtual-root-node');
                }

                let body = node.querySelector('.dabeng-card-body');
                if (!body) {
                    body = document.createElement('div');
                    body.className = 'dabeng-card-body';
                    node.appendChild(body);
                } else {
                    body.innerHTML = '';
                }

                const img = document.createElement('img');
                img.src = data.img || '';
                img.className = 'dabeng-avatar shadow-sm';
                img.alt = data.name || '';
                img.crossOrigin = 'anonymous';
                body.appendChild(img);

                const nom = document.createElement('div');
                nom.className = 'dabeng-name';
                nom.textContent = data.name || '';
                nom.title = data.name || '';
                body.appendChild(nom);

                const tit = document.createElement('div');
                tit.className = 'dabeng-title';
                tit.textContent = data.title || 'Sin cargo';
                tit.title = data.title || '';
                body.appendChild(tit);

                if (data.cedula) {
                    const ced = document.createElement('div');
                    ced.className = 'dabeng-cedula';
                    ced.textContent = data.cedula;
                    body.appendChild(ced);
                }
            }
        };

        if (estructuraActual === 'mixed') {
            opts.verticalLevel = 3;
        }

        ocInstance = new OrgChart(opts);

        if (estructuraActual === 'horizontal' && ocInstance && ocInstance.chart) {
            const chartStyle = window.getComputedStyle(ocInstance.chart);
            const firstBody = ocInstance.chart.querySelector('.dabeng-card-body');
            const bodyStyle = firstBody ? window.getComputedStyle(firstBody) : null;
            if (chartStyle.transform !== 'none' && (!bodyStyle || bodyStyle.transform === 'none')) {
                ocInstance.chart.classList.add('l2r-rotated-fix');
            }
        }

        if (ocInstance && ocInstance.chart) {
            ocInstance.chart.addEventListener('nodedrop.orgchart', function(event) {
                if (!PUEDE_EDITAR_ORG) {
                    event.preventDefault();
                    return;
                }
                const detail = event.detail || {};
                const draggedNode = detail.draggedNode;
                const dropZone = detail.dropZone;
                if (!draggedNode || !dropZone) return;

                const draggedId = parseInt(draggedNode.getAttribute('data-emp-id') || draggedNode.id, 10);
                const dropTargetId = parseInt(dropZone.getAttribute('data-emp-id') || dropZone.id, 10);
                if (!draggedId || draggedId <= 0) {
                    event.preventDefault();
                    return;
                }

                const nuevoPid = (!isNaN(dropTargetId) && dropTargetId > 0) ? dropTargetId : null;
                const nodoObj = nodosPlanos.find(n => Number(n.id) === draggedId);
                if (nodoObj && nodoObj.pid !== nuevoPid && draggedId !== nuevoPid) {
                    nodoObj.pid = nuevoPid;
                    marcarComoModificado();
                }

                setTimeout(sincronizarDesdeOrgChart, 0);
            });
        }

        aplicarFiltrosVisuales();
        filtrarBusquedaOrganigrama();
    }

    function resetZoomOrg() {
        if (!ocInstance || !ocInstance.chart) return;
        ocInstance.chart.style.transform = '';
        const container = ocInstance.chartContainer || document.getElementById('tree');
        if (container) {
            container.scrollLeft = 0;
            container.scrollTop = 0;
        }
        if (typeof ocInstance.updateMinimap === 'function') {
            ocInstance.updateMinimap();
        }
    }

    function ajustarZoomOrg(factor) {
        if (!ocInstance || !ocInstance.chart) return;
        let multiplier = Number(factor);
        if (!multiplier || isNaN(multiplier)) return;
        if (multiplier > 0 && multiplier < 0.5) multiplier = 1 + multiplier;
        else if (multiplier < 0) multiplier = 1 / (1 + Math.abs(multiplier));

        const container = ocInstance.chartContainer || document.getElementById('tree');
        const rect = container.getBoundingClientRect();
        const anchor = {
            x: rect.left + rect.width / 2,
            y: rect.top + rect.height / 2
        };
        ocInstance.setChartScale(ocInstance.chart, multiplier, anchor);
    }

    function filtrarBusquedaOrganigrama() {
        const q = (document.getElementById('orgSearchInput')?.value || '').trim().toLowerCase();
        document.querySelectorAll('#tree .node').forEach(nodeEl => {
            nodeEl.classList.remove('matched-search');
            if (!q) return;
            const id = Number(nodeEl.getAttribute('data-emp-id') || nodeEl.id);
            if (!id || id <= 0) return;
            const item = nodosPlanos.find(n => Number(n.id) === id);
            if (item) {
                const txt = `${item.name} ${item.title} ${item.cedula}`.toLowerCase();
                if (txt.includes(q)) nodeEl.classList.add('matched-search');
            }
        });
    }

    function abrirModalExportacion() { new bootstrap.Modal(document.getElementById('modalExportacion')).show(); }

    function aplicarFiltrosVisuales() {
        const treeEl = document.getElementById('tree');
        if (!treeEl) return;
        treeEl.classList.toggle('mono-mode', document.getElementById('chkMonoMode')?.checked || false);
        treeEl.classList.toggle('hide-avatars', document.getElementById('chkHideIcons')?.checked || false);
    }

    function cambiarEstructuraArbol() {
        estructuraActual = document.getElementById('selectEstructura').value;
        renderizarArbol();
    }

    async function capturarOrganigramaCanvas() {
        const treeEl = document.getElementById('tree');
        const chartEl = document.querySelector('#tree .orgchart');
        if (!chartEl) {
            alert('No hay organigrama visible para exportar.');
            return null;
        }
        if (typeof html2canvas !== 'function') {
            alert('Falta el archivo JS/html2canvas.min.js para exportar el organigrama.');
            return null;
        }

        const prevTransform = chartEl.style.transform;
        const prevScrollLeft = treeEl.scrollLeft;
        const prevScrollTop = treeEl.scrollTop;
        const prevTreeStyle = {
            width: treeEl.style.width,
            height: treeEl.style.height,
            overflow: treeEl.style.overflow
        };

        treeEl.classList.add('exporting-clean');
        chartEl.style.transform = '';
        treeEl.scrollLeft = 0;
        treeEl.scrollTop = 0;

        await new Promise(r => setTimeout(r, 150));
        try {
            const isRotatedL2R = chartEl.classList.contains('l2r') && window.getComputedStyle(chartEl).transform !== 'none';
            if (isRotatedL2R) {
                const rect = chartEl.getBoundingClientRect();
                treeEl.style.width = Math.ceil(rect.width + 40) + 'px';
                treeEl.style.height = Math.ceil(rect.height + 40) + 'px';
                treeEl.style.overflow = 'visible';
                await new Promise(r => setTimeout(r, 50));
                return await html2canvas(treeEl, {
                    backgroundColor: '#ffffff',
                    scale: 2,
                    useCORS: true,
                    logging: false
                });
            }

            return await html2canvas(chartEl, {
                backgroundColor: '#ffffff',
                scale: 2,
                useCORS: true,
                logging: false
            });
        } finally {
            treeEl.style.width = prevTreeStyle.width;
            treeEl.style.height = prevTreeStyle.height;
            treeEl.style.overflow = prevTreeStyle.overflow;
            chartEl.style.transform = prevTransform;
            treeEl.scrollLeft = prevScrollLeft;
            treeEl.scrollTop = prevScrollTop;
            treeEl.classList.remove('exporting-clean');
        }
    }

    async function exportarImagen(formato = 'png') {
        if (!PUEDE_EXPORTAR_ORG) return;
        bootstrap.Modal.getInstance(document.getElementById('modalExportacion'))?.hide();
        const canvas = await capturarOrganigramaCanvas();
        if (!canvas) return;
        const mime = (formato === 'jpeg') ? 'image/jpeg' : 'image/png';
        const ext  = (formato === 'jpeg') ? 'jpg' : 'png';
        const a = document.createElement('a');
        a.download = `Organigrama_Luis_Urdaneta.${ext}`;
        a.href = canvas.toDataURL(mime, 0.95);
        a.click();
    }

    async function exportarPDF() {
        if (!PUEDE_EXPORTAR_ORG) return;
        bootstrap.Modal.getInstance(document.getElementById('modalExportacion'))?.hide();
        const canvas = await capturarOrganigramaCanvas();
        if (!canvas) return;
        const imgData = canvas.toDataURL('image/png');
        let printContainer = document.getElementById('print-container');
        if (!printContainer) {
            printContainer = document.createElement('div');
            printContainer.id = 'print-container';
            document.body.appendChild(printContainer);
        }
        printContainer.innerHTML = '';
        const imgEl = document.createElement('img');
        imgEl.src = imgData;
        imgEl.style.maxWidth = '100%';
        imgEl.style.maxHeight = '95vh';
        imgEl.style.objectFit = 'contain';
        printContainer.appendChild(imgEl);
        setTimeout(() => { window.print(); }, 250);
    }

    function abrirDesdeMenu(accion) {
        bootstrap.Modal.getInstance(document.getElementById('modalOpcionesNodo'))?.hide();
        const id = parseInt(document.getElementById('opcionesNodeId').value, 10);
        const node = nodosPlanos.find(n => Number(n.id) === id);
        if (!node) return;

        setTimeout(() => {
            if (accion === 'detalles') {
                document.getElementById('detImg').src = node.img;
                document.getElementById('detName').innerText = node.name;
                document.getElementById('detTitle').innerText = node.title;
                document.getElementById('detCedula').innerText = node.cedula;
                document.getElementById('detTelefono').innerText = node.telefono;
                document.getElementById('detCorreo').innerText = node.correo;
                document.getElementById('detIngreso').innerText = node.ingreso;
                document.getElementById('detEstado').innerText = node.estado;
                document.getElementById('detCivil').innerText = node.estado_civil || 'S/R';
                document.getElementById('detAcademico').innerText = node.nivel_academico || 'S/R';
                document.getElementById('detDir').innerText = node.direccion || 'S/R';
                document.getElementById('detSangre').innerText = node.tipo_sangre || 'S/R';
                document.getElementById('detBanco').innerText = node.banco || 'S/R';
                new bootstrap.Modal(document.getElementById('modalVerDetalles')).show();
            } else if (accion === 'editar' && PUEDE_EDITAR_ORG) {
                document.getElementById('editNodeId').value = node.id;
                document.getElementById('editNodeName').innerText = node.name;
                const selectJefe = document.getElementById('selectNuevoJefe');
                selectJefe.innerHTML = '<option value="">Ninguno (Máxima Autoridad)</option>';
                nodosPlanos.forEach(n => {
                    if (Number(n.id) !== id) {
                        const option = new Option(`${n.name} (${n.title})`, n.id);
                        if (Number(node.pid) === Number(n.id)) option.selected = true;
                        selectJefe.add(option);
                    }
                });
                new bootstrap.Modal(document.getElementById('modalEditPosition')).show();
            } else if (accion === 'redirigir_crud' && node.can_edit_crud) {
                window.location.href = `personal.php?tipo=${encodeURIComponent(node.tipo_personal)}&auto_edit=${encodeURIComponent(node.id)}`;
            } else if (accion === 'eliminar' && PUEDE_ELIMINAR_ORG) {
                if (confirm("¿Seguro que desea quitar a " + node.name + " del esquema gráfico?")) {
                    const pidPadre = node.pid;
                    nodosPlanos = nodosPlanos.filter(n => Number(n.id) !== id);
                    nodosPlanos.forEach(n => {
                        if (Number(n.pid) === id) n.pid = pidPadre;
                    });
                    renderizarArbol();
                    marcarComoModificado();
                }
            }
        }, 300);
    }

    function abrirModalAgregar() {
        if (!PUEDE_CREAR_ORG) return;
        const selectJefe = document.getElementById('selectJefeAgregar');
        selectJefe.innerHTML = '<option value="">Ninguno (Será Nodo Raíz / Director)</option>';
        nodosPlanos.forEach(n => {
            selectJefe.add(new Option(`${n.name} (${n.title})`, n.id));
        });
        document.getElementById('selectEmpleado').value = ""; 
        new bootstrap.Modal(document.getElementById('modalAddNode')).show();
    }

    function confirmarAgregar() {
        if (!PUEDE_CREAR_ORG) return;
        const empId = parseInt(document.getElementById('selectEmpleado').value, 10);
        const pidVal = document.getElementById('selectJefeAgregar').value;
        const pid = pidVal === "" ? null : parseInt(pidVal, 10);
        if (!empId) { alert('Seleccione un empleado.'); return; }
        if (nodosPlanos.some(n => Number(n.id) === empId)) { alert('¡Esta persona ya está en el organigrama!'); return; }

        const empData = todosEmpleados.find(e => Number(e.id) === empId);
        if (empData) {
            const iniciales = ((empData.nombres.charAt(0) || '') + (empData.apellidos.charAt(0) || '')).toUpperCase().replace(/[^A-Z0-9ÁÉÍÓÚÜÑ]/g, '') || 'LU';
            let color = '0d6efd'; let textoColor = 'ffffff';
            if (empData.tipo_personal_id == 2) color = '198754';
            if (empData.tipo_personal_id == 3) { color = 'ffc107'; textoColor = '000000'; }
            const svgAvatar = `data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' fill='%23${color}'/><text x='50%' y='50%' dominant-baseline='middle' text-anchor='middle' fill='%23${textoColor}' font-size='40' font-family='Arial' font-weight='bold'>${encodeURIComponent(iniciales)}</text></svg>`;
            const tPers = parseInt(empData.tipo_personal_id, 10) || 1;

            let ingresoFmt = 'S/R';
            if (empData.fecha_ingreso) {
                const m = String(empData.fecha_ingreso).match(/^(\d{4})-(\d{2})-(\d{2})/);
                ingresoFmt = m ? `${m[3]}/${m[2]}/${m[1]}` : empData.fecha_ingreso;
            }

            const imgSrc = empData.foto_id
                ? ('../PHP/descargar.php?id=' + encodeURIComponent(empData.foto_id) + '&thumb=1')
                : svgAvatar;

            nodosPlanos.push({
                id: empId,
                pid: pid,
                name: empData.apellidos + ', ' + empData.nombres,
                title: empData.cargo,
                img: imgSrc,
                tipo_personal: tPers,
                can_edit_crud: !!PERMISOS_EDIT_TIPO[tPers],
                cedula: 'V-' + empData.cedula,
                telefono: empData.telefono || 'S/R',
                correo: empData.correo_electronico || 'S/R',
                ingreso: ingresoFmt,
                estado: empData.estado_laboral
            });
            renderizarArbol();
            marcarComoModificado();
            bootstrap.Modal.getInstance(document.getElementById('modalAddNode'))?.hide();
        }
    }

    function confirmarEdicionPosicion() {
        if (!PUEDE_EDITAR_ORG) return;
        const id = parseInt(document.getElementById('editNodeId').value, 10);
        const pidVal = document.getElementById('selectNuevoJefe').value;
        const pid = pidVal === "" ? null : parseInt(pidVal, 10);

        const nodeData = nodosPlanos.find(n => Number(n.id) === id);
        if (nodeData) {
            let cursor = pid;
            while (cursor !== null) {
                if (cursor === id) {
                    alert('No puedes asignar como jefe a un subordinado de esta misma rama.');
                    return;
                }
                const padre = nodosPlanos.find(x => Number(x.id) === cursor);
                cursor = padre ? padre.pid : null;
            }
            nodeData.pid = pid;
            renderizarArbol();
            marcarComoModificado();
        }
        bootstrap.Modal.getInstance(document.getElementById('modalEditPosition'))?.hide();
    }

    function vaciarArbol() {
        if (!PUEDE_ELIMINAR_ORG) return;
        if (confirm('¿Seguro que desea limpiar todo el esquema visual? (Recuerde guardar para sincronizar).')) {
            nodosPlanos = [];
            renderizarArbol();
            marcarComoModificado();
        }
    }

    async function guardarOrganigrama() {
        if (!PUEDE_GUARDAR_ORG) return;
        sincronizarDesdeOrgChart();

        const btn = document.getElementById('btnGuardar');
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';
        btn.disabled = true;

        try {
            const nodosExtraidos = nodosPlanos.map(n => ({
                id: parseInt(n.id, 10),
                pid: n.pid ? parseInt(n.pid, 10) : null
            }));
            const formData = new FormData();
            formData.append('csrf_token', CSRF_TOKEN_ORG);
            formData.append('nodos', JSON.stringify(nodosExtraidos));
            const response = await fetch('organigrama.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            });
            const result = await response.json();
            if (result.success) marcarComoGuardado();
            else { alert("Error al guardar: " + result.error); btn.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i> ¡Guardar Cambios!'; }
        } catch (error) {
            alert("Error de conexión al guardar los datos.");
            btn.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i> ¡Guardar Cambios!';
        } finally {
            btn.disabled = false;
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        const treeEl = document.getElementById('tree');
        const searchInput = document.getElementById('orgSearchInput');

        if (searchInput) {
            searchInput.addEventListener('input', filtrarBusquedaOrganigrama);
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const firstMatch = document.querySelector('#tree .node.matched-search');
                    if (firstMatch) {
                        firstMatch.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
                    }
                }
            });
        }

        if (treeEl) {
            treeEl.addEventListener('touchmove', function (event) {
                event.preventDefault();
            }, { passive: false });

            let downPos = null;
            treeEl.addEventListener('mousedown', (e) => {
                if (e.target.closest('.node')) {
                    downPos = { x: e.clientX, y: e.clientY };
                } else {
                    downPos = null;
                }
            });

            treeEl.addEventListener('click', (e) => {
                if (e.target.closest('.edge, .toggleBtn, .oc-export-btn, .oc-minimap')) return;
                const nodeEl = e.target.closest('.node');
                if (!nodeEl) return;

                if (downPos) {
                    const dist = Math.hypot(e.clientX - downPos.x, e.clientY - downPos.y);
                    downPos = null;
                    if (dist > 6) return;
                }

                const empId = parseInt(nodeEl.getAttribute('data-emp-id') || nodeEl.id, 10);
                if (!empId || empId <= 0) return;

                const nodeData = nodosPlanos.find(n => Number(n.id) === empId);
                if (!nodeData) return;

                document.getElementById('opcionesNodeId').value = nodeData.id;
                document.getElementById('opcionesNodeName').innerText = nodeData.name;
                const btnEditPers = document.getElementById('btnMenuEditarPersonal');
                if (btnEditPers) btnEditPers.classList.toggle('d-none', !nodeData.can_edit_crud);
                new bootstrap.Modal(document.getElementById('modalOpcionesNodo')).show();
            });
        }

        renderizarArbol();
    });
</script>

<?php include '../Includes/footer.php'; ?>