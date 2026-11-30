<?php
require_once 'connection.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido.']);
    exit;
}

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Sesión no iniciada.']);
    exit;
}

exigirOrigenLocal(true);
exigirCSRF(true);

if (!tienePermisoVista($pdo, $_SESSION['admin_id'], '/Pages/configuracion.php', 'CREAR')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acceso denegado (HTTP 403): Sin permiso para crear cargos.']);
    exit;
}

$nombre = substr(trim($_POST['nombre'] ?? ''), 0, 100);
$cat_tipo_personal_id = intval($_POST['cat_tipo_personal_id'] ?? $_POST['tipo_personal_id'] ?? 0);
$descRaw = trim($_POST['descripcion'] ?? '');
$descripcion = substr($descRaw !== '' ? $descRaw : 'Cátedra / Función institucional.', 0, 255);

if ($nombre === '' || $cat_tipo_personal_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Datos incompletos.']);
    exit;
}

try {
    $chkTipo = $pdo->prepare("SELECT id FROM cat_tipos_personal WHERE id = ? LIMIT 1");
    $chkTipo->execute([$cat_tipo_personal_id]);
    if (!$chkTipo->fetchColumn()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Categoría de personal inválida.']);
        exit;
    }

    $chkDup = $pdo->prepare("SELECT id FROM cat_cargos_areas WHERE cat_tipo_personal_id = ? AND LOWER(nombre) = LOWER(?) LIMIT 1");
    $chkDup->execute([$cat_tipo_personal_id, $nombre]);
    if ($chkDup->fetchColumn()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'Ya existe un cargo con ese nombre en esta categoría.']);
        exit;
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO cat_cargos_areas (cat_tipo_personal_id, nombre, descripcion) VALUES (?, ?, ?)");
    $stmt->execute([$cat_tipo_personal_id, $nombre, $descripcion]);
    $id = $pdo->lastInsertId();
    registrarHistorial($pdo, 'Catálogos', 'CREAR', "Se agregó rápido un nuevo cargo: $nombre", $id);
    $pdo->commit();

    echo json_encode(['success' => true, 'id' => (int)$id, 'nombre' => $nombre]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error interno al registrar el cargo.']);
}
?>