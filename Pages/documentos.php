<?php
require_once '../PHP/connection.php';

// 1. PROTECCIÓN RBAC DE LA VISTA (HTTP 403)
exigirAccesoVista($pdo, '/Pages/documentos.php', 'LEER');
$usuario_actual_id = (int)($_SESSION['admin_id'] ?? 0);
$usrGuardar = ($usuario_actual_id > 0) ? $usuario_actual_id : null;

$puedeCrear    = tienePermisoVista($pdo, $usuario_actual_id, '/Pages/documentos.php', 'CREAR');
$puedeEditar   = tienePermisoVista($pdo, $usuario_actual_id, '/Pages/documentos.php', 'EDITAR');
$puedeEliminar = tienePermisoVista($pdo, $usuario_actual_id, '/Pages/documentos.php', 'ELIMINAR');
$esSuperAdmin  = ((int)($_SESSION['rol_id'] ?? 0) === 1 || strcasecmp($_SESSION['rol_nombre'] ?? '', 'SuperAdmin') === 0);

$tiposPermitidos = obtenerTiposPersonalPermitidos($pdo, $usuario_actual_id, 'LEER');
$verCronograma   = tienePermisoVista($pdo, $usuario_actual_id, '/Pages/cronograma.php', 'LEER');
$verAsistencias  = tienePermisoVista($pdo, $usuario_actual_id, '/Pages/asistencias.php', 'LEER');

// Helper interno anti-IDOR: verifica si un trabajador pertenece a una categoría autorizada
$validarPersonalAutorizado = function($personalId) use ($pdo, $esSuperAdmin, $tiposPermitidos) {
    $stP = $pdo->prepare("
        SELECT p.id, MAX(c.cat_tipo_personal_id) AS tipo_pers
        FROM personal p
        LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
        WHERE p.id = ?
        GROUP BY p.id
        LIMIT 1
    ");
    $stP->execute([$personalId]);
    $row = $stP->fetch(PDO::FETCH_ASSOC);
    if (!$row) return false;
    if ($esSuperAdmin) return true;
    $tPers = (int)($row['tipo_pers'] ?? 0);
    if ($tPers > 0) return in_array($tPers, $tiposPermitidos, true);
    return !empty($tiposPermitidos);
};

// 2. PROCESAMIENTO POST (SUBIDA, ASOCIACIÓN, ELIMINACIÓN Y CIFRADO MANUAL)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCSRF();
    $accion = $_POST['accion'] ?? '';
    $destinosValidos = ['institucional', 'personal', 'cronograma_eventos'];
    $rutaFinal = null;

    try {
        // A. ACCIÓN: MIGRACIÓN / CIFRADO MANUAL EN 1 CLIC
        if ($accion === 'migrar_cifrado_manual') {
            if (!$esSuperAdmin && !$puedeCrear) {
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para cifrar almacenamiento.");
            }

            $todosDocs = $pdo->query("SELECT id, codigo_archivo, ruta_archivo FROM documentos")->fetchAll(PDO::FETCH_ASSOC);
            $cifradosAhora = 0;
            $yaCifrados    = 0;

            foreach ($todosDocs as $docRow) {
                $real = resolverRutaFisicaDocumento($docRow['ruta_archivo']);
                if ($real && is_file($real)) {
                    $datos = @file_get_contents($real, false, null, 0, 7);
                    if ($datos === "LUENC1\0") {
                        $yaCifrados++;
                    } else {
                        if (encriptarArchivoLocal($real)) {
                            $cifradosAhora++;
                        }
                    }
                }
            }

            // Limpiar miniaturas planas residuales en disco (ahora se procesan en RAM)
            $thumbsDir = dirname(__DIR__) . '/documentos/thumbs/';
            if (is_dir($thumbsDir)) {
                $archivosThumbs = glob($thumbsDir . '*.*');
                if ($archivosThumbs) {
                    foreach ($archivosThumbs as $th) @unlink($th);
                }
                @rmdir($thumbsDir);
            }

            registrarHistorial($pdo, 'Documentos', 'ACTUALIZAR', "Cifró manualmente el almacenamiento local ($cifradosAhora archivos cifrados con AES-256-GCM).");
            header("Location: documentos.php?msg=cifrado_ok&cif=$cifradosAhora&ya=$yaCifrados");
            exit;
        }

        // B. ACCIÓN: SUBIR DOCUMENTO
        if ($accion === 'subir_documento') {
            if (!$puedeCrear) {
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para subir documentos.");
            }

            if (empty($_FILES['archivo']['tmp_name']) || ($_FILES['archivo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                header("Location: documentos.php?msg=err_archivo");
                exit;
            }

            $val = validarArchivoSubido($_FILES['archivo']);
            if (!$val['ok']) {
                header("Location: documentos.php?msg=err_ext");
                exit;
            }

            $tipo_id       = intval($_POST['tipo_documento_id'] ?? 0);
            $tabla_destino = $_POST['tabla_destino'] ?? 'institucional';
            $registro_id   = intval($_POST['registro_id'] ?? 0);
            $notas         = substr(trim($_POST['notas'] ?? ''), 0, 255);

            if (!in_array($tabla_destino, $destinosValidos, true)) {
                header("Location: documentos.php?msg=err_destino");
                exit;
            }

            if ($tabla_destino === 'personal') {
                if (!$validarPersonalAutorizado($registro_id)) {
                    header("Location: documentos.php?msg=err_destino");
                    exit;
                }
            } elseif ($tabla_destino === 'cronograma_eventos') {
                if (!$esSuperAdmin && !$verCronograma) {
                    http_response_code(403);
                    die("Acceso denegado (HTTP 403): Sin permiso sobre actividades del cronograma.");
                }
                $chkE = $pdo->prepare("SELECT id FROM cronograma_eventos WHERE id = ? LIMIT 1");
                $chkE->execute([$registro_id]);
                if (!$chkE->fetchColumn()) {
                    header("Location: documentos.php?msg=err_destino");
                    exit;
                }
            } else {
                $registro_id = 0;
            }

            $stmtT = $pdo->prepare("SELECT id, clave FROM cat_tipos_documentos WHERE id = ?");
            $stmtT->execute([$tipo_id]);
            $rowTipo = $stmtT->fetch();
            $tipoDocId = $rowTipo ? (int)$rowTipo['id'] : 7;
            $clave     = $rowTipo ? $rowTipo['clave'] : 'OTR';

            $dir = dirname(__DIR__) . '/documentos/';
            asegurarDirectorioDocumentos($dir);

            $ext        = $val['ext'];
            $tamano     = $val['tamano'];
            $mime       = $val['mime'];
            $nombreOrig = basename($_FILES['archivo']['name']);
            $hash       = hash_file('sha256', $_FILES['archivo']['tmp_name']);

            $codigo = sprintf("DOC_%s_%s_%s.%s", $clave, date('Ymd_His'), bin2hex(random_bytes(3)), $ext);
            $rutaFinal = $dir . $codigo;
            $rutaRelativaBD = '../documentos/' . $codigo;

            if (move_uploaded_file($_FILES['archivo']['tmp_name'], $rutaFinal)) {
                encriptarArchivoLocal($rutaFinal);

                $pdo->beginTransaction();
                $stmtDoc = $pdo->prepare("INSERT INTO documentos (cat_tipo_documento_id, codigo_archivo, nombre_original, ruta_archivo, mime_type, tamano_bytes, hash_verificacion, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtDoc->execute([$tipoDocId, $codigo, $nombreOrig, $rutaRelativaBD, $mime, $tamano, $hash, $usrGuardar]);
                $docId = (int)$pdo->lastInsertId();

                if ($tabla_destino === 'personal') {
                    $pdo->prepare("INSERT INTO documentos_enlaces (documento_id, personal_id, es_institucional, notas) VALUES (?, ?, 0, ?)")
                        ->execute([$docId, $registro_id, $notas]);
                } elseif ($tabla_destino === 'cronograma_eventos') {
                    $pdo->prepare("INSERT INTO documentos_enlaces (documento_id, cronograma_evento_id, es_institucional, notas) VALUES (?, ?, 0, ?)")
                        ->execute([$docId, $registro_id, $notas]);
                } else {
                    $pdo->prepare("INSERT INTO documentos_enlaces (documento_id, es_institucional, notas) VALUES (?, 1, ?)")
                        ->execute([$docId, $notas]);
                }

                registrarHistorial($pdo, 'Documentos', 'CREAR', "Subió y cifró el archivo $nombreOrig ($codigo).", $docId);
                $pdo->commit();
                header("Location: documentos.php?msg=subido");
                exit;
            }
            header("Location: documentos.php?msg=err_archivo");
            exit;
        }

        // C. ACCIÓN: ASOCIAR DOCUMENTO EXISTENTE (ARCO EXCLUSIVO)
        elseif ($accion === 'vincular_extra') {
            if (!$puedeEditar) {
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para asociar documentos.");
            }

            $docId         = intval($_POST['documento_id'] ?? 0);
            $tabla_destino = $_POST['tabla_destino'] ?? '';
            $registro_id   = ($tabla_destino === 'institucional') ? 0 : intval($_POST['registro_id'] ?? 0);
            $notas         = substr(trim($_POST['notas'] ?? ''), 0, 255);

            if ($docId <= 0 || !in_array($tabla_destino, $destinosValidos, true)) {
                header("Location: documentos.php?msg=err_destino");
                exit;
            }

            $chkDoc = $pdo->prepare("SELECT id FROM documentos WHERE id = ? LIMIT 1");
            $chkDoc->execute([$docId]);
            if (!$chkDoc->fetchColumn()) {
                header("Location: documentos.php?msg=err_destino");
                exit;
            }

            if ($tabla_destino === 'personal') {
                if (!$validarPersonalAutorizado($registro_id)) {
                    header("Location: documentos.php?msg=err_destino");
                    exit;
                }
            } elseif ($tabla_destino === 'cronograma_eventos') {
                if (!$esSuperAdmin && !$verCronograma) {
                    http_response_code(403);
                    die("Acceso denegado (HTTP 403): Sin permiso sobre actividades del cronograma.");
                }
                $chkE = $pdo->prepare("SELECT id FROM cronograma_eventos WHERE id = ? LIMIT 1");
                $chkE->execute([$registro_id]);
                if (!$chkE->fetchColumn()) {
                    header("Location: documentos.php?msg=err_destino");
                    exit;
                }
            }

            $pdo->beginTransaction();
            if ($tabla_destino === 'personal') {
                $chkDup = $pdo->prepare("SELECT id FROM documentos_enlaces WHERE documento_id = ? AND personal_id = ? LIMIT 1");
                $chkDup->execute([$docId, $registro_id]);
                if (!$chkDup->fetchColumn()) {
                    $pdo->prepare("INSERT INTO documentos_enlaces (documento_id, personal_id, es_institucional, notas) VALUES (?, ?, 0, ?)")
                        ->execute([$docId, $registro_id, $notas]);
                    registrarHistorial($pdo, 'Documentos', 'ACTUALIZAR', "Asoció el documento #$docId con trabajador #$registro_id.", $docId);
                }
            } elseif ($tabla_destino === 'cronograma_eventos') {
                $chkDup = $pdo->prepare("SELECT id FROM documentos_enlaces WHERE documento_id = ? AND cronograma_evento_id = ? LIMIT 1");
                $chkDup->execute([$docId, $registro_id]);
                if (!$chkDup->fetchColumn()) {
                    $pdo->prepare("INSERT INTO documentos_enlaces (documento_id, cronograma_evento_id, es_institucional, notas) VALUES (?, ?, 0, ?)")
                        ->execute([$docId, $registro_id, $notas]);
                    registrarHistorial($pdo, 'Documentos', 'ACTUALIZAR', "Asoció el documento #$docId con evento #$registro_id.", $docId);
                }
            } else {
                $chkDup = $pdo->prepare("SELECT id FROM documentos_enlaces WHERE documento_id = ? AND es_institucional = 1 LIMIT 1");
                $chkDup->execute([$docId]);
                if (!$chkDup->fetchColumn()) {
                    $pdo->prepare("INSERT INTO documentos_enlaces (documento_id, es_institucional, notas) VALUES (?, 1, ?)")
                        ->execute([$docId, $notas]);
                    registrarHistorial($pdo, 'Documentos', 'ACTUALIZAR', "Marcó el documento #$docId como documento institucional.", $docId);
                }
            }
            $pdo->commit();
            header("Location: documentos.php?msg=vinculado");
            exit;
        }

        // D. ACCIÓN: ELIMINAR DOCUMENTO
        elseif ($accion === 'eliminar_documento') {
            if (!$puedeEliminar) {
                http_response_code(403);
                die("Acceso denegado (HTTP 403): Sin permiso para eliminar documentos.");
            }

            $docId = intval($_POST['id'] ?? 0);
            $pdo->beginTransaction();
            $stmtD = $pdo->prepare("SELECT codigo_archivo, ruta_archivo FROM documentos WHERE id = ? FOR UPDATE");
            $stmtD->execute([$docId]);
            $doc = $stmtD->fetch();

            if ($doc) {
                $pdo->prepare("DELETE FROM documentos WHERE id = ?")->execute([$docId]);
                registrarHistorial($pdo, 'Documentos', 'ELIMINAR', "Eliminó el documento {$doc['codigo_archivo']}.", $docId);
            }
            $pdo->commit();

            if ($doc) {
                $real = resolverRutaFisicaDocumento($doc['ruta_archivo']);
                if ($real && is_file($real)) @unlink($real);
            }
            header("Location: documentos.php?msg=eliminado");
            exit;
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (!empty($rutaFinal) && is_file($rutaFinal)) @unlink($rutaFinal);
        die("Error procesando el documento: " . htmlspecialchars($e->getMessage()));
    }
}

// 3. CONSULTAS Y ANÁLISIS DE ESTADO CRIPTOGRÁFICO (CON FILTRO RBAC POR TIPO DE PERSONAL)
$documentosRaw = $pdo->query("
    SELECT d.*, td.clave, td.nombre as tipo_nombre
    FROM documentos d
    JOIN cat_tipos_documentos td ON d.cat_tipo_documento_id = td.id
    ORDER BY d.fecha_subida DESC
")->fetchAll(PDO::FETCH_ASSOC);

$enlacesRaw = $pdo->query("
    SELECT de.*,
           CASE
               WHEN de.personal_id IS NOT NULL THEN 'personal'
               WHEN de.cronograma_evento_id IS NOT NULL THEN 'cronograma_eventos'
               WHEN de.asistencia_id IS NOT NULL THEN 'asistencias'
               ELSE 'institucional'
           END AS tabla_destino,
           (
               SELECT c.cat_tipo_personal_id
               FROM personal_cargos pc
               JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
               WHERE pc.personal_id = de.personal_id AND pc.estado_cargo = 'Vigente'
               LIMIT 1
           ) AS cat_tipo_personal_id,
           CONCAT(p.apellidos, ', ', p.nombres, ' (V-', p.cedula, ')') as nombre_personal,
           CONCAT(ce.titulo, ' (', DATE_FORMAT(ce.fecha, '%d/%m/%Y'), ')') as nombre_evento,
           DATE_FORMAT(a.fecha, '%d/%m/%Y') as fecha_asistencia
    FROM documentos_enlaces de
    LEFT JOIN personal p ON de.personal_id = p.id
    LEFT JOIN cronograma_eventos ce ON de.cronograma_evento_id = ce.id
    LEFT JOIN asistencias a ON de.asistencia_id = a.id
")->fetchAll(PDO::FETCH_ASSOC);

$enlacesPorDocTodos = [];
foreach ($enlacesRaw as $e) {
    $enlacesPorDocTodos[(int)$e['documento_id']][] = $e;
}

$documentos = [];
$enlacesPorDoc = [];

foreach ($documentosRaw as $doc) {
    $dId = (int)$doc['id'];
    $vinculosDoc = $enlacesPorDocTodos[$dId] ?? [];

    if ($esSuperAdmin) {
        $documentos[] = $doc;
        $enlacesPorDoc[$dId] = $vinculosDoc;
    } else {
        if (empty($vinculosDoc)) {
            $documentos[] = $doc;
            $enlacesPorDoc[$dId] = [];
            continue;
        }

        $vinculosPermitidos = [];
        foreach ($vinculosDoc as $v) {
            if ($v['tabla_destino'] === 'institucional') {
                $vinculosPermitidos[] = $v;
            } elseif ($v['tabla_destino'] === 'personal') {
                $tPers = (int)($v['cat_tipo_personal_id'] ?? 0);
                if (($tPers > 0 && in_array($tPers, $tiposPermitidos, true)) || ($tPers === 0 && !empty($tiposPermitidos))) {
                    $vinculosPermitidos[] = $v;
                }
            } elseif ($v['tabla_destino'] === 'cronograma_eventos' && $verCronograma) {
                $vinculosPermitidos[] = $v;
            } elseif ($v['tabla_destino'] === 'asistencias' && $verAsistencias) {
                $vinculosPermitidos[] = $v;
            }
        }

        if (!empty($vinculosPermitidos)) {
            $documentos[] = $doc;
            $enlacesPorDoc[$dId] = $vinculosPermitidos;
        }
    }
}

$totalDocs = count($documentos);
$totalBytes = 0;
$archivosDisponibles = 0;
$archivosCifrados = 0;

foreach ($documentos as $idx => $doc) {
    $totalBytes += (int)$doc['tamano_bytes'];
    $estado = verificarEstadoArchivoLocal($doc['ruta_archivo'], $doc['hash_verificacion'] ?? '');

    $documentos[$idx]['existe']   = $estado['existe'];
    $documentos[$idx]['cifrado']  = $estado['cifrado'];
    $documentos[$idx]['integro']  = $estado['integro'];

    if ($estado['existe'] && $estado['integro']) $archivosDisponibles++;
    if ($estado['existe'] && $estado['cifrado']) $archivosCifrados++;
}
$tamanoMB = number_format($totalBytes / 1048576, 2);

$tiposDoc = $pdo->query("SELECT * FROM cat_tipos_documentos ORDER BY clave ASC")->fetchAll();
$listaEventos = (($puedeCrear || $puedeEditar) && ($esSuperAdmin || $verCronograma))
    ? $pdo->query("SELECT id, titulo, fecha FROM cronograma_eventos ORDER BY fecha DESC LIMIT 50")->fetchAll()
    : [];

include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<style>
.file-thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 10px; }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-folder2-open me-2 text-primary"></i> Archivo Digital</h2>
        <p class="text-muted small mb-0">Carpeta centralizada y protegida con cifrado en reposo AES-256-GCM.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($esSuperAdmin || $puedeCrear): ?>
        <button type="button" class="btn btn-outline-warning rounded-pill px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalMigrarCifrado">
            <i class="bi bi-shield-lock-fill me-1"></i> Cifrar Almacenamiento
        </button>
        <?php endif; ?>
        <?php if ($puedeCrear): ?>
        <button class="btn btn-primary shadow-sm rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalSubirDoc">
            <i class="bi bi-cloud-arrow-up-fill me-2"></i> Subir Documento
        </button>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php 
    $msgs = [
        'subido'      => ['success', 'El documento se subió y cifró correctamente en el almacenamiento local.'],
        'vinculado'   => ['info', 'El documento fue asociado correctamente.'],
        'eliminado'   => ['danger', 'El documento fue eliminado del sistema y del disco.'],
        'cifrado_ok'  => ['success', '¡Migración completada! Se cifraron ' . intval($_GET['cif'] ?? 0) . ' archivo(s) con AES-256-GCM. (' . intval($_GET['ya'] ?? 0) . ' ya estaban cifrados).'],
        'err_archivo' => ['warning', 'Debe seleccionar un archivo válido.'],
        'err_ext'     => ['danger', 'Archivo rechazado: extensión o formato no permitido.'],
        'err_destino' => ['warning', 'Debes seleccionar a una persona o evento autorizado válido de la lista.']
    ];
    if (isset($msgs[$_GET['msg']])): $m = $msgs[$_GET['msg']]; ?>
        <div class="alert alert-<?= $m[0] ?> alert-dismissible fade show shadow-sm py-2">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $m[1] ?>
            <button type="button" class="btn-close pb-2" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- RESUMEN DE ESTADO Y SEGURIDAD -->
<div class="row mb-4">
    <div class="col-md-4 mb-2">
        <div class="card border-0 shadow-sm h-100 dash-card">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div><span class="text-muted small fw-bold text-uppercase">Total Documentos</span><h2 class="mb-0 fw-black mt-1"><?= $totalDocs ?></h2></div>
                <div class="icon-circle bg-primary-subtle text-primary"><i class="bi bi-files fs-4"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-2">
        <div class="card border-0 shadow-sm h-100 dash-card">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div><span class="text-muted small fw-bold text-uppercase">Espacio Utilizado</span><h2 class="mb-0 fw-black mt-1"><?= $tamanoMB ?> <small class="fs-6">MB</small></h2></div>
                <div class="icon-circle bg-info-subtle text-info"><i class="bi bi-hdd-fill fs-4"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-2">
        <div class="card border-0 shadow-sm h-100 dash-card">
            <div class="card-body d-flex justify-content-between align-items-center p-3">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Seguridad de Archivos</span>
                    <h2 class="mb-0 fw-black mt-1">
                        <?= $archivosCifrados ?> / <?= $totalDocs ?>
                        <small class="fs-6 text-muted fw-normal">Cifrados</small>
                    </h2>
                </div>
                <div class="icon-circle <?= ($archivosCifrados === $totalDocs && $totalDocs > 0) ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>">
                    <i class="bi bi-shield-lock-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BUSCADOR Y FILTROS -->
<div class="card shadow-sm border-0 mb-4 bg-body-tertiary">
    <div class="card-body p-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-body border-0"><i class="bi bi-search text-primary"></i></span>
                    <input type="text" id="buscadorDocs" class="form-control border-0 shadow-none" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="Buscar por nombre, código o persona..." autofocus>
                </div>
            </div>
            <div class="col-md-3">
                <select id="filtroTipoDoc" class="form-select border-0 shadow-sm">
                    <option value="todos">Todos los Tipos</option>
                    <?php foreach ($tiposDoc as $t): ?>
                        <option value="<?= htmlspecialchars($t['clave']) ?>"><?= htmlspecialchars($t['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select id="filtroEntidadDoc" class="form-select border-0 shadow-sm">
                    <option value="todos">Todos los Documentos</option>
                    <option value="institucional">Documentos Generales de la Institución</option>
                    <?php if ($esSuperAdmin || !empty($tiposPermitidos)): ?>
                    <option value="personal">Documentos de Trabajadores</option>
                    <?php endif; ?>
                    <?php if ($esSuperAdmin || $verCronograma): ?>
                    <option value="cronograma_eventos">Documentos de Actividades / Eventos</option>
                    <?php endif; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- TABLA PRINCIPAL -->
<div class="card shadow-sm border-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle" id="tablaDocumentos">
            <thead class="table-light text-secondary">
                <tr>
                    <th class="ps-4">Nombre del Archivo</th>
                    <th>Tipo</th>
                    <th>Asociado a</th>
                    <th class="text-center">Cifrado y Estado</th>
                    <th class="text-center">Fecha</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($documentos) > 0): ?>
                    <?php foreach ($documentos as $d): 
                        $esImagen = strpos($d['mime_type'], 'image/') === 0;
                        $esPdf = $d['mime_type'] === 'application/pdf';
                        $vinculos = $enlacesPorDoc[(int)$d['id']] ?? [];
                        $entidadesLista = implode(',', array_unique(array_column($vinculos, 'tabla_destino')));
                    ?>
                    <tr class="fila-doc" data-tipo="<?= htmlspecialchars($d['clave']) ?>" data-entidad="<?= htmlspecialchars($entidadesLista) ?>">
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <?php if ($esImagen && $d['existe']): ?>
                                    <img src="../PHP/descargar.php?id=<?= (int)$d['id'] ?>&thumb=1" class="file-thumb me-3 border shadow-sm" loading="lazy" alt="Miniatura">
                                <?php elseif ($esPdf): ?>
                                    <div class="file-thumb me-3 bg-danger-subtle text-danger d-flex align-items-center justify-content-center fs-4 border"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                                <?php else: ?>
                                    <div class="file-thumb me-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center fs-4 border"><i class="bi bi-file-earmark-text-fill"></i></div>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-bold text-body"><?= htmlspecialchars($d['nombre_original']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($d['codigo_archivo']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-secondary-subtle text-body border px-2 py-1">
                                <?= htmlspecialchars($d['tipo_nombre']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <?php if (count($vinculos) > 0): ?>
                                    <?php foreach ($vinculos as $v): ?>
                                        <?php if ($v['tabla_destino'] === 'institucional'): ?>
                                            <span class="badge bg-body-secondary text-body border rounded-pill"><i class="bi bi-building me-1"></i> Documento General</span>
                                        <?php elseif ($v['tabla_destino'] === 'personal'): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill"><i class="bi bi-person-fill me-1"></i> <?= htmlspecialchars($v['nombre_personal'] ?? 'Trabajador #' . $v['personal_id']) ?></span>
                                        <?php elseif ($v['tabla_destino'] === 'cronograma_eventos'): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border rounded-pill"><i class="bi bi-calendar-event me-1"></i> <?= htmlspecialchars($v['nombre_evento'] ?? 'Evento #' . $v['cronograma_evento_id']) ?></span>
                                        <?php elseif ($v['tabla_destino'] === 'asistencias'): ?>
                                            <span class="badge bg-info-subtle text-info-emphasis border rounded-pill"><i class="bi bi-person-check me-1"></i> Asistencia <?= htmlspecialchars($v['fecha_asistencia'] ?? '') ?></span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="badge bg-body-secondary text-muted border">Sin asignar</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-center small">
                            <div class="fw-bold mb-1"><?= number_format($d['tamano_bytes'] / 1024, 1) ?> KB</div>
                            <div class="d-flex justify-content-center flex-wrap gap-1">
                                <?php if ($d['cifrado']): ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" title="Cifrado en reposo con AES-256-GCM">
                                        <i class="bi bi-lock-fill me-1"></i>AES-256
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" title="Archivo en texto plano. Usa 'Cifrar Almacenamiento' para protegerlo">
                                        <i class="bi bi-unlock-fill me-1"></i>Sin Cifrar
                                    </span>
                                <?php endif; ?>

                                <?php if ($d['existe'] && $d['integro']): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle me-1"></i>Verificado
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border">
                                        <i class="bi bi-exclamation-triangle me-1"></i>No encontrado
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-center text-muted small">
                            <?= date('d/m/Y', strtotime($d['fecha_subida'])) ?><br>
                            <small><?= date('h:i A', strtotime($d['fecha_subida'])) ?></small>
                        </td>
                        <td class="text-center text-nowrap">
                            <?php if ($esImagen || $esPdf): ?>
                                <button class="btn btn-sm btn-icon-theme text-info rounded-circle me-1" onclick='previsualizarArchivo("../PHP/descargar.php?id=<?= (int)$d['id'] ?>&inline=1", <?= htmlspecialchars(json_encode($d['nombre_original']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($d['mime_type']), ENT_QUOTES, 'UTF-8') ?>)' title="Ver Documento">
                                    <i class="bi bi-eye-fill"></i>
                                </button>
                            <?php endif; ?>

                            <a href="../PHP/descargar.php?id=<?= (int)$d['id'] ?>" class="btn btn-sm btn-icon-theme text-primary rounded-circle me-1" title="Descargar">
                                <i class="bi bi-download"></i>
                            </a>

                            <?php if ($puedeEditar): ?>
                                <button class="btn btn-sm btn-icon-theme text-success rounded-circle me-1" onclick='abrirModalVincular(<?= (int)$d['id'] ?>, <?= htmlspecialchars(json_encode($d['nombre_original']), ENT_QUOTES, 'UTF-8') ?>)' title="Asociar a otra persona o evento">
                                    <i class="bi bi-link-45deg"></i>
                                </button>
                            <?php endif; ?>

                            <?php if ($puedeEliminar): ?>
                                <form action="" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este archivo permanentemente?');">
                                    <?= campoCSRF() ?>
                                    <input type="hidden" name="accion" value="eliminar_documento">
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <button class="btn btn-sm btn-icon-theme text-danger rounded-circle" title="Eliminar"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-folder-x fs-1 opacity-25 d-block mb-3"></i><h5>No hay archivos guardados</h5><p>Haz clic en <strong>Subir Documento</strong> para añadir el primero.</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-body border-top py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 small text-muted">
            <span>Mostrar</span>
            <select id="docsPorPagina" class="form-select form-select-sm" style="width: auto;">
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="999999">Todos</option>
            </select>
            <span id="docsInfoPaginacion">Mostrando 0 de 0</span>
        </div>
        <nav aria-label="Paginación de documentos">
            <ul class="pagination pagination-sm mb-0" id="docsPaginacionUl"></ul>
        </nav>
    </div>
</div>

<!-- MODAL: CONFIRMAR MIGRACIÓN MANUAL DE CIFRADO -->
<?php if ($esSuperAdmin || $puedeCrear): ?>
<div class="modal fade" id="modalMigrarCifrado" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark py-3">
                <h5 class="modal-title fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>Cifrar Almacenamiento Local</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <?= campoCSRF() ?>
                <input type="hidden" name="accion" value="migrar_cifrado_manual">

                <p class="small mb-3">
                    Esta acción examina todos los documentos del disco duro y aplica cifrado militar <strong>AES-256-GCM</strong> a cualquier archivo que aún esté en texto plano.
                </p>
                <div class="alert alert-info bg-info-subtle text-info-emphasis border-0 small mb-2">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    <strong>Efecto en Windows:</strong> Si alguien abre la carpeta <code>documentos/</code> desde el Explorador de Archivos de Windows, las fotos y PDFs no se podrán abrir ni ver.
                </div>
                <div class="alert alert-success bg-success-subtle text-success border-0 small mb-0">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    <strong>Efecto en el sistema web:</strong> Los usuarios autorizados seguirán viendo fotos, miniaturas y descargas con total normalidad y descifrado al vuelo en RAM.
                </div>
            </div>
            <div class="modal-footer border-0 bg-body">
                <button type="submit" class="btn btn-warning w-100 fw-bold text-dark">
                    <i class="bi bi-shield-check me-1"></i> Iniciar Cifrado de Documentos Ahora
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL 1: SUBIR NUEVO DOCUMENTO -->
<?php if ($puedeCrear): ?>
<div class="modal fade" id="modalSubirDoc" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg w-100" id="formSubirDoc">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-cloud-upload me-2"></i>Subir Nuevo Documento</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <?= campoCSRF() ?>
                <input type="hidden" name="accion" value="subir_documento">

                <div class="mb-3">
                    <label class="form-label small fw-bold">1. Seleccionar Archivo (PDF, Imagen, Word o Excel)</label>
                    <input type="file" name="archivo" class="form-control shadow-sm" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">2. Tipo de Documento</label>
                    <select name="tipo_documento_id" class="form-select shadow-sm" required>
                        <?php foreach ($tiposDoc as $t): ?>
                            <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">3. ¿A quién pertenece este archivo?</label>
                    <select name="tabla_destino" id="subir_destino" class="form-select shadow-sm" onchange="toggleDestinoSubir()" required>
                        <option value="institucional">Documento General de la Institución</option>
                        <?php if ($esSuperAdmin || !empty($tiposPermitidos)): ?>
                        <option value="personal">A un Trabajador</option>
                        <?php endif; ?>
                        <?php if ($esSuperAdmin || $verCronograma): ?>
                        <option value="cronograma_eventos">A una Actividad o Evento</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="mb-3 d-none" id="div_subir_personal">
                    <label class="form-label small fw-bold text-primary">Buscar Trabajador:</label>
                    <?php renderBuscadorTrabajador('sel_subir_personal', 'registro_id', 'Cédula, nombre, apellido o cargo...'); ?>
                </div>

                <div class="mb-3 d-none" id="div_subir_evento">
                    <label class="form-label small fw-bold text-warning-emphasis">Seleccionar Actividad:</label>
                    <select name="registro_id" id="sel_subir_evento" class="form-select border-warning" disabled>
                        <?php foreach ($listaEventos as $ev): ?>
                            <option value="<?= (int)$ev['id'] ?>"><?= date('d/m/Y', strtotime($ev['fecha'])) ?> - <?= htmlspecialchars($ev['titulo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Observaciones (Opcional)</label>
                    <input type="text" name="notas" class="form-control form-control-sm" maxlength="255" placeholder="Ej: Acta firmada por dirección...">
                </div>
            </div>
            <div class="modal-footer border-0 bg-body">
                <button type="submit" class="btn btn-primary w-100 fw-bold">Guardar y Cifrar Documento</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL 2: ASOCIAR DOCUMENTO EXISTENTE -->
<?php if ($puedeEditar): ?>
<div class="modal fade" id="modalVincularExtra" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" class="modal-content border-0 shadow-lg w-100" id="formVincularExtra">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-link-45deg me-1"></i>Asociar Documento</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <?= campoCSRF() ?>
                <input type="hidden" name="accion" value="vincular_extra">
                <input type="hidden" name="documento_id" id="vinc_doc_id">
                <p class="small fw-bold text-center text-success mb-3 text-truncate" id="vinc_doc_nombre"></p>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Asociar con:</label>
                    <select name="tabla_destino" id="vinc_destino" class="form-select shadow-sm" onchange="toggleDestinoVincular()">
                        <option value="institucional">Documento General de la Institución</option>
                        <?php if ($esSuperAdmin || !empty($tiposPermitidos)): ?>
                        <option value="personal" selected>Un Trabajador</option>
                        <?php endif; ?>
                        <?php if ($esSuperAdmin || $verCronograma): ?>
                        <option value="cronograma_eventos">Una Actividad o Evento</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="mb-3" id="div_vinc_personal">
                    <label class="form-label small fw-bold text-primary">Buscar Trabajador:</label>
                    <?php renderBuscadorTrabajador('sel_vinc_personal', 'registro_id', 'Cédula, nombre, apellido o cargo...'); ?>
                </div>

                <div class="mb-3 d-none" id="div_vinc_evento">
                    <label class="form-label small fw-bold text-warning-emphasis">Actividad:</label>
                    <select name="registro_id" id="sel_vinc_evento" class="form-select border-warning" disabled>
                        <?php foreach ($listaEventos as $ev): ?>
                            <option value="<?= (int)$ev['id'] ?>"><?= date('d/m/Y', strtotime($ev['fecha'])) ?> - <?= htmlspecialchars($ev['titulo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 bg-body">
                <button type="submit" class="btn btn-success w-100 fw-bold">Guardar Asociación</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL 3: VISOR DE DOCUMENTOS -->
<div class="modal fade" id="modalPrevisualizar" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg w-100">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title fw-bold" id="prevTitulo">Vista Previa</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 bg-body-tertiary text-center" id="prevContenedor" style="min-height: 500px; display: flex; align-items: center; justify-content: center;">
            </div>
        </div>
    </div>
</div>

<script>
function toggleDestinoSubir() {
    let dest = document.getElementById('subir_destino');
    if (!dest) return;
    let val = dest.value;
    let divP = document.getElementById('div_subir_personal');
    let selP = document.getElementById('sel_subir_personal');
    let divE = document.getElementById('div_subir_evento');
    let selE = document.getElementById('sel_subir_evento');

    divP?.classList.add('d-none'); if (selP) selP.disabled = true;
    divE?.classList.add('d-none'); if (selE) selE.disabled = true;

    if (val === 'personal') { divP?.classList.remove('d-none'); if (selP) selP.disabled = false; }
    if (val === 'cronograma_eventos') { divE?.classList.remove('d-none'); if (selE) selE.disabled = false; }
}

function toggleDestinoVincular() {
    let dest = document.getElementById('vinc_destino');
    if (!dest) return;
    let val = dest.value;
    let divP = document.getElementById('div_vinc_personal');
    let selP = document.getElementById('sel_vinc_personal');
    let divE = document.getElementById('div_vinc_evento');
    let selE = document.getElementById('sel_vinc_evento');

    divP?.classList.add('d-none'); if (selP) selP.disabled = true;
    divE?.classList.add('d-none'); if (selE) selE.disabled = true;

    if (val === 'personal') { divP?.classList.remove('d-none'); if (selP) selP.disabled = false; }
    if (val === 'cronograma_eventos') { divE?.classList.remove('d-none'); if (selE) selE.disabled = false; }
}

document.getElementById('formSubirDoc')?.addEventListener('submit', function(e) {
    if (document.getElementById('subir_destino').value === 'personal' && !document.getElementById('sel_subir_personal').value) {
        e.preventDefault();
        alert('Por favor busca y selecciona un trabajador de la lista.');
    }
});
document.getElementById('formVincularExtra')?.addEventListener('submit', function(e) {
    if (document.getElementById('vinc_destino').value === 'personal' && !document.getElementById('sel_vinc_personal').value) {
        e.preventDefault();
        alert('Por favor busca y selecciona un trabajador de la lista.');
    }
});

function abrirModalVincular(docId, docNombre) {
    if (!document.getElementById('vinc_doc_id')) return;
    document.getElementById('vinc_doc_id').value = docId;
    document.getElementById('vinc_doc_nombre').innerText = docNombre;
    toggleDestinoVincular();
    new bootstrap.Modal(document.getElementById('modalVincularExtra')).show();
}

function previsualizarArchivo(urlSegura, titulo, mime) {
    document.getElementById('prevTitulo').innerText = titulo;
    let cont = document.getElementById('prevContenedor');
    cont.innerHTML = '';
    if (mime.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = urlSegura;
        img.className = 'img-fluid rounded shadow';
        img.style.maxHeight = '80vh';
        img.alt = titulo;
        cont.appendChild(img);
    } else if (mime === 'application/pdf') {
        const iframe = document.createElement('iframe');
        iframe.src = urlSegura;
        iframe.style.width = '100%';
        iframe.style.height = '80vh';
        iframe.style.border = 'none';
        cont.appendChild(iframe);
    }
    new bootstrap.Modal(document.getElementById('modalPrevisualizar')).show();
}

let docsPaginaActual = 1;

function aplicarFiltrosDocs() {
    let txt = document.getElementById('buscadorDocs')?.value.toLowerCase() || '';
    let tipo = document.getElementById('filtroTipoDoc')?.value || 'todos';
    let ent = document.getElementById('filtroEntidadDoc')?.value || 'todos';

    document.querySelectorAll('#tablaDocumentos tbody tr.fila-doc').forEach(tr => {
        let coincideTxt = tr.innerText.toLowerCase().includes(txt);
        let coincideTipo = (tipo === 'todos' || tr.getAttribute('data-tipo') === tipo);
        let coincideEnt = (ent === 'todos' || tr.getAttribute('data-entidad').split(',').includes(ent));
        tr.dataset.match = (coincideTxt && coincideTipo && coincideEnt) ? '1' : '0';
    });

    docsPaginaActual = 1;
    renderizarPaginacionDocs();
}

function renderizarPaginacionDocs() {
    const porPagina = parseInt(document.getElementById('docsPorPagina')?.value || '10', 10);
    const todas = Array.from(document.querySelectorAll('#tablaDocumentos tbody tr.fila-doc'));
    const coincidentes = todas.filter(tr => tr.dataset.match !== '0');
    const total = coincidentes.length;
    const totalPaginas = Math.max(1, Math.ceil(total / porPagina));
    if (docsPaginaActual > totalPaginas) docsPaginaActual = totalPaginas;

    const inicio = (docsPaginaActual - 1) * porPagina;
    const fin = inicio + porPagina;

    todas.forEach(tr => tr.style.display = 'none');
    coincidentes.forEach((tr, idx) => {
        tr.style.display = (idx >= inicio && idx < fin) ? '' : 'none';
    });

    const info = document.getElementById('docsInfoPaginacion');
    if (info) {
        info.innerText = total === 0
            ? 'Sin documentos que coincidan'
            : `Mostrando ${inicio + 1}–${Math.min(fin, total)} de ${total}`;
    }

    const ul = document.getElementById('docsPaginacionUl');
    if (!ul) return;
    ul.innerHTML = '';
    if (totalPaginas <= 1) return;

    const crearBtn = (texto, pag, deshabilitado, activo) => {
        const li = document.createElement('li');
        li.className = `page-item ${deshabilitado ? 'disabled' : ''} ${activo ? 'active' : ''}`;
        const a = document.createElement('button');
        a.type = 'button';
        a.className = 'page-link';
        a.innerHTML = texto;
        if (!deshabilitado && !activo) {
            a.onclick = () => { docsPaginaActual = pag; renderizarPaginacionDocs(); };
        }
        li.appendChild(a);
        ul.appendChild(li);
    };

    crearBtn('&laquo;', docsPaginaActual - 1, docsPaginaActual === 1, false);
    for (let p = 1; p <= totalPaginas; p++) {
        if (p === 1 || p === totalPaginas || Math.abs(p - docsPaginaActual) <= 1) {
            crearBtn(p, p, false, p === docsPaginaActual);
        } else if (Math.abs(p - docsPaginaActual) === 2) {
            crearBtn('...', p, true, false);
        }
    }
    crearBtn('&raquo;', docsPaginaActual + 1, docsPaginaActual === totalPaginas, false);
}

document.getElementById('docsPorPagina')?.addEventListener('change', () => {
    docsPaginaActual = 1;
    renderizarPaginacionDocs();
});
document.getElementById('buscadorDocs')?.addEventListener('input', aplicarFiltrosDocs);
document.getElementById('filtroTipoDoc')?.addEventListener('change', aplicarFiltrosDocs);
document.getElementById('filtroEntidadDoc')?.addEventListener('change', aplicarFiltrosDocs);

document.addEventListener('DOMContentLoaded', () => {
    toggleDestinoSubir();
    toggleDestinoVincular();
    aplicarFiltrosDocs();
});
</script>

<?php include '../Includes/footer.php'; ?>