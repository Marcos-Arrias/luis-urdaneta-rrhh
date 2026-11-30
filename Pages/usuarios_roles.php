<?php
require_once '../PHP/connection.php';

// 1. VERIFICACIÓN ESTRICTA: RBAC + ÚNICO SUPERADMIN REAL (rol_id = 1 EN BD)
exigirAccesoVista($pdo, '/Pages/usuarios_roles.php', 'LEER');
$uidActual = (int)($_SESSION['admin_id'] ?? 0);
$stEsSA = $pdo->prepare("SELECT COUNT(*) FROM r_usuario_rol WHERE usuario_id = ? AND rol_id = 1");
$stEsSA->execute([$uidActual]);

if ((int)($_SESSION['rol_id'] ?? 0) !== 1 || (int)$stEsSA->fetchColumn() === 0) {
    http_response_code(403);
    include '../Includes/header.php';
    include '../Includes/sidebar.php';
    echo '<div class="alert alert-danger shadow-sm p-4 text-center rounded-4 mt-5">
            <i class="bi bi-shield-lock-fill fs-1 d-block mb-2"></i>
            <h4>Acceso Exclusivo de SuperAdmin (HTTP 403)</h4>
            <p class="mb-0">Solo el SuperAdministrador único tiene autorización para administrar cuentas de usuario y roles.</p>
          </div>';
    include '../Includes/footer.php';
    exit;
}

// Identificar al único SuperAdmin del sistema
$superAdminUid = (int)($pdo->query("SELECT usuario_id FROM r_usuario_rol WHERE rol_id = 1 ORDER BY usuario_id ASC LIMIT 1")->fetchColumn() ?: 1);

$reglasVistas = [
    '/Pages/dashboard.php'       => ['desc' => 'Ver estadísticas, gráficos y resúmenes del día',     'perms' => ['LEER']],
    '/Pages/personal.php?tipo=1' => ['desc' => 'Gestionar expedientes del personal docente',         'perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR']],
    '/Pages/personal.php?tipo=2' => ['desc' => 'Gestionar expedientes del personal administrativo',  'perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR']],
    '/Pages/personal.php?tipo=3' => ['desc' => 'Gestionar expedientes del personal obrero',          'perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR']],
    '/Pages/organigrama.php'     => ['desc' => 'Construir jerarquía visual y descargar organigrama', 'perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR', 'EXPORTAR']],
    '/Pages/calendario.php'      => ['desc' => 'Asignar y modificar turnos de horarios semanales',   'perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR']],
    '/Pages/asistencias.php'     => ['desc' => 'Registrar entradas, salidas e inasistencias',        'perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR']],
    '/Pages/cronograma.php'      => ['desc' => 'Programar actividades y convocar participantes',     'perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR']],
    '/Pages/documentos.php'      => ['desc' => 'Subir, previsualizar y asociar documentos digitales','perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR']],
    '/Pages/historial.php'       => ['desc' => 'Consultar el registro histórico de movimientos',     'perms' => ['LEER']],
    '/Pages/configuracion.php'   => ['desc' => 'Ajustes visuales, atajos y gestión de cargos',       'perms' => ['LEER', 'CREAR', 'ELIMINAR']],
    '/PHP/exportar.php'          => ['desc' => 'Descargar listados en Excel, PDF, Word e Imagen',    'perms' => ['EXPORTAR']],
    '/PHP/importar.php'          => ['desc' => 'Cargar listados desde Excel o copias de seguridad',  'perms' => ['CREAR']]
];

// =========================================================================
// 2. PROCESAMIENTO DE FORMULARIOS (CSRF + REGLA SUPERADMIN ÚNICO + ACID)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCSRF();
    $accion = $_POST['accion'] ?? '';

    try {
        $pdo->beginTransaction();

        if ($accion === 'crear_usuario') {
            $nombre = substr(trim($_POST['nombre'] ?? ''), 0, 100);
            $email  = strtolower(substr(trim($_POST['email'] ?? ''), 0, 120));
            $pass   = $_POST['password'] ?? '';
            $rol_id = intval($_POST['rol_id'] ?? 0);
            $activo = isset($_POST['activo']) ? 1 : 0;

            // Bloquear creación de otro SuperAdmin
            $yaExisteSA = ((int)$pdo->query("SELECT COUNT(*) FROM r_usuario_rol WHERE rol_id = 1")->fetchColumn() > 0);
            if ($rol_id === 1 && $yaExisteSA) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=superadmin_unico#tab-usuarios");
                exit;
            }

            if (strlen($nombre) < 3 || $rol_id <= 0) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=datos_incompletos#tab-usuarios");
                exit;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=email_invalido#tab-usuarios");
                exit;
            }
            if (strlen($pass) < 6) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=pass_corta#tab-usuarios");
                exit;
            }

            $chkRol = $pdo->prepare("SELECT id, nombre_rol FROM rol WHERE id = ? LIMIT 1");
            $chkRol->execute([$rol_id]);
            $rolRow = $chkRol->fetch();
            if (!$rolRow) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=datos_incompletos#tab-usuarios");
                exit;
            }
            if ((int)$rolRow['id'] === 1 || strcasecmp($rolRow['nombre_rol'], 'SuperAdmin') === 0) {
                if ($yaExisteSA) {
                    $pdo->rollBack();
                    header("Location: usuarios_roles.php?msg=superadmin_unico#tab-usuarios");
                    exit;
                }
            }

            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO usuario (nombre, email, password_hash, activo) VALUES (?, ?, ?, ?)")
                ->execute([$nombre, $email, $hash, $activo]);
            $uidNuevo = $pdo->lastInsertId();

            $pdo->prepare("INSERT INTO r_usuario_rol (usuario_id, rol_id) VALUES (?, ?)")
                ->execute([$uidNuevo, $rol_id]);

            registrarHistorial($pdo, 'usuario', 'CREAR', "Creó la cuenta de usuario '$nombre' <$email> (Rol #$rol_id).", $uidNuevo);
            $pdo->commit();
            header("Location: usuarios_roles.php?msg=usr_creado#tab-usuarios");
            exit;
        }
        elseif ($accion === 'editar_usuario') {
            $uidEdit = intval($_POST['id'] ?? 0);
            $nombre  = substr(trim($_POST['nombre'] ?? ''), 0, 100);
            $email   = strtolower(substr(trim($_POST['email'] ?? ''), 0, 120));
            $pass    = $_POST['password'] ?? '';
            $rol_id  = intval($_POST['rol_id'] ?? 0);
            $activo  = isset($_POST['activo']) ? 1 : 0;

            $esSuperAdminUnico = ($uidEdit === $superAdminUid || $uidEdit === 1);

            if ($uidEdit === $uidActual || $esSuperAdminUnico) {
                $activo = 1;
            }
            if ($esSuperAdminUnico) {
                $rol_id = 1;
            } elseif ($rol_id === 1) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=superadmin_unico#tab-usuarios");
                exit;
            }

            if ($uidEdit <= 0 || strlen($nombre) < 3 || $rol_id <= 0) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=datos_incompletos#tab-usuarios");
                exit;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=email_invalido#tab-usuarios");
                exit;
            }
            if ($pass !== '' && strlen($pass) < 6) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=pass_corta#tab-usuarios");
                exit;
            }

            $chkRol = $pdo->prepare("SELECT id, nombre_rol FROM rol WHERE id = ? LIMIT 1");
            $chkRol->execute([$rol_id]);
            $rolRow = $chkRol->fetch();
            if (!$rolRow) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=datos_incompletos#tab-usuarios");
                exit;
            }
            if (!$esSuperAdminUnico && ((int)$rolRow['id'] === 1 || strcasecmp($rolRow['nombre_rol'], 'SuperAdmin') === 0)) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=superadmin_unico#tab-usuarios");
                exit;
            }

            $stmtOld = $pdo->prepare("SELECT u.activo, ur.rol_id FROM usuario u LEFT JOIN r_usuario_rol ur ON u.id = ur.usuario_id WHERE u.id = ? LIMIT 1");
            $stmtOld->execute([$uidEdit]);
            $estadoPrevio = $stmtOld->fetch();

            if ($pass !== '') {
                $hash = password_hash($pass, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE usuario SET nombre = ?, email = ?, password_hash = ?, activo = ? WHERE id = ?")
                    ->execute([$nombre, $email, $hash, $activo, $uidEdit]);
            } else {
                $pdo->prepare("UPDATE usuario SET nombre = ?, email = ?, activo = ? WHERE id = ?")
                    ->execute([$nombre, $email, $activo, $uidEdit]);
            }

            $pdo->prepare("DELETE FROM r_usuario_rol WHERE usuario_id = ?")->execute([$uidEdit]);
            $pdo->prepare("INSERT INTO r_usuario_rol (usuario_id, rol_id) VALUES (?, ?)")->execute([$uidEdit, $rol_id]);

            if ($uidEdit !== $uidActual) {
                $cambioClave = ($pass !== '');
                $cambioRol   = ($estadoPrevio && (int)$estadoPrevio['rol_id'] !== $rol_id);
                if ($activo === 0 || $cambioClave || $cambioRol) {
                    $pdo->prepare("DELETE FROM sesiones_usuarios WHERE usuario_id = ?")->execute([$uidEdit]);
                }
            }

            registrarHistorial($pdo, 'usuario', 'ACTUALIZAR', "Actualizó la cuenta '$nombre' <$email> (Rol #$rol_id, Activo: $activo).", $uidEdit);
            $pdo->commit();
            header("Location: usuarios_roles.php?msg=usr_editado#tab-usuarios");
            exit;
        }
        elseif ($accion === 'eliminar_usuario') {
            $uidDel = intval($_POST['id'] ?? 0);
            if ($uidDel === $uidActual || $uidDel === $superAdminUid || $uidDel === 1 || $uidDel <= 0) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=usr_protegido#tab-usuarios");
                exit;
            }
            $pdo->prepare("DELETE FROM sesiones_usuarios WHERE usuario_id = ?")->execute([$uidDel]);
            $pdo->prepare("DELETE FROM usuario WHERE id = ?")->execute([$uidDel]);
            registrarHistorial($pdo, 'usuario', 'ELIMINAR', "Eliminó la cuenta de usuario #$uidDel.", $uidDel);
            $pdo->commit();
            header("Location: usuarios_roles.php?msg=usr_eliminado#tab-usuarios");
            exit;
        }
        elseif ($accion === 'crear_rol' || $accion === 'editar_rol') {
            $nombreRol = substr(trim($_POST['nombre_rol'] ?? ''), 0, 50);
            $descRol   = substr(trim($_POST['descripcion'] ?? ''), 0, 255);
            $rolId     = intval($_POST['id'] ?? 0);

            if ($nombreRol === '') {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=datos_incompletos#tab-roles");
                exit;
            }

            $nombreNorm = preg_replace('/[^a-z0-9]/', '', mb_strtolower($nombreRol, 'UTF-8'));
            if ($accion === 'crear_rol' && $nombreNorm === 'superadmin') {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=superadmin_unico#tab-roles");
                exit;
            }
            if ($accion === 'editar_rol' && $rolId !== 1 && $nombreNorm === 'superadmin') {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=superadmin_unico#tab-roles");
                exit;
            }

            if ($accion === 'crear_rol') {
                $pdo->prepare("INSERT INTO rol (nombre_rol, descripcion) VALUES (?, ?)")->execute([$nombreRol, $descRol]);
                $rolId = (int)$pdo->lastInsertId();
                $verb = 'CREAR';
                $msgDest = 'rol_creado';
            } else {
                if ($rolId <= 0) {
                    $pdo->rollBack();
                    header("Location: usuarios_roles.php?msg=datos_incompletos#tab-roles");
                    exit;
                }
                if ($rolId === 1) {
                    $nombreRol = 'SuperAdmin';
                }
                $pdo->prepare("UPDATE rol SET nombre_rol = ?, descripcion = ? WHERE id = ?")->execute([$nombreRol, $descRol, $rolId]);
                $pdo->prepare("DELETE FROM r_modulo_rol WHERE rol_id = ?")->execute([$rolId]);
                $verb = 'ACTUALIZAR';
                $msgDest = 'rol_editado';
            }

            $modulosValidos = array_flip($pdo->query("SELECT id FROM modulo")->fetchAll(PDO::FETCH_COLUMN));
            $permisosMap    = [];
            foreach ($pdo->query("SELECT id, nombre_permiso FROM permisos")->fetchAll() as $pm) {
                $permisosMap[(int)$pm['id']] = $pm['nombre_permiso'];
            }
            $vistasMap = [];
            $vistaAdminRolesId = 0;
            $vistaAdminModId   = 3;
            foreach ($pdo->query("SELECT id, modulo_id, ruta_acceso FROM vistas")->fetchAll() as $vs) {
                $vistasMap[(int)$vs['id']] = [
                    'modulo_id'   => (int)$vs['modulo_id'],
                    'ruta_acceso' => $vs['ruta_acceso']
                ];
                if ($vs['ruta_acceso'] === '/Pages/usuarios_roles.php') {
                    $vistaAdminRolesId = (int)$vs['id'];
                    $vistaAdminModId   = (int)$vs['modulo_id'];
                }
            }

            $modulosHabilitados = array_map('intval', $_POST['modulos_habilitados'] ?? []);
            $permisosVista = $_POST['permisos_vista'] ?? [];

            foreach ($permisosVista as $vId => $pArr) {
                $mId = $vistasMap[intval($vId)]['modulo_id'] ?? null;
                if ($mId && !empty($pArr) && !in_array($mId, $modulosHabilitados, true)) {
                    $modulosHabilitados[] = $mId;
                }
            }
            if ($rolId === 1 && !in_array($vistaAdminModId, $modulosHabilitados, true)) {
                $modulosHabilitados[] = $vistaAdminModId;
            }
            $modulosHabilitados = array_unique(array_filter($modulosHabilitados, fn($m) => isset($modulosValidos[$m])));

            $rmrPorModulo = [];
            $stmtRmr = $pdo->prepare("INSERT INTO r_modulo_rol (rol_id, modulo_id, habilitado) VALUES (?, ?, 1)");
            foreach ($modulosHabilitados as $mId) {
                $stmtRmr->execute([$rolId, $mId]);
                $rmrPorModulo[$mId] = (int)$pdo->lastInsertId();
            }

            $stmtVp = $pdo->prepare("INSERT IGNORE INTO vistas_permiso (r_modulo_rol_id, vista_id, permiso_id, permitido) VALUES (?, ?, ?, 1)");
            foreach ($permisosVista as $vIdRaw => $pIds) {
                $vId = intval($vIdRaw);
                if (!isset($vistasMap[$vId]) || $vId === $vistaAdminRolesId) continue;
                $mId   = $vistasMap[$vId]['modulo_id'];
                $rutaV = $vistasMap[$vId]['ruta_acceso'];
                $permsPermitidosVista = $reglasVistas[$rutaV]['perms'] ?? [];

                if (isset($rmrPorModulo[$mId]) && is_array($pIds)) {
                    $rmrId = $rmrPorModulo[$mId];
                    foreach ($pIds as $pIdRaw) {
                        $pId = intval($pIdRaw);
                        if (isset($permisosMap[$pId]) && in_array($permisosMap[$pId], $permsPermitidosVista, true)) {
                            $stmtVp->execute([$rmrId, $vId, $pId]);
                        }
                    }
                }
            }

            if ($rolId === 1 && $vistaAdminRolesId > 0 && isset($rmrPorModulo[$vistaAdminModId])) {
                foreach (array_keys($permisosMap) as $pIdSA) {
                    $stmtVp->execute([$rmrPorModulo[$vistaAdminModId], $vistaAdminRolesId, $pIdSA]);
                }
            }

            registrarHistorial($pdo, 'rol', $verb, "Configuró el rol '$nombreRol' con sus permisos.", $rolId);
            $pdo->commit();
            header("Location: usuarios_roles.php?msg=$msgDest#tab-roles");
            exit;
        }
        elseif ($accion === 'eliminar_rol') {
            $rolDel = intval($_POST['id'] ?? 0);
            if ($rolDel === 1 || $rolDel <= 0) {
                $pdo->rollBack();
                header("Location: usuarios_roles.php?msg=rol_protegido#tab-roles");
                exit;
            }
            $pdo->prepare("DELETE FROM rol WHERE id = ?")->execute([$rolDel]);
            registrarHistorial($pdo, 'rol', 'ELIMINAR', "Eliminó el rol #$rolDel.", $rolDel);
            $pdo->commit();
            header("Location: usuarios_roles.php?msg=rol_eliminado#tab-roles");
            exit;
        }
        $pdo->rollBack();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e->getCode() == 23000) {
            if ($accion === 'eliminar_rol') {
                header("Location: usuarios_roles.php?msg=rol_en_uso#tab-roles");
                exit;
            }
            header("Location: usuarios_roles.php?msg=duplicado");
            exit;
        }
        die("Error DB: " . htmlspecialchars($e->getMessage()));
    }
}

// =========================================================================
// 3. CONSULTAS PARA TABLAS Y MATRIZ (USANDO FK vistas.modulo_id DE BD)
// =========================================================================
$usuarios = $pdo->query("
    SELECT u.id, u.nombre, u.email, u.activo, u.fecha_creacion, r.id AS rol_id, r.nombre_rol
    FROM usuario u
    LEFT JOIN r_usuario_rol rur ON u.id = rur.usuario_id
    LEFT JOIN rol r ON rur.rol_id = r.id
    ORDER BY u.id ASC
")->fetchAll();

$roles = $pdo->query("
    SELECT r.*,
           (SELECT COUNT(*) FROM r_usuario_rol rur WHERE rur.rol_id = r.id) AS total_usuarios,
           (SELECT COUNT(*) FROM r_modulo_rol rmr WHERE rmr.rol_id = r.id AND rmr.habilitado = 1) AS total_modulos,
           (SELECT COUNT(*) FROM vistas_permiso vp JOIN r_modulo_rol rmr ON vp.r_modulo_rol_id = rmr.id WHERE rmr.rol_id = r.id AND vp.permitido = 1) AS total_permisos
    FROM rol r
    ORDER BY r.id ASC
")->fetchAll();

$modulosCat  = $pdo->query("SELECT * FROM modulo ORDER BY orden ASC")->fetchAll();
$vistasCat   = $pdo->query("SELECT * FROM vistas WHERE ruta_acceso <> '/Pages/usuarios_roles.php' ORDER BY id ASC")->fetchAll();
$permisosCat = $pdo->query("SELECT * FROM permisos ORDER BY id ASC")->fetchAll();

$vistasAgrupadas = [];
foreach ($vistasCat as $v) {
    $vistasAgrupadas[(int)$v['modulo_id']][] = $v;
}

$modulosPorRol = [];
foreach ($pdo->query("SELECT rol_id, modulo_id FROM r_modulo_rol WHERE habilitado = 1")->fetchAll() as $rm) {
    $modulosPorRol[$rm['rol_id']][] = (int)$rm['modulo_id'];
}
$permisosPorRol = [];
foreach ($pdo->query("SELECT rmr.rol_id, vp.vista_id, vp.permiso_id FROM vistas_permiso vp JOIN r_modulo_rol rmr ON vp.r_modulo_rol_id = rmr.id WHERE vp.permitido = 1")->fetchAll() as $vp) {
    $permisosPorRol[$vp['rol_id']][$vp['vista_id']][] = (int)$vp['permiso_id'];
}

include '../Includes/header.php';
include '../Includes/sidebar.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-shield-lock-fill me-2 text-primary"></i> Usuarios y Control de Roles</h2>
        <p class="text-muted small mb-0">Administración de cuentas y permisos RBAC. El rol SuperAdmin es único en el sistema.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalRol" onclick="limpiarModalRol()">
            <i class="bi bi-shield-plus me-1"></i> Nuevo Rol
        </button>
        <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalUsuario" onclick="limpiarModalUsuario()">
            <i class="bi bi-person-plus-fill me-1"></i> Nuevo Usuario
        </button>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php
    $alertas = [
        'usr_creado'       => ['success', 'Cuenta de usuario creada y asignada al rol exitosamente.'],
        'usr_editado'      => ['info',    'Cuenta de usuario y rol actualizados correctamente.'],
        'usr_eliminado'    => ['success', 'Cuenta de usuario eliminada.'],
        'usr_protegido'    => ['warning', 'No puedes eliminar la cuenta del SuperAdmin único ni tu propia sesión activa.'],
        'superadmin_unico' => ['danger',  'Operación denegada: El SuperAdmin es único y no se pueden crear ni asignar otros SuperAdmins.'],
        'rol_creado'       => ['success', 'Rol creado con sus permisos configurados.'],
        'rol_editado'      => ['info',    'Permisos del rol actualizados correctamente.'],
        'rol_eliminado'    => ['success', 'Rol eliminado correctamente.'],
        'rol_protegido'    => ['warning', 'El rol SuperAdmin es el rol principal del sistema y no puede eliminarse.'],
        'rol_en_uso'       => ['danger',  'Operación bloqueada: No puedes eliminar un rol que tiene usuarios asignados.'],
        'duplicado'        => ['danger',  'Ya existe un usuario (nombre o correo) o rol con esos datos.'],
        'email_invalido'   => ['warning', 'Ingresa un correo electrónico institucional válido.'],
        'pass_corta'       => ['warning', 'La contraseña debe tener al menos 6 caracteres.'],
        'datos_incompletos'=> ['warning', 'Completa todos los campos obligatorios (usuario mínimo 3 caracteres).']
    ];
    if (isset($alertas[$_GET['msg']])): $al = $alertas[$_GET['msg']]; ?>
        <div class="alert alert-<?= $al[0] ?> alert-dismissible fade show shadow-sm">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $al[1] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<ul class="nav nav-pills mb-4 gap-2" id="seguridadTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#tab-usuarios" type="button">
            <i class="bi bi-people-fill me-1"></i> Cuentas de Usuario (<?= count($usuarios) ?>)
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-roles" type="button">
            <i class="bi bi-diagram-2-fill me-1"></i> Roles y Permisos (<?= count($roles) ?>)
        </button>
    </li>
</ul>

<div class="tab-content">

    <!-- PESTAÑA 1: CUENTAS DE USUARIO -->
    <div class="tab-pane fade show active" id="tab-usuarios">
        <div class="card shadow-sm border-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th class="ps-4">Usuario</th>
                            <th>Correo Institucional</th>
                            <th>Rol Asignado</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Fecha Registro</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): 
                            $esSA = ((int)$u['id'] === $superAdminUid || (int)$u['rol_id'] === 1);
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-thumb me-3 <?= $esSA ? 'bg-dark border-warning' : 'bg-primary' ?> text-white d-flex align-items-center justify-content-center fw-bold">
                                        <?= mb_strtoupper(mb_substr($u['nombre'], 0, 2, 'UTF-8'), 'UTF-8') ?>
                                    </div>
                                    <div>
                                        <span class="fw-bold d-block"><?= htmlspecialchars($u['nombre']) ?></span>
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            <?php if ($esSA): ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.65rem;">
                                                    <i class="bi bi-lock-fill me-1"></i>SuperAdmin Único
                                                </span>
                                            <?php endif; ?>
                                            <?php if ((int)$u['id'] === $uidActual): ?>
                                                <span class="badge bg-info-subtle text-info-emphasis border" style="font-size: 0.65rem;">Tu sesión actual</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="small text-muted">
                                <i class="bi bi-envelope me-1 text-primary"></i><?= htmlspecialchars($u['email'] ?? '') ?>
                            </td>
                            <td>
                                <span class="badge <?= $esSA ? 'bg-primary text-white' : 'bg-primary-subtle text-primary border border-primary-subtle' ?> rounded-pill px-3 py-1 fw-bold">
                                    <i class="bi bi-shield-check me-1"></i> <?= htmlspecialchars($u['nombre_rol'] ?? 'Sin Rol') ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ((int)$u['activo'] === 1): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3">Bloqueado</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center small text-muted"><?= date('d/m/Y', strtotime($u['fecha_creacion'])) ?></td>
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-sm btn-icon-theme text-warning rounded-circle me-1" onclick='editarUsuario(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8') ?>)' title="Editar usuario">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if ((int)$u['id'] !== $uidActual && !$esSA && (int)$u['id'] !== 1): ?>
                                <form action="" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar permanentemente esta cuenta de usuario?');">
                                    <?= campoCSRF() ?>
                                    <input type="hidden" name="accion" value="eliminar_usuario">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-icon-theme text-danger rounded-circle" title="Eliminar usuario"><i class="bi bi-trash"></i></button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PESTAÑA 2: ROLES Y PERMISOS -->
    <div class="tab-pane fade" id="tab-roles">
        <div class="row g-3">
            <?php foreach ($roles as $r): 
                $modsRol  = $modulosPorRol[$r['id']] ?? [];
                $permsRol = $permisosPorRol[$r['id']] ?? [];
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100 border-top border-4 <?= $r['id'] == 1 ? 'border-primary' : 'border-info' ?>">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="fw-bold mb-0"><i class="bi bi-shield-fill me-2 text-primary"></i><?= htmlspecialchars($r['nombre_rol']) ?></h5>
                                <span class="badge bg-body-secondary text-body border rounded-pill"><?= $r['total_usuarios'] ?> usuario(s)</span>
                            </div>
                            <p class="small text-muted mb-3"><?= htmlspecialchars($r['descripcion'] ?: 'Sin descripción') ?></p>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                    <i class="bi bi-grid-fill me-1"></i> <?= $r['total_modulos'] ?> / <?= count($modulosCat) ?> Módulos
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-key-fill me-1"></i> <?= $r['total_permisos'] ?> Permisos
                                </span>
                                <?php if ((int)$r['id'] === 1): ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                    <i class="bi bi-lock-fill me-1"></i> Rol Único
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-flex gap-2 pt-3 border-top">
                            <button type="button" class="btn btn-sm btn-outline-primary flex-fill fw-bold rounded-pill"
                                onclick='editarRol(<?= htmlspecialchars(json_encode([
                                    "id" => $r["id"],
                                    "nombre_rol" => $r["nombre_rol"],
                                    "descripcion" => $r["descripcion"],
                                    "modulos" => $modsRol,
                                    "permisos" => $permsRol
                                ]), ENT_QUOTES, 'UTF-8') ?>)'>
                                <i class="bi bi-sliders me-1"></i> Configurar Permisos
                            </button>
                            <?php if ((int)$r['id'] !== 1): ?>
                            <form action="" method="POST" onsubmit="return confirm('¿Seguro que desea eliminar este rol?');">
                                <?= campoCSRF() ?>
                                <input type="hidden" name="accion" value="eliminar_rol">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Eliminar rol">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<!-- MODAL: CREAR / EDITAR CUENTA DE USUARIO -->
<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="usrModalTitulo"><i class="bi bi-person-plus-fill me-2"></i>Nueva Cuenta de Usuario</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary">
                <?= campoCSRF() ?>
                <input type="hidden" name="accion" id="usr_accion" value="crear_usuario">
                <input type="hidden" name="id" id="usr_id">

                <div class="mb-3">
                    <label class="form-label small fw-bold">Nombre de Usuario (Para ingresar)</label>
                    <input type="text" name="nombre" id="usr_nombre" class="form-control" minlength="3" maxlength="100" placeholder="Ej: secretaria_ana" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Correo Electrónico Institucional</label>
                    <input type="email" name="email" id="usr_email" class="form-control" maxlength="120" placeholder="Ej: ana@urdaneta.edu.ve" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Contraseña <span id="usr_pass_hint" class="text-muted fw-normal d-none">(dejar vacío para conservar actual)</span></label>
                    <input type="password" name="password" id="usr_password" class="form-control" minlength="6" placeholder="Mínimo 6 caracteres" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Rol Asignado</label>
                    <select name="rol_id" id="usr_rol_id" class="form-select fw-bold" required>
                        <option value="">Seleccione un rol...</option>
                        <?php foreach ($roles as $r): ?>
                            <?php if ((int)$r['id'] === 1): ?>
                                <option value="1" id="optRolSuperAdmin" class="d-none" disabled>SuperAdmin (Único)</option>
                            <?php else: ?>
                                <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['nombre_rol']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted d-block mt-1" id="usr_rol_hint">El rol SuperAdmin es único y no puede asignarse a nuevas cuentas.</small>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="activo" id="usr_activo" checked style="cursor:pointer;">
                    <label class="form-check-label small fw-bold" for="usr_activo">Cuenta Activa (Permitir ingreso)</label>
                </div>
            </div>
            <div class="modal-footer bg-body border-top">
                <button type="submit" class="btn btn-primary w-100 fw-bold">Guardar Usuario</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: CREAR / EDITAR ROL CON PERMISOS POR PANTALLA -->
<div class="modal fade" id="modalRol" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form action="" method="POST" class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="rolModalTitulo"><i class="bi bi-shield-plus me-2 text-info"></i>Configurar Rol y Permisos</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-body-tertiary p-4">
                <?= campoCSRF() ?>
                <input type="hidden" name="accion" id="rol_accion" value="crear_rol">
                <input type="hidden" name="id" id="rol_id">

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Nombre del Rol</label>
                                <input type="text" name="nombre_rol" id="rol_nombre" class="form-control fw-bold" maxlength="50" placeholder="Ej: Coordinador Docente" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">Descripción de Responsabilidades</label>
                                <input type="text" name="descripcion" id="rol_descripcion" class="form-control" maxlength="255" placeholder="Ej: Puede gestionar docentes y asistencias sin borrar registros">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-grid-3x3-gap-fill me-2"></i>Permisos por Sección y Pantalla</h6>
                        <small class="text-muted">Solo se muestran las acciones válidas para cada pantalla. La gestión de Usuarios y Roles es exclusiva del SuperAdmin.</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-success fw-bold rounded-pill px-3" onclick="aplicarPresetMatriz('todo')">Marcar Todo</button>
                        <button type="button" class="btn btn-sm btn-outline-info fw-bold rounded-pill px-3" onclick="aplicarPresetMatriz('lectura')">Solo Lectura</button>
                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3" onclick="aplicarPresetMatriz('limpiar')">Limpiar</button>
                    </div>
                </div>

                <?php foreach ($modulosCat as $mod): 
                    $vistasDelMod = $vistasAgrupadas[(int)$mod['id']] ?? [];
                ?>
                <div class="card border-0 shadow-sm mb-3 overflow-hidden modulo-card-matriz" data-modulo-id="<?= (int)$mod['id'] ?>">
                    <div class="card-header bg-body d-flex flex-wrap justify-content-between align-items-center py-3 px-3 border-bottom">
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input chk-modulo-habilitado" type="checkbox" name="modulos_habilitados[]" value="<?= (int)$mod['id'] ?>" id="mod_hab_<?= (int)$mod['id'] ?>" style="cursor:pointer;" onchange="toggleModuloMatriz(<?= (int)$mod['id'] ?>, this.checked)">
                            <label class="form-check-label fw-bold fs-6 ms-1" for="mod_hab_<?= (int)$mod['id'] ?>" style="cursor:pointer;">
                                <i class="bi <?= htmlspecialchars($mod['icono']) ?> text-primary me-1"></i> Bloque: <?= htmlspecialchars($mod['nombre_modulo']) ?>
                            </label>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary" onclick="marcarModuloCompleto(<?= (int)$mod['id'] ?>, true)">Todo el bloque</button>
                            <button type="button" class="btn btn-outline-secondary" onclick="marcarModuloCompleto(<?= (int)$mod['id'] ?>, false)">Solo ver</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th class="ps-4" style="min-width: 260px;">Pantalla / Función</th>
                                    <?php foreach ($permisosCat as $perm): ?>
                                        <th class="text-center" style="width: 105px;"><?= htmlspecialchars($perm['nombre_permiso']) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vistasDelMod as $v): 
                                    $regla = $reglasVistas[$v['ruta_acceso']] ?? ['desc' => '', 'perms' => ['LEER', 'CREAR', 'EDITAR', 'ELIMINAR']];
                                    $permsValidos = $regla['perms'];
                                ?>
                                <tr>
                                    <td class="ps-4 py-2">
                                        <div class="fw-bold small"><i class="bi <?= htmlspecialchars($v['descripcion'] ?: 'bi-window') ?> me-2 text-primary"></i><?= htmlspecialchars($v['nombre_vista']) ?></div>
                                        <?php if (!empty($regla['desc'])): ?>
                                            <small class="text-muted" style="font-size: 0.74rem;"><?= htmlspecialchars($regla['desc']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <?php foreach ($permisosCat as $perm): 
                                        $aplica = in_array($perm['nombre_permiso'], $permsValidos);
                                    ?>
                                        <td class="text-center">
                                            <?php if ($aplica): ?>
                                                <input class="form-check-input chk-permiso-vista"
                                                       type="checkbox"
                                                       name="permisos_vista[<?= (int)$v['id'] ?>][]"
                                                       value="<?= (int)$perm['id'] ?>"
                                                       data-modulo="<?= (int)$mod['id'] ?>"
                                                       data-vista="<?= (int)$v['id'] ?>"
                                                       data-permiso-nombre="<?= htmlspecialchars($perm['nombre_permiso']) ?>"
                                                       style="cursor:pointer;"
                                                       onchange="onCambioPermisoVista(this)">
                                            <?php else: ?>
                                                <span class="text-muted opacity-50">—</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endforeach; ?>

            </div>
            <div class="modal-footer bg-body border-top">
                <button type="submit" class="btn btn-primary w-100 fw-bold py-2">Guardar Rol y Permisos</button>
            </div>
        </form>
    </div>
</div>

<script>
const SESION_ACTUAL_UID = <?= $uidActual ?>;
const SUPERADMIN_UID = <?= $superAdminUid ?>;

function limpiarModalUsuario() {
    document.getElementById('usrModalTitulo').innerHTML = '<i class="bi bi-person-plus-fill me-2"></i>Nueva Cuenta de Usuario';
    document.getElementById('usr_accion').value = 'crear_usuario';
    document.getElementById('usr_id').value = '';
    document.getElementById('usr_nombre').value = '';
    document.getElementById('usr_email').value = '';
    document.getElementById('usr_password').value = '';
    document.getElementById('usr_password').required = true;
    document.getElementById('usr_pass_hint').classList.add('d-none');

    const optSA = document.getElementById('optRolSuperAdmin');
    if (optSA) {
        optSA.classList.add('d-none');
        optSA.disabled = true;
    }

    const selRol = document.getElementById('usr_rol_id');
    selRol.value = '';
    selRol.disabled = false;
    document.getElementById('usr_rol_hint').innerText = 'El rol SuperAdmin es único y no puede asignarse a nuevas cuentas.';

    document.getElementById('usr_activo').checked = true;
    document.getElementById('usr_activo').disabled = false;
}

function editarUsuario(u) {
    document.getElementById('usrModalTitulo').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Editar Cuenta de Usuario';
    document.getElementById('usr_accion').value = 'editar_usuario';
    document.getElementById('usr_id').value = u.id;
    document.getElementById('usr_nombre').value = u.nombre;
    document.getElementById('usr_email').value = u.email || '';
    document.getElementById('usr_password').value = '';
    document.getElementById('usr_password').required = false;
    document.getElementById('usr_pass_hint').classList.remove('d-none');

    const uid = parseInt(u.id, 10);
    const esSuperAdminUnico = (uid === SUPERADMIN_UID || uid === 1 || parseInt(u.rol_id, 10) === 1);
    const esProtegido = (esSuperAdminUnico || uid === SESION_ACTUAL_UID);

    const optSA = document.getElementById('optRolSuperAdmin');
    const selRol = document.getElementById('usr_rol_id');
    const hintRol = document.getElementById('usr_rol_hint');

    if (esSuperAdminUnico) {
        if (optSA) {
            optSA.classList.remove('d-none');
            optSA.disabled = false;
        }
        selRol.value = '1';
        selRol.disabled = true;
        hintRol.innerText = 'Cuenta única de SuperAdmin protegida (no puede degradarse).';
    } else {
        if (optSA) {
            optSA.classList.add('d-none');
            optSA.disabled = true;
        }
        selRol.disabled = false;
        selRol.value = u.rol_id || '';
        hintRol.innerText = 'El rol SuperAdmin es único y no puede asignarse a otras cuentas.';
    }

    document.getElementById('usr_activo').checked = (parseInt(u.activo, 10) === 1);
    document.getElementById('usr_activo').disabled = esProtegido;
    new bootstrap.Modal(document.getElementById('modalUsuario')).show();
}

function limpiarModalRol() {
    document.getElementById('rolModalTitulo').innerHTML = '<i class="bi bi-shield-plus me-2 text-info"></i>Nuevo Rol y Permisos';
    document.getElementById('rol_accion').value = 'crear_rol';
    document.getElementById('rol_id').value = '';
    document.getElementById('rol_nombre').value = '';
    document.getElementById('rol_nombre').readOnly = false;
    document.getElementById('rol_descripcion').value = '';
    aplicarPresetMatriz('limpiar');
}

function editarRol(r) {
    document.getElementById('rolModalTitulo').innerHTML = '<i class="bi bi-sliders me-2 text-info"></i>Configurar Permisos: ' + r.nombre_rol;
    document.getElementById('rol_accion').value = 'editar_rol';
    document.getElementById('rol_id').value = r.id;
    document.getElementById('rol_nombre').value = r.nombre_rol;
    document.getElementById('rol_nombre').readOnly = (parseInt(r.id, 10) === 1);
    document.getElementById('rol_descripcion').value = r.descripcion || '';

    aplicarPresetMatriz('limpiar');

    (r.modulos || []).forEach(mId => {
        const chkMod = document.getElementById('mod_hab_' + mId);
        if (chkMod) chkMod.checked = true;
    });

    if (r.permisos) {
        Object.keys(r.permisos).forEach(vId => {
            (r.permisos[vId] || []).forEach(pId => {
                const chk = document.querySelector(`.chk-permiso-vista[data-vista="${vId}"][value="${pId}"]`);
                if (chk) chk.checked = true;
            });
        });
    }

    new bootstrap.Modal(document.getElementById('modalRol')).show();
}

function onCambioPermisoVista(chk) {
    const mId = chk.dataset.modulo;
    const vId = chk.dataset.vista;
    const pNom = chk.dataset.permisoNombre;

    if (chk.checked) {
        const chkMod = document.getElementById('mod_hab_' + mId);
        if (chkMod) chkMod.checked = true;
        if (pNom !== 'LEER') {
            const chkLeer = document.querySelector(`.chk-permiso-vista[data-vista="${vId}"][data-permiso-nombre="LEER"]`);
            if (chkLeer) chkLeer.checked = true;
        }
    } else if (pNom === 'LEER') {
        document.querySelectorAll(`.chk-permiso-vista[data-vista="${vId}"]`).forEach(c => c.checked = false);
    }
}

function toggleModuloMatriz(mId, activo) {
    if (!activo) {
        document.querySelectorAll(`.chk-permiso-vista[data-modulo="${mId}"]`).forEach(c => c.checked = false);
    }
}

function marcarModuloCompleto(mId, todo) {
    const chkMod = document.getElementById('mod_hab_' + mId);
    if (chkMod) chkMod.checked = true;
    document.querySelectorAll(`.chk-permiso-vista[data-modulo="${mId}"]`).forEach(c => {
        c.checked = todo ? true : (c.dataset.permisoNombre === 'LEER');
    });
}

function aplicarPresetMatriz(modo) {
    if (modo === 'limpiar') {
        document.querySelectorAll('.chk-modulo-habilitado, .chk-permiso-vista').forEach(c => c.checked = false);
    } else if (modo === 'lectura') {
        document.querySelectorAll('.chk-modulo-habilitado').forEach(c => c.checked = true);
        document.querySelectorAll('.chk-permiso-vista').forEach(c => c.checked = (c.dataset.permisoNombre === 'LEER'));
    } else if (modo === 'todo') {
        document.querySelectorAll('.chk-modulo-habilitado, .chk-permiso-vista').forEach(c => c.checked = true);
    }
}
</script>

<?php include '../Includes/footer.php'; ?>