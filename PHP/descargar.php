<?php
require_once __DIR__ . '/connection.php';

// 1. VALIDACIÓN ESTRICTA DE AUTENTICACIÓN
if (!isset($_SESSION['admin_id']) || (int)$_SESSION['admin_id'] <= 0) {
    http_response_code(401);
    header('Content-Type: text/plain; charset=utf-8');
    die('Acceso no autorizado (HTTP 401): Debes iniciar sesión para consultar documentos.');
}

$uid = (int)$_SESSION['admin_id'];
$esSuperAdmin = ((int)($_SESSION['rol_id'] ?? 0) === 1 || strcasecmp($_SESSION['rol_nombre'] ?? '', 'SuperAdmin') === 0);

// 2. OBTENER IDENTIFICADOR (id O código de archivo)
$docId  = isset($_GET['id']) ? intval($_GET['id']) : 0;
$codigo = isset($_GET['codigo']) ? trim($_GET['codigo']) : '';
$thumb  = !empty($_GET['thumb']);
$inline = !empty($_GET['inline']) || !empty($_GET['ver']) || $thumb;

if ($docId <= 0 && $codigo === '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    die('Solicitud inválida: Falta el identificador del documento.');
}

// 3. CONSULTAR METADATOS DEL DOCUMENTO EN BD (3FN)
if ($docId > 0) {
    $stmt = $pdo->prepare("
        SELECT d.*, td.clave AS tipo_clave, td.nombre AS tipo_nombre
        FROM documentos d
        JOIN cat_tipos_documentos td ON d.cat_tipo_documento_id = td.id
        WHERE d.id = ?
        LIMIT 1
    ");
    $stmt->execute([$docId]);
} else {
    $stmt = $pdo->prepare("
        SELECT d.*, td.clave AS tipo_clave, td.nombre AS tipo_nombre
        FROM documentos d
        JOIN cat_tipos_documentos td ON d.cat_tipo_documento_id = td.id
        WHERE d.codigo_archivo = ?
        LIMIT 1
    ");
    $stmt->execute([$codigo]);
}

$doc = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$doc) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    die('Documento no encontrado en el sistema.');
}

// 4. CONTROL DE ACCESO RBAC GRANULAR POR ARCO EXCLUSIVO Y TIPO DE PERSONAL
$autorizado = false;

if ($esSuperAdmin) {
    $autorizado = true;
} else {
    $tiposPermitidos = obtenerTiposPersonalPermitidos($pdo, $uid, 'LEER');
    $tieneDocsLeer   = tienePermisoVista($pdo, $uid, '/Pages/documentos.php', 'LEER');
    $verOrganigrama  = tienePermisoVista($pdo, $uid, '/Pages/organigrama.php', 'LEER');
    $verCronograma   = tienePermisoVista($pdo, $uid, '/Pages/cronograma.php', 'LEER');
    $verAsistencias  = tienePermisoVista($pdo, $uid, '/Pages/asistencias.php', 'LEER');

    $stEnlaces = $pdo->prepare("
        SELECT de.personal_id,
               de.asistencia_id,
               de.cronograma_evento_id,
               de.es_institucional,
               c.cat_tipo_personal_id,
               td.clave AS tipo_doc_clave
        FROM documentos_enlaces de
        JOIN documentos d ON de.documento_id = d.id
        JOIN cat_tipos_documentos td ON d.cat_tipo_documento_id = td.id
        LEFT JOIN personal p ON de.personal_id = p.id
        LEFT JOIN personal_cargos pc ON p.id = pc.personal_id AND pc.estado_cargo = 'Vigente'
        LEFT JOIN cat_cargos_areas c ON pc.cat_cargo_area_id = c.id
        WHERE de.documento_id = ?
    ");
    $stEnlaces->execute([$doc['id']]);
    $enlaces = $stEnlaces->fetchAll(PDO::FETCH_ASSOC);

    if (empty($enlaces)) {
        $autorizado = $tieneDocsLeer;
    } else {
        foreach ($enlaces as $enl) {
            if ((int)$enl['es_institucional'] === 1) {
                if ($tieneDocsLeer) {
                    $autorizado = true;
                    break;
                }
            } elseif ($enl['personal_id'] !== null) {
                $tPers = (int)($enl['cat_tipo_personal_id'] ?? 0);
                $catAutorizada = ($tPers > 0) ? in_array($tPers, $tiposPermitidos, true) : !empty($tiposPermitidos);
                if ($catAutorizada) {
                    $autorizado = true;
                    break;
                }
                if ($enl['tipo_doc_clave'] === 'FOT' && $verOrganigrama && $catAutorizada) {
                    $autorizado = true;
                    break;
                }
            } elseif ($enl['cronograma_evento_id'] !== null) {
                if ($verCronograma) {
                    $autorizado = true;
                    break;
                }
            } elseif ($enl['asistencia_id'] !== null) {
                if ($verAsistencias) {
                    $autorizado = true;
                    break;
                }
            }
        }
    }
}

if (!$autorizado) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    die('Acceso denegado (HTTP 403): Tu rol no posee permisos para consultar este expediente.');
}

// 5. BLINDAJE CONTRA PATH TRAVERSAL
$baseDir = realpath(dirname(__DIR__) . '/documentos');
if (!$baseDir) {
    http_response_code(500);
    die('Error de configuración del directorio de almacenamiento.');
}

$rutaFisica = $doc['ruta_archivo'];
if (!file_exists($rutaFisica)) {
    $rutaAlt = dirname(__DIR__) . '/' . ltrim(str_replace(['../', '..\\'], '', $rutaFisica), '/\\');
    if (file_exists($rutaAlt)) {
        $rutaFisica = $rutaAlt;
    }
}

$realPath = realpath($rutaFisica);
if (!$realPath || strpos($realPath, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($realPath)) {
    http_response_code(404);
    die('El archivo físico no existe en el almacenamiento.');
}

// 6. DESCIFRADO AL VUELO EN MEMORIA RAM
$contenidoPlano = desencriptarArchivoLocal($realPath);
if ($contenidoPlano === false) {
    http_response_code(500);
    die('Error criptográfico: No se pudo descifrar el archivo con la clave maestra.');
}

$mimeFinal = $doc['mime_type'] ?: 'application/octet-stream';

// 7. GENERACIÓN DE MINIATURA 100% EN MEMORIA (SIN TOCAR DISCO)
if ($thumb && strpos($mimeFinal, 'image/') === 0 && extension_loaded('gd')) {
    $srcImg = @imagecreatefromstring($contenidoPlano);
    if ($srcImg) {
        $w = imagesx($srcImg);
        $h = imagesy($srcImg);
        if ($w > 0 && $h > 0) {
            $maxDim = 150;
            $ratio = min($maxDim / $w, $maxDim / $h, 1);
            $nw = max(1, (int)round($w * $ratio));
            $nh = max(1, (int)round($h * $ratio));

            $dstImg = imagecreatetruecolor($nw, $nh);
            imagefill($dstImg, 0, 0, imagecolorallocate($dstImg, 255, 255, 255));
            imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $nw, $nh, $w, $h);

            ob_start();
            imagejpeg($dstImg, null, 75);
            $contenidoPlano = ob_get_clean();
            $mimeFinal = 'image/jpeg';

            imagedestroy($srcImg);
            imagedestroy($dstImg);
        }
    }
}

// 8. EMISIÓN SEGURA DE CABECERAS
$nombreDescarga = !empty($doc['nombre_original']) ? basename($doc['nombre_original']) : basename($realPath);
$nombreSanitizado = preg_replace('/[^a-zA-Z0-9_\-\. ]/', '_', $nombreDescarga);
$disposition = $inline ? 'inline' : 'attachment';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600, must-revalidate');
header('Content-Type: ' . $mimeFinal);
header('Content-Length: ' . strlen($contenidoPlano));
header("Content-Disposition: $disposition; filename=\"$nombreSanitizado\"; filename*=UTF-8''" . rawurlencode($nombreDescarga));

while (ob_get_level() > 0) {
    ob_end_clean();
}
echo $contenidoPlano;
exit;