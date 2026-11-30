<?php
date_default_timezone_set('America/Caracas');

if (session_status() === PHP_SESSION_NONE) {
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

$host     = '127.0.0.1';
$dbname   = 'crud';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");
    $pdo->exec("SET time_zone = '-04:00'");

    // =========================================================================
    // 1. DETECCIÓN RÁPIDA DE TABLAS, COLUMNAS, ÍNDICES Y VISTAS SQL
    // =========================================================================
    $tablasRequeridas = [
        'cat_municipios', 'cat_parroquias', 'cat_dependencias', 'cat_cargos_nominales',
        'cat_bancos', 'cat_tipos_personal', 'cat_cargos_areas', 'cat_patologias',
        'cat_medicamentos', 'cat_tipos_documentos', 'cat_roles_participacion',
        'personal', 'personal_cargos', 'personal_contactos', 'personal_datos_adicionales',
        'personal_salud_patologias', 'personal_medicamentos',
        'documentos', 'documentos_enlaces', 'asistencias', 'horarios_laborales',
        'cronograma_eventos', 'cronograma_participantes', 'organigrama_jerarquia',
        'sesiones_usuarios', 'configuracion_sistema', 'config_dias_cierre',
        'usuario', 'rol', 'modulo', 'vistas', 'permisos',
        'r_usuario_rol', 'r_modulo_rol', 'vistas_permiso', 'auditoria_logs'
    ];

    $stmtCols = $pdo->prepare("SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ?");
    $stmtCols->execute([$dbname]);
    $tablasExistentes = [];
    $colsExistentes = [];
    $colTipos = [];
    foreach ($stmtCols->fetchAll() as $row) {
        $tablasExistentes[$row['TABLE_NAME']] = true;
        $colsExistentes[$row['TABLE_NAME'] . '.' . $row['COLUMN_NAME']] = true;
        $colTipos[$row['TABLE_NAME'] . '.' . $row['COLUMN_NAME']] = strtolower((string)$row['DATA_TYPE']);
    }

    $faltanPartes = isset($tablasExistentes['usuarios_sistema'])
        || isset($tablasExistentes['rebac_tuplas_grafo'])
        || (isset($tablasExistentes['usuario']) && !isset($colsExistentes['usuario.email']))
        || !isset($colsExistentes['vistas.modulo_id'])
        || !isset($colsExistentes['personal_datos_adicionales.cuenta_sufijo'])
        || isset($colsExistentes['personal_datos_adicionales.cuenta_bancaria'])
        || isset($colsExistentes['personal_salud_patologias.medicamento_permanente'])
        || !isset($colsExistentes['cronograma_participantes.cat_rol_participacion_id'])
        || isset($colsExistentes['cronograma_participantes.rol_participacion'])
        || !isset($colsExistentes['personal.usuario_id'])
        || !isset($colsExistentes['documentos.usuario_id'])
        || !isset($colsExistentes['asistencias.usuario_id'])
        || !isset($colsExistentes['horarios_laborales.usuario_id'])
        || !isset($colsExistentes['organigrama_jerarquia.usuario_id'])
        || isset($colsExistentes['cat_parroquias.municipio_id'])
        || isset($colsExistentes['cat_cargos_areas.tipo_personal_id'])
        || isset($colsExistentes['personal_cargos.cargo_area_id'])
        || isset($colsExistentes['personal_datos_adicionales.banco_id'])
        || isset($colsExistentes['personal_datos_adicionales.dependencia_id'])
        || isset($colsExistentes['personal_datos_adicionales.cargo_nominal_id'])
        || isset($colsExistentes['personal_datos_adicionales.parroquia_id'])
        || isset($colsExistentes['personal_salud_patologias.patologia_id'])
        || isset($colsExistentes['documentos.tipo_documento_id'])
        || isset($colsExistentes['cronograma_participantes.evento_id'])
        || isset($colsExistentes['organigrama_jerarquia.jefe_id'])
        || isset($colsExistentes['documentos_enlaces.tabla_destino']);

    if (!$faltanPartes) {
        foreach ($tablasRequeridas as $tReq) {
            if (!isset($tablasExistentes[$tReq])) { $faltanPartes = true; break; }
        }
    }

    $indicesRequeridos = [
        ['sesiones_usuarios',  'idx_ses_usr_tok'],
        ['asistencias',        'idx_asis_fecha_est'],
        ['cronograma_eventos', 'idx_crono_fecha_hora'],
        ['auditoria_logs',     'idx_aud_fecha'],
        ['personal',           'idx_pers_est_ape']
    ];
    $indicesExistentes = [];
    $stmtIdx = $pdo->prepare("SELECT DISTINCT TABLE_NAME, INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ?");
    $stmtIdx->execute([$dbname]);
    foreach ($stmtIdx->fetchAll() as $ir) {
        $indicesExistentes[$ir['TABLE_NAME'] . '.' . $ir['INDEX_NAME']] = true;
    }
    if (!$faltanPartes) {
        foreach ($indicesRequeridos as [$tIdx, $nIdx]) {
            if (!isset($indicesExistentes[$tIdx . '.' . $nIdx])) { $faltanPartes = true; break; }
        }
    }

    if (!$faltanPartes) {
        $stmtV = $pdo->prepare("SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA = ?");
        $stmtV->execute([$dbname]);
        if ((int)$stmtV->fetchColumn() < 4) $faltanPartes = true;
    }

    // =========================================================================
    // 2. CREACIÓN / MIGRACIÓN AUTOMÁTICA RBAC + NEGOCIO 3FN + ÍNDICES + VISTAS
    // =========================================================================
    if ($faltanPartes) {

        $pdo->exec("CREATE TABLE IF NOT EXISTS `configuracion_sistema` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `clave` VARCHAR(60) NOT NULL UNIQUE,
            `valor` VARCHAR(255) NOT NULL,
            `descripcion` VARCHAR(255) DEFAULT NULL,
            `actualizado_en` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("INSERT IGNORE INTO `configuracion_sistema` (`clave`, `valor`, `descripcion`) VALUES
            ('hora_inicio_jornada', '07:00:00', 'Hora oficial de inicio de la jornada laboral'),
            ('hora_fin_jornada', '18:00:00', 'Hora oficial de cierre automático de la jornada laboral')");

        // Tabla atómica 1FN para los 7 días de cierre
        $pdo->exec("CREATE TABLE IF NOT EXISTS `config_dias_cierre` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `dia_iso` TINYINT NOT NULL UNIQUE,
            `nombre_dia` VARCHAR(15) NOT NULL,
            `abreviatura` VARCHAR(5) NOT NULL,
            `activo` TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("INSERT IGNORE INTO `config_dias_cierre` (`id`, `dia_iso`, `nombre_dia`, `abreviatura`, `activo`) VALUES
            (1, 1, 'Lunes',     'LUN', 1),
            (2, 2, 'Martes',    'MAR', 1),
            (3, 3, 'Miércoles', 'MIÉ', 1),
            (4, 4, 'Jueves',    'JUE', 1),
            (5, 5, 'Viernes',   'VIE', 1),
            (6, 6, 'Sábado',    'SÁB', 0),
            (7, 7, 'Domingo',   'DOM', 0)");

        // Migrar antiguo campo no atómico dias_cierre_jornada -> config_dias_cierre
        $oldDiasStr = $pdo->query("SELECT valor FROM `configuracion_sistema` WHERE `clave` = 'dias_cierre_jornada' LIMIT 1")->fetchColumn();
        if ($oldDiasStr !== false && $oldDiasStr !== null) {
            $oldDiasStr = trim((string)$oldDiasStr);
            if ($oldDiasStr === 'todos') {
                $activosMig = [1, 2, 3, 4, 5, 6, 7];
            } elseif ($oldDiasStr === 'lun_sab') {
                $activosMig = [1, 2, 3, 4, 5, 6];
            } elseif ($oldDiasStr === 'lun_vie') {
                $activosMig = [1, 2, 3, 4, 5];
            } else {
                $activosMig = array_filter(array_map('intval', explode(',', $oldDiasStr)), fn($d) => $d >= 1 && $d <= 7);
                if (empty($activosMig)) $activosMig = [1, 2, 3, 4, 5];
            }
            $stMigDia = $pdo->prepare("UPDATE `config_dias_cierre` SET `activo` = ? WHERE `dia_iso` = ?");
            for ($dIso = 1; $dIso <= 7; $dIso++) {
                $stMigDia->execute([in_array($dIso, $activosMig, true) ? 1 : 0, $dIso]);
            }
            $pdo->exec("DELETE FROM `configuracion_sistema` WHERE `clave` = 'dias_cierre_jornada'");
        }

        // A. SUBSISTEMA RBAC JERÁRQUICO
        $pdo->exec("CREATE TABLE IF NOT EXISTS `usuario` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `nombre` VARCHAR(100) NOT NULL UNIQUE,
            `email` VARCHAR(120) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `activo` BOOLEAN DEFAULT TRUE,
            `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        if (isset($tablasExistentes['usuario']) && !isset($colsExistentes['usuario.email'])) {
            try { $pdo->exec("ALTER TABLE `usuario` ADD COLUMN `email` VARCHAR(120) NULL AFTER `nombre`"); } catch (PDOException $e) {}
            $usados = [];
            foreach ($pdo->query("SELECT id, nombre, email FROM `usuario`")->fetchAll() as $uRow) {
                $em = trim((string)($uRow['email'] ?? ''));
                if ($em !== '') $usados[strtolower($em)] = true;
            }
            $stUpdEm = $pdo->prepare("UPDATE `usuario` SET `email` = ? WHERE `id` = ?");
            foreach ($pdo->query("SELECT id, nombre, email FROM `usuario`")->fetchAll() as $uRow) {
                if (trim((string)($uRow['email'] ?? '')) !== '') continue;
                $base = preg_replace('/[^a-z0-9._-]/', '', strtolower((string)$uRow['nombre'])) ?: ('usuario_' . (int)$uRow['id']);
                $cand = $base . '@urdaneta.edu.ve';
                if (isset($usados[strtolower($cand)])) $cand = $base . '_' . (int)$uRow['id'] . '@urdaneta.edu.ve';
                $usados[strtolower($cand)] = true;
                $stUpdEm->execute([$cand, (int)$uRow['id']]);
            }
            try {
                $pdo->exec("ALTER TABLE `usuario` MODIFY COLUMN `email` VARCHAR(120) NOT NULL");
                $pdo->exec("ALTER TABLE `usuario` ADD UNIQUE KEY `uk_usuario_email` (`email`)");
            } catch (PDOException $e) {}
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS `rol` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `nombre_rol` VARCHAR(50) NOT NULL UNIQUE,
            `descripcion` VARCHAR(255) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `modulo` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `nombre_modulo` VARCHAR(60) NOT NULL UNIQUE,
            `descripcion` VARCHAR(255) DEFAULT NULL,
            `icono` VARCHAR(50) DEFAULT NULL,
            `orden` INT DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `vistas` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `modulo_id` INT NOT NULL,
            `nombre_vista` VARCHAR(80) NOT NULL,
            `ruta_acceso` VARCHAR(120) NOT NULL UNIQUE,
            `descripcion` VARCHAR(255) DEFAULT NULL,
            CONSTRAINT `fk_vistas_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulo`(`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `permisos` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `nombre_permiso` VARCHAR(50) NOT NULL UNIQUE,
            `descripcion` VARCHAR(255) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `r_usuario_rol` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `usuario_id` INT NOT NULL,
            `rol_id` INT NOT NULL,
            `fecha_asignacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_usuario_rol` (`usuario_id`, `rol_id`),
            CONSTRAINT `fk_rur_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_rur_rol` FOREIGN KEY (`rol_id`) REFERENCES `rol`(`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `r_modulo_rol` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `rol_id` INT NOT NULL,
            `modulo_id` INT NOT NULL,
            `habilitado` BOOLEAN DEFAULT TRUE,
            UNIQUE KEY `uk_modulo_rol` (`rol_id`, `modulo_id`),
            CONSTRAINT `fk_rmr_rol` FOREIGN KEY (`rol_id`) REFERENCES `rol`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_rmr_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulo`(`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `vistas_permiso` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `r_modulo_rol_id` INT NOT NULL,
            `vista_id` INT NOT NULL,
            `permiso_id` INT NOT NULL,
            `permitido` BOOLEAN DEFAULT TRUE,
            UNIQUE KEY `uk_vp` (`r_modulo_rol_id`, `vista_id`, `permiso_id`),
            CONSTRAINT `fk_vp_rmr` FOREIGN KEY (`r_modulo_rol_id`) REFERENCES `r_modulo_rol`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_vp_vista` FOREIGN KEY (`vista_id`) REFERENCES `vistas`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_vp_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `auditoria_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `usuario_id` INT NULL,
            `accion` VARCHAR(100) NOT NULL,
            `tabla_afectada` VARCHAR(50) NOT NULL,
            `registro_id` INT NULL,
            `detalle` VARCHAR(255) DEFAULT NULL,
            `fecha_hora` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_aud_fecha` (`fecha_hora`),
            CONSTRAINT `fk_aud_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Garantizar módulos base antes de migrar FK vistas.modulo_id
        $pdo->exec("INSERT IGNORE INTO `modulo` (`id`, `nombre_modulo`, `descripcion`, `icono`, `orden`) VALUES
            (1, 'Personal', 'Directorio institucional, cargos y estructura jerárquica', 'bi-people', 1),
            (2, 'Gestión',  'Horarios, control diario de asistencias, eventos y archivos', 'bi-kanban', 2),
            (3, 'Sistema',  'Auditoría, ajustes visuales, respaldos y administración de accesos', 'bi-gear', 3)");

        if (isset($tablasExistentes['vistas']) && !isset($colsExistentes['vistas.modulo_id'])) {
            try {
                $pdo->exec("ALTER TABLE `vistas` ADD COLUMN `modulo_id` INT NULL AFTER `id`");
                $pdo->exec("UPDATE `vistas` SET `modulo_id` = CASE
                    WHEN `ruta_acceso` IN ('/Pages/dashboard.php', '/Pages/personal.php?tipo=1', '/Pages/personal.php?tipo=2', '/Pages/personal.php?tipo=3', '/Pages/organigrama.php') THEN 1
                    WHEN `ruta_acceso` IN ('/Pages/calendario.php', '/Pages/asistencias.php', '/Pages/cronograma.php', '/Pages/documentos.php') THEN 2
                    ELSE 3
                END");
                $pdo->exec("ALTER TABLE `vistas` MODIFY COLUMN `modulo_id` INT NOT NULL");
                $pdo->exec("ALTER TABLE `vistas` ADD CONSTRAINT `fk_vistas_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulo`(`id`) ON DELETE RESTRICT");
            } catch (PDOException $e) {}
        }

        // B. MIGRACIÓN AUTOMÁTICA DESDE TABLAS ANTIGUAS (SI EXISTIERAN)
        if (isset($tablasExistentes['usuarios_sistema'])) {
            $oldUsers = $pdo->query("SELECT * FROM usuarios_sistema")->fetchAll();
            foreach ($oldUsers as $ou) {
                $chkU = $pdo->prepare("SELECT id FROM usuario WHERE id = ? OR nombre = ?");
                $chkU->execute([$ou['id'], $ou['username']]);
                if (!$chkU->fetchColumn()) {
                    $baseEmail = preg_replace('/[^a-z0-9._-]/', '', strtolower((string)$ou['username'])) ?: ('user_' . (int)$ou['id']);
                    $emOld = trim((string)($ou['email'] ?? '')) ?: ($baseEmail . '@urdaneta.edu.ve');
                    $pdo->prepare("INSERT INTO usuario (id, nombre, email, password_hash, activo) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$ou['id'], $ou['username'], $emOld, $ou['password_hash'], ($ou['estado'] === 'Activo' ? 1 : 0)]);
                }
            }
        }

        if (isset($tablasExistentes['historial_auditoria'])) {
            $oldLogs = $pdo->query("SELECT * FROM historial_auditoria")->fetchAll();
            foreach ($oldLogs as $ol) {
                $uidVal = null;
                if (!empty($ol['usuario_id'])) {
                    $stU = $pdo->prepare("SELECT id FROM usuario WHERE id = ?");
                    $stU->execute([$ol['usuario_id']]);
                    if ($stU->fetchColumn()) $uidVal = $ol['usuario_id'];
                }
                $pdo->prepare("INSERT INTO auditoria_logs (usuario_id, accion, tabla_afectada, registro_id, detalle, fecha_hora) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$uidVal, $ol['accion'], $ol['tabla_afectada'], $ol['registro_id'], $ol['descripcion_detallada'], $ol['fecha_evento']]);
            }
        }

        $stmtFKsOld = $pdo->prepare("SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME = 'usuarios_sistema'");
        $stmtFKsOld->execute([$dbname]);
        foreach ($stmtFKsOld->fetchAll() as $fk) {
            try { $pdo->exec("ALTER TABLE `{$fk['TABLE_NAME']}` DROP FOREIGN KEY `{$fk['CONSTRAINT_NAME']}`"); } catch (Exception $e) {}
        }

        foreach (['rebac_tuplas_grafo', 'rebac_politicas_permisos', 'rebac_tipos_relacion', 'rebac_recursos', 'historial_auditoria', 'usuarios_sistema', 'cat_roles_sistema'] as $tOld) {
            try { $pdo->exec("DROP TABLE IF EXISTS `$tOld`"); } catch (Exception $e) {}
        }

        // C. TABLAS DE NEGOCIO Y CATÁLOGOS 3FN (CONVENCIÓN [tabla]_id + ARCO EXCLUSIVO)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_municipios` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nombre` VARCHAR(80) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_parroquias` (`id` INT AUTO_INCREMENT PRIMARY KEY, `cat_municipio_id` INT NOT NULL, `nombre` VARCHAR(80) NOT NULL, UNIQUE KEY `uk_mp` (`cat_municipio_id`, `nombre`), FOREIGN KEY (`cat_municipio_id`) REFERENCES `cat_municipios`(`id`) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_dependencias` (`id` INT AUTO_INCREMENT PRIMARY KEY, `codigo` VARCHAR(50) NOT NULL UNIQUE, `nombre` VARCHAR(120) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_cargos_nominales` (`id` INT AUTO_INCREMENT PRIMARY KEY, `codigo` VARCHAR(50) NOT NULL UNIQUE, `denominacion` VARCHAR(100) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_bancos` (`id` INT AUTO_INCREMENT PRIMARY KEY, `codigo` CHAR(4) NOT NULL UNIQUE, `nombre` VARCHAR(60) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_tipos_personal` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nombre` VARCHAR(50) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_cargos_areas` (`id` INT AUTO_INCREMENT PRIMARY KEY, `cat_tipo_personal_id` INT NOT NULL, `nombre` VARCHAR(100) NOT NULL, `descripcion` VARCHAR(255) DEFAULT 'Cátedra / Función institucional.', FOREIGN KEY (`cat_tipo_personal_id`) REFERENCES `cat_tipos_personal`(`id`) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_patologias` (`id` INT AUTO_INCREMENT PRIMARY KEY, `tipo` ENUM('Alergia','Enfermedad Crónica','Condición Especial','Otra') NOT NULL, `nombre` VARCHAR(100) NOT NULL, UNIQUE KEY `uk_tn` (`tipo`, `nombre`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_medicamentos` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nombre` VARCHAR(150) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_tipos_documentos` (`id` INT AUTO_INCREMENT PRIMARY KEY, `clave` CHAR(3) NOT NULL UNIQUE, `nombre` VARCHAR(60) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cat_roles_participacion` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nombre` VARCHAR(60) NOT NULL UNIQUE, `color_badge` VARCHAR(20) NOT NULL DEFAULT 'secondary', `es_sistema` TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `personal` (`id` INT AUTO_INCREMENT PRIMARY KEY, `cedula` VARCHAR(20) NOT NULL UNIQUE, `nombres` VARCHAR(80) NOT NULL, `apellidos` VARCHAR(80) NOT NULL, `fecha_nacimiento` DATE DEFAULT NULL, `fecha_ingreso` DATE NOT NULL, `estado_laboral` ENUM('Activo','Permiso','Reposo','Inactivo','Jubilado') DEFAULT 'Activo', `usuario_id` INT NULL, `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY `idx_pers_est_ape` (`estado_laboral`, `apellidos`), CONSTRAINT `fk_pers_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `personal_cargos` (`id` INT AUTO_INCREMENT PRIMARY KEY, `personal_id` INT NOT NULL, `cat_cargo_area_id` INT NOT NULL, `fecha_asignacion` DATE NOT NULL, `estado_cargo` ENUM('Vigente','Finalizado') DEFAULT 'Vigente', FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE, FOREIGN KEY (`cat_cargo_area_id`) REFERENCES `cat_cargos_areas`(`id`) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `personal_contactos` (`id` INT AUTO_INCREMENT PRIMARY KEY, `personal_id` INT NOT NULL, `tipo_contacto` ENUM('Teléfono Personal','Teléfono Emergencia','Email','Dirección','Dirección Habitación') NOT NULL, `valor` VARCHAR(255) NOT NULL, FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `personal_datos_adicionales` (`id` INT AUTO_INCREMENT PRIMARY KEY, `personal_id` INT NOT NULL UNIQUE, `estado_civil` ENUM('Soltero/a','Casado/a','Divorciado/a','Viudo/a','Concubinato') DEFAULT 'Soltero/a', `cantidad_hijos` INT DEFAULT 0, `nivel_academico` VARCHAR(100) DEFAULT NULL, `tipo_sangre` VARCHAR(5) DEFAULT NULL, `talla_camisa` VARCHAR(10) DEFAULT NULL, `talla_pantalon` VARCHAR(10) DEFAULT NULL, `talla_calzado` VARCHAR(10) DEFAULT NULL, `cat_banco_id` INT DEFAULT NULL, `cuenta_sufijo` VARCHAR(30) DEFAULT NULL, `etnia` VARCHAR(50) DEFAULT NULL, `fecha_ingreso_mppe` DATE DEFAULT NULL, `cat_dependencia_id` INT DEFAULT NULL, `turno` ENUM('Mañana','Tarde','Completo','Integral','Nocturno') DEFAULT 'Mañana', `cat_cargo_nominal_id` INT DEFAULT NULL, `horas_laborales` INT DEFAULT 0, `cat_parroquia_id` INT DEFAULT NULL, `centro_votacion` VARCHAR(150) DEFAULT NULL, FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE, FOREIGN KEY (`cat_banco_id`) REFERENCES `cat_bancos`(`id`) ON DELETE RESTRICT, FOREIGN KEY (`cat_dependencia_id`) REFERENCES `cat_dependencias`(`id`) ON DELETE RESTRICT, FOREIGN KEY (`cat_cargo_nominal_id`) REFERENCES `cat_cargos_nominales`(`id`) ON DELETE RESTRICT, FOREIGN KEY (`cat_parroquia_id`) REFERENCES `cat_parroquias`(`id`) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `personal_salud_patologias` (`id` INT AUTO_INCREMENT PRIMARY KEY, `personal_id` INT NOT NULL, `cat_patologia_id` INT NOT NULL, `observaciones` TEXT DEFAULT NULL, UNIQUE KEY `uk_pp` (`personal_id`, `cat_patologia_id`), FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE, FOREIGN KEY (`cat_patologia_id`) REFERENCES `cat_patologias`(`id`) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `personal_medicamentos` (`id` INT AUTO_INCREMENT PRIMARY KEY, `personal_id` INT NOT NULL, `cat_medicamento_id` INT NOT NULL, `observaciones` VARCHAR(255) DEFAULT NULL, UNIQUE KEY `uk_pm` (`personal_id`, `cat_medicamento_id`), CONSTRAINT `fk_pm_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE, CONSTRAINT `fk_pm_med` FOREIGN KEY (`cat_medicamento_id`) REFERENCES `cat_medicamentos`(`id`) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `documentos` (`id` INT AUTO_INCREMENT PRIMARY KEY, `cat_tipo_documento_id` INT NOT NULL, `codigo_archivo` VARCHAR(100) NOT NULL UNIQUE, `nombre_original` VARCHAR(200) NOT NULL, `ruta_archivo` VARCHAR(255) NOT NULL, `mime_type` VARCHAR(100) NOT NULL, `tamano_bytes` BIGINT DEFAULT 0, `hash_verificacion` VARCHAR(64) DEFAULT NULL, `usuario_id` INT NULL, `fecha_subida` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (`cat_tipo_documento_id`) REFERENCES `cat_tipos_documentos`(`id`) ON DELETE RESTRICT, CONSTRAINT `fk_doc_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `asistencias` (`id` INT AUTO_INCREMENT PRIMARY KEY, `personal_id` INT NOT NULL, `fecha` DATE NOT NULL, `hora_entrada` TIME DEFAULT NULL, `hora_salida` TIME DEFAULT NULL, `estado_asistencia` ENUM('Presente','Ausente','Retardo','Falta Justificada') NOT NULL, `cierre_automatico` TINYINT(1) NOT NULL DEFAULT 0, `observaciones` VARCHAR(255) DEFAULT NULL, `usuario_id` INT NULL, UNIQUE KEY `asistencia_unica` (`personal_id`, `fecha`), KEY `idx_asis_fecha_est` (`fecha`, `estado_asistencia`), FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE, CONSTRAINT `fk_asis_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `horarios_laborales` (`id` INT AUTO_INCREMENT PRIMARY KEY, `personal_id` INT NOT NULL, `dia_semana` ENUM('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo') NOT NULL, `hora_inicio` TIME NOT NULL, `hora_fin` TIME NOT NULL, `actividad` VARCHAR(150) NOT NULL, `color_fondo` VARCHAR(50) DEFAULT 'bg-primary', `usuario_id` INT NULL, FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE, CONSTRAINT `fk_hor_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `cronograma_eventos` (`id` INT AUTO_INCREMENT PRIMARY KEY, `fecha` DATE NOT NULL, `hora_inicio` TIME NOT NULL, `hora_fin` TIME NOT NULL, `titulo` VARCHAR(150) NOT NULL, `descripcion` TEXT DEFAULT NULL, `usuario_id` INT NULL, KEY `idx_crono_fecha_hora` (`fecha`, `hora_inicio`), CONSTRAINT `fk_crono_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cronograma_participantes` (`id` INT AUTO_INCREMENT PRIMARY KEY, `cronograma_evento_id` INT NOT NULL, `personal_id` INT NOT NULL, `cat_rol_participacion_id` INT NOT NULL DEFAULT 3, UNIQUE KEY `uk_ep` (`cronograma_evento_id`, `personal_id`), FOREIGN KEY (`cronograma_evento_id`) REFERENCES `cronograma_eventos`(`id`) ON DELETE CASCADE, FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE, CONSTRAINT `fk_cp_rol` FOREIGN KEY (`cat_rol_participacion_id`) REFERENCES `cat_roles_participacion`(`id`) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `organigrama_jerarquia` (`id` INT AUTO_INCREMENT PRIMARY KEY, `personal_id` INT NOT NULL UNIQUE, `personal_jefe_id` INT DEFAULT NULL, `usuario_id` INT NULL, `fecha_asignacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `estado_jerarquia` ENUM('Vigente','Reasignado') DEFAULT 'Vigente', FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE, FOREIGN KEY (`personal_jefe_id`) REFERENCES `personal`(`id`) ON DELETE SET NULL, CONSTRAINT `fk_org_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `documentos_enlaces` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `documento_id` INT NOT NULL,
            `personal_id` INT NULL DEFAULT NULL,
            `asistencia_id` INT NULL DEFAULT NULL,
            `cronograma_evento_id` INT NULL DEFAULT NULL,
            `es_institucional` TINYINT(1) NOT NULL DEFAULT 0,
            `notas` VARCHAR(255) DEFAULT NULL,
            KEY `idx_de_doc` (`documento_id`),
            UNIQUE KEY `uk_de_pers` (`documento_id`, `personal_id`),
            UNIQUE KEY `uk_de_asis` (`documento_id`, `asistencia_id`),
            UNIQUE KEY `uk_de_crono` (`documento_id`, `cronograma_evento_id`),
            CONSTRAINT `fk_de_doc`   FOREIGN KEY (`documento_id`)         REFERENCES `documentos`(`id`)         ON DELETE CASCADE,
            CONSTRAINT `fk_de_pers`  FOREIGN KEY (`personal_id`)          REFERENCES `personal`(`id`)           ON DELETE CASCADE,
            CONSTRAINT `fk_de_asis`  FOREIGN KEY (`asistencia_id`)        REFERENCES `asistencias`(`id`)        ON DELETE CASCADE,
            CONSTRAINT `fk_de_crono` FOREIGN KEY (`cronograma_evento_id`) REFERENCES `cronograma_eventos`(`id`) ON DELETE CASCADE,
            CONSTRAINT `chk_de_arco_exclusivo` CHECK (
                (CASE WHEN `personal_id` IS NOT NULL THEN 1 ELSE 0 END) +
                (CASE WHEN `asistencia_id` IS NOT NULL THEN 1 ELSE 0 END) +
                (CASE WHEN `cronograma_evento_id` IS NOT NULL THEN 1 ELSE 0 END) +
                (CASE WHEN `es_institucional` = 1 THEN 1 ELSE 0 END) = 1
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `sesiones_usuarios` (`id` INT AUTO_INCREMENT PRIMARY KEY, `usuario_id` INT NOT NULL, `token` VARCHAR(255) NULL, `ip_direccion` VARCHAR(45) NULL, `dispositivo_agente` TEXT NULL, `fecha_inicio` TIMESTAMP DEFAULT CURRENT_TIMESTAMP, `fecha_expiracion` TIMESTAMP NULL, KEY `idx_ses_usr_tok` (`usuario_id`, `token`(64)), CONSTRAINT `fk_ses_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Migración automática de columnas FK antiguas a [tabla]_id
        $renombrarFK = function($tabla, $colVieja, $colNueva, $defCol, $refTabla, $onDelete = 'RESTRICT') use ($pdo, $dbname, $colsExistentes) {
            if (!isset($colsExistentes["$tabla.$colVieja"]) || isset($colsExistentes["$tabla.$colNueva"])) return;
            $stFk = $pdo->prepare("SELECT DISTINCT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL");
            $stFk->execute([$dbname, $tabla, $colVieja]);
            foreach ($stFk->fetchAll(PDO::FETCH_COLUMN) as $fkName) {
                try { $pdo->exec("ALTER TABLE `$tabla` DROP FOREIGN KEY `$fkName`"); } catch (PDOException $e) {}
            }
            $pdo->exec("ALTER TABLE `$tabla` CHANGE COLUMN `$colVieja` `$colNueva` $defCol");
            $fkNuevo = 'fk_' . substr($tabla, 0, 10) . '_' . substr($colNueva, 0, 18);
            try { $pdo->exec("ALTER TABLE `$tabla` ADD CONSTRAINT `$fkNuevo` FOREIGN KEY (`$colNueva`) REFERENCES `$refTabla`(`id`) ON DELETE $onDelete"); } catch (PDOException $e) {}
        };

        $renombrarFK('cat_parroquias',             'municipio_id',      'cat_municipio_id',      'INT NOT NULL',     'cat_municipios',       'RESTRICT');
        $renombrarFK('cat_cargos_areas',           'tipo_personal_id',  'cat_tipo_personal_id',  'INT NOT NULL',     'cat_tipos_personal',   'RESTRICT');
        $renombrarFK('personal_cargos',            'cargo_area_id',     'cat_cargo_area_id',     'INT NOT NULL',     'cat_cargos_areas',     'RESTRICT');
        $renombrarFK('personal_datos_adicionales', 'banco_id',          'cat_banco_id',          'INT DEFAULT NULL', 'cat_bancos',           'RESTRICT');
        $renombrarFK('personal_datos_adicionales', 'dependencia_id',    'cat_dependencia_id',    'INT DEFAULT NULL', 'cat_dependencias',     'RESTRICT');
        $renombrarFK('personal_datos_adicionales', 'cargo_nominal_id',  'cat_cargo_nominal_id',  'INT DEFAULT NULL', 'cat_cargos_nominales', 'RESTRICT');
        $renombrarFK('personal_datos_adicionales', 'parroquia_id',      'cat_parroquia_id',      'INT DEFAULT NULL', 'cat_parroquias',       'RESTRICT');
        $renombrarFK('personal_salud_patologias',  'patologia_id',      'cat_patologia_id',      'INT NOT NULL',     'cat_patologias',       'RESTRICT');
        $renombrarFK('documentos',                 'tipo_documento_id', 'cat_tipo_documento_id', 'INT NOT NULL',     'cat_tipos_documentos', 'RESTRICT');
        $renombrarFK('cronograma_participantes',   'evento_id',         'cronograma_evento_id',  'INT NOT NULL',     'cronograma_eventos',   'CASCADE');
        $renombrarFK('organigrama_jerarquia',      'jefe_id',           'personal_jefe_id',      'INT DEFAULT NULL', 'personal',             'SET NULL');

        // Migración 1FN/2FN/3FN: personal_salud_patologias.medicamento_permanente -> personal_medicamentos
        if (isset($colsExistentes['personal_salud_patologias.medicamento_permanente'])) {
            try {
                $rowsMed = $pdo->query("SELECT personal_id, medicamento_permanente FROM `personal_salud_patologias` WHERE medicamento_permanente IS NOT NULL AND TRIM(medicamento_permanente) <> ''")->fetchAll();
                $stMedCat = $pdo->prepare("SELECT id FROM `cat_medicamentos` WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
                $stMedInsCat = $pdo->prepare("INSERT IGNORE INTO `cat_medicamentos` (nombre) VALUES (?)");
                $stMedLink = $pdo->prepare("INSERT IGNORE INTO `personal_medicamentos` (personal_id, cat_medicamento_id) VALUES (?, ?)");
                foreach ($rowsMed as $rm) {
                    $items = array_filter(array_map('trim', preg_split('/[,;]+/', (string)$rm['medicamento_permanente'])));
                    foreach ($items as $item) {
                        if (in_array(mb_strtolower($item, 'UTF-8'), ['ninguno', 'ninguna', 'no', 'n/a', '-', 's/r'], true)) continue;
                        $stMedCat->execute([$item]);
                        $medId = $stMedCat->fetchColumn();
                        if (!$medId) {
                            $stMedInsCat->execute([substr($item, 0, 150)]);
                            $stMedCat->execute([$item]);
                            $medId = $stMedCat->fetchColumn();
                        }
                        if ($medId) {
                            $stMedLink->execute([(int)$rm['personal_id'], (int)$medId]);
                        }
                    }
                }
                $pdo->exec("DELETE psp FROM `personal_salud_patologias` psp JOIN `cat_patologias` cp ON psp.cat_patologia_id = cp.id WHERE cp.tipo = 'Otra' AND cp.nombre = 'Tratamiento Médico Permanente'");
                $pdo->exec("DELETE FROM `cat_patologias` WHERE `tipo` = 'Otra' AND `nombre` = 'Tratamiento Médico Permanente'");
                $pdo->exec("ALTER TABLE `personal_salud_patologias` DROP COLUMN `medicamento_permanente`");
            } catch (PDOException $e) {}
        }

        // Migración 3FN: personal_datos_adicionales.cuenta_bancaria -> cuenta_sufijo (sin repetir prefijo del banco)
        if (isset($colsExistentes['personal_datos_adicionales.cuenta_bancaria']) && !isset($colsExistentes['personal_datos_adicionales.cuenta_sufijo'])) {
            try {
                $pdo->exec("ALTER TABLE `personal_datos_adicionales` CHANGE COLUMN `cuenta_bancaria` `cuenta_sufijo` VARCHAR(30) DEFAULT NULL");
                $rowsCta = $pdo->query("SELECT pda.id, pda.cat_banco_id, pda.cuenta_sufijo, cb.codigo FROM `personal_datos_adicionales` pda LEFT JOIN `cat_bancos` cb ON pda.cat_banco_id = cb.id WHERE pda.cuenta_sufijo IS NOT NULL AND pda.cuenta_sufijo <> ''")->fetchAll();
                $stUpdCta = $pdo->prepare("UPDATE `personal_datos_adicionales` SET `cat_banco_id` = ?, `cuenta_sufijo` = ? WHERE `id` = ?");
                foreach ($rowsCta as $rc) {
                    $dig = preg_replace('/[^0-9]/', '', (string)$rc['cuenta_sufijo']);
                    $bId = !empty($rc['cat_banco_id']) ? (int)$rc['cat_banco_id'] : null;
                    $cod = (string)($rc['codigo'] ?? '');
                    if (strlen($dig) === 20) {
                        $pref = substr($dig, 0, 4);
                        if ($bId === null) {
                            $stB = $pdo->prepare("SELECT id, codigo FROM `cat_bancos` WHERE `codigo` = ? LIMIT 1");
                            $stB->execute([$pref]);
                            if ($rowB = $stB->fetch()) {
                                $bId = (int)$rowB['id'];
                                $cod = (string)$rowB['codigo'];
                            }
                        }
                        if ($bId !== null && $cod === $pref) {
                            $stUpdCta->execute([$bId, substr($dig, 4), (int)$rc['id']]);
                        }
                    }
                }
            } catch (PDOException $e) {}
        }

        // Garantizar roles de participación base antes de migrar cronograma_participantes
        $pdo->exec("INSERT IGNORE INTO cat_roles_participacion (id, nombre, color_badge, es_sistema) VALUES
            (1, 'Organizador', 'primary', 1), (2, 'Ponente', 'info', 1),
            (3, 'Asistente', 'secondary', 1), (4, 'Apoyo', 'warning', 1)");

        // Migración 3FN: cronograma_participantes.rol_participacion -> cat_rol_participacion_id
        if (isset($colsExistentes['cronograma_participantes.rol_participacion']) && !isset($colsExistentes['cronograma_participantes.cat_rol_participacion_id'])) {
            try {
                $rolesTxt = $pdo->query("SELECT DISTINCT TRIM(rol_participacion) FROM `cronograma_participantes` WHERE rol_participacion IS NOT NULL AND TRIM(rol_participacion) <> ''")->fetchAll(PDO::FETCH_COLUMN);
                $stInsRolP = $pdo->prepare("INSERT IGNORE INTO `cat_roles_participacion` (nombre, color_badge, es_sistema) VALUES (?, 'secondary', 0)");
                foreach ($rolesTxt as $rt) {
                    $stInsRolP->execute([substr($rt, 0, 60)]);
                }
                $pdo->exec("ALTER TABLE `cronograma_participantes` ADD COLUMN `cat_rol_participacion_id` INT NULL AFTER `personal_id`");
                $pdo->exec("UPDATE `cronograma_participantes` cp JOIN `cat_roles_participacion` crp ON LOWER(TRIM(cp.rol_participacion)) = LOWER(crp.nombre) SET cp.cat_rol_participacion_id = crp.id");
                $asistRolId = (int)($pdo->query("SELECT id FROM `cat_roles_participacion` WHERE LOWER(nombre) = 'asistente' LIMIT 1")->fetchColumn() ?: 3);
                $pdo->prepare("UPDATE `cronograma_participantes` SET `cat_rol_participacion_id` = ? WHERE `cat_rol_participacion_id` IS NULL")->execute([$asistRolId]);
                $pdo->exec("ALTER TABLE `cronograma_participantes` MODIFY COLUMN `cat_rol_participacion_id` INT NOT NULL DEFAULT $asistRolId");
                $pdo->exec("ALTER TABLE `cronograma_participantes` ADD CONSTRAINT `fk_cp_rol` FOREIGN KEY (`cat_rol_participacion_id`) REFERENCES `cat_roles_participacion`(`id`) ON DELETE RESTRICT");
                $pdo->exec("ALTER TABLE `cronograma_participantes` DROP COLUMN `rol_participacion`");
            } catch (PDOException $e) {}
        }

        // Migración automática de documentos_enlaces polimórfica -> Arco Exclusivo con FKs reales
        if (isset($colsExistentes['documentos_enlaces.tabla_destino'])) {
            try {
                if (!isset($colsExistentes['documentos_enlaces.personal_id'])) {
                    $pdo->exec("ALTER TABLE `documentos_enlaces`
                        ADD COLUMN `personal_id` INT NULL DEFAULT NULL AFTER `documento_id`,
                        ADD COLUMN `asistencia_id` INT NULL DEFAULT NULL AFTER `personal_id`,
                        ADD COLUMN `cronograma_evento_id` INT NULL DEFAULT NULL AFTER `asistencia_id`,
                        ADD COLUMN `es_institucional` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cronograma_evento_id`");
                }
                $pdo->exec("UPDATE `documentos_enlaces` de JOIN `personal` p ON de.tabla_destino = 'personal' AND de.registro_id = p.id SET de.personal_id = p.id");
                $pdo->exec("UPDATE `documentos_enlaces` de JOIN `asistencias` a ON de.tabla_destino = 'asistencias' AND de.registro_id = a.id SET de.asistencia_id = a.id");
                $pdo->exec("UPDATE `documentos_enlaces` de JOIN `cronograma_eventos` ce ON de.tabla_destino = 'cronograma_eventos' AND de.registro_id = ce.id SET de.cronograma_evento_id = ce.id");
                $pdo->exec("UPDATE `documentos_enlaces` SET `es_institucional` = 1 WHERE `tabla_destino` = 'institucional'");
                $pdo->exec("DELETE FROM `documentos_enlaces` WHERE `personal_id` IS NULL AND `asistencia_id` IS NULL AND `cronograma_evento_id` IS NULL AND `es_institucional` = 0");

                try { $pdo->exec("ALTER TABLE `documentos_enlaces` DROP INDEX `idx_de`"); } catch (PDOException $e) {}
                $pdo->exec("ALTER TABLE `documentos_enlaces` DROP COLUMN `tabla_destino`, DROP COLUMN `registro_id`");

                try { $pdo->exec("ALTER TABLE `documentos_enlaces` ADD KEY `idx_de_doc` (`documento_id`)"); } catch (PDOException $e) {}
                try { $pdo->exec("ALTER TABLE `documentos_enlaces` ADD UNIQUE KEY `uk_de_pers` (`documento_id`, `personal_id`)"); } catch (PDOException $e) {}
                try { $pdo->exec("ALTER TABLE `documentos_enlaces` ADD UNIQUE KEY `uk_de_asis` (`documento_id`, `asistencia_id`)"); } catch (PDOException $e) {}
                try { $pdo->exec("ALTER TABLE `documentos_enlaces` ADD UNIQUE KEY `uk_de_crono` (`documento_id`, `cronograma_evento_id`)"); } catch (PDOException $e) {}

                try { $pdo->exec("ALTER TABLE `documentos_enlaces` ADD CONSTRAINT `fk_de_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE"); } catch (PDOException $e) {}
                try { $pdo->exec("ALTER TABLE `documentos_enlaces` ADD CONSTRAINT `fk_de_asis` FOREIGN KEY (`asistencia_id`) REFERENCES `asistencias`(`id`) ON DELETE CASCADE"); } catch (PDOException $e) {}
                try { $pdo->exec("ALTER TABLE `documentos_enlaces` ADD CONSTRAINT `fk_de_crono` FOREIGN KEY (`cronograma_evento_id`) REFERENCES `cronograma_eventos`(`id`) ON DELETE CASCADE"); } catch (PDOException $e) {}
                try {
                    $pdo->exec("ALTER TABLE `documentos_enlaces` ADD CONSTRAINT `chk_de_arco_exclusivo` CHECK (
                        (CASE WHEN `personal_id` IS NOT NULL THEN 1 ELSE 0 END) +
                        (CASE WHEN `asistencia_id` IS NOT NULL THEN 1 ELSE 0 END) +
                        (CASE WHEN `cronograma_evento_id` IS NOT NULL THEN 1 ELSE 0 END) +
                        (CASE WHEN `es_institucional` = 1 THEN 1 ELSE 0 END) = 1
                    )");
                } catch (PDOException $e) {}
            } catch (PDOException $e) {}
        }

        // Asegurar columna usuario_id (FK -> usuario) en tablas operativas de negocio
        $agregarColUsuarioId = function($tabla, $nombreFK, $afterCol = null) use ($pdo, $dbname, $colsExistentes) {
            if (!isset($colsExistentes["$tabla.usuario_id"])) {
                $afterSql = $afterCol ? " AFTER `$afterCol`" : "";
                try { $pdo->exec("ALTER TABLE `$tabla` ADD COLUMN `usuario_id` INT NULL$afterSql"); } catch (PDOException $e) {}
            }
            $pdo->exec("UPDATE `$tabla` SET `usuario_id` = NULL WHERE `usuario_id` IS NOT NULL AND `usuario_id` NOT IN (SELECT `id` FROM `usuario`)");
            $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
            $chk->execute([$dbname, $tabla, $nombreFK]);
            if ((int)$chk->fetchColumn() === 0) {
                try { $pdo->exec("ALTER TABLE `$tabla` ADD CONSTRAINT `$nombreFK` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL"); } catch (PDOException $e) {}
            }
        };

        $agregarColUsuarioId('personal',              'fk_pers_usr', 'estado_laboral');
        $agregarColUsuarioId('documentos',            'fk_doc_usr',  'hash_verificacion');
        $agregarColUsuarioId('asistencias',           'fk_asis_usr', 'observaciones');
        $agregarColUsuarioId('horarios_laborales',    'fk_hor_usr',  'color_fondo');
        $agregarColUsuarioId('organigrama_jerarquia', 'fk_org_usr',  'personal_jefe_id');

        // Asegurar índices de optimización
        $agregarIndice = function($tabla, $nombreIdx, $definicion) use ($pdo, $dbname) {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?");
            $chk->execute([$dbname, $tabla, $nombreIdx]);
            if ((int)$chk->fetchColumn() === 0) {
                try { $pdo->exec("ALTER TABLE `$tabla` ADD INDEX `$nombreIdx` $definicion"); } catch (PDOException $e) {}
            }
        };
        $agregarIndice('sesiones_usuarios',  'idx_ses_usr_tok',      '(`usuario_id`, `token`(64))');
        $agregarIndice('asistencias',        'idx_asis_fecha_est',   '(`fecha`, `estado_asistencia`)');
        $agregarIndice('cronograma_eventos', 'idx_crono_fecha_hora', '(`fecha`, `hora_inicio`)');
        $agregarIndice('auditoria_logs',     'idx_aud_fecha',        '(`fecha_hora`)');
        $agregarIndice('personal',           'idx_pers_est_ape',     '(`estado_laboral`, `apellidos`)');

        $agregarFK = function($tabla, $nombreFK, $definicion) use ($pdo, $dbname) {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
            $chk->execute([$dbname, $tabla, $nombreFK]);
            if ($chk->fetchColumn() == 0) {
                try { $pdo->exec("ALTER TABLE `$tabla` ADD CONSTRAINT `$nombreFK` $definicion"); } catch (PDOException $e) {}
            }
        };
        $pdo->exec("DELETE FROM `sesiones_usuarios` WHERE `usuario_id` NOT IN (SELECT `id` FROM `usuario`)");
        $pdo->exec("UPDATE `cronograma_eventos` SET `usuario_id` = NULL WHERE `usuario_id` IS NOT NULL AND `usuario_id` NOT IN (SELECT `id` FROM `usuario`)");
        $agregarFK('sesiones_usuarios', 'fk_ses_usr', 'FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE CASCADE');
        $agregarFK('cronograma_eventos', 'fk_crono_usr', 'FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL');

        // D. SEMILLA DE CATÁLOGOS DE NEGOCIO
        if ($pdo->query("SELECT COUNT(*) FROM cat_municipios")->fetchColumn() == 0) {
            $pdo->exec("INSERT IGNORE INTO cat_municipios (id, nombre) VALUES (1, 'Maracaibo'), (2, 'San Francisco')");
            $pdo->exec("INSERT IGNORE INTO cat_parroquias (id, cat_municipio_id, nombre) VALUES (1, 1, 'Chiquinquirá'), (2, 1, 'Olegario Villalobos'), (3, 2, 'San Francisco')");
        }
        if ($pdo->query("SELECT COUNT(*) FROM cat_dependencias")->fetchColumn() == 0) {
            $pdo->exec("INSERT IGNORE INTO cat_dependencias (id, codigo, nombre) VALUES (1, 'DEP-00241', 'Zona Educativa Zulia'), (2, 'DEP-00892', 'Plantel U.E.N Luis Urdaneta')");
        }
        if ($pdo->query("SELECT COUNT(*) FROM cat_cargos_nominales")->fetchColumn() == 0) {
            $pdo->exec("INSERT IGNORE INTO cat_cargos_nominales (id, codigo, denominacion) VALUES (1, 'DOC-IV', 'Docente IV'), (2, 'ADM-II', 'Asistente Administrativo II'), (3, 'OBR-I', 'Obrero de Mantenimiento')");
        }
        if ($pdo->query("SELECT COUNT(*) FROM cat_bancos")->fetchColumn() == 0) {
            $pdo->exec("INSERT IGNORE INTO cat_bancos (id, codigo, nombre) VALUES (1, '0102', 'Banco de Venezuela'), (2, '0105', 'Banco Mercantil'), (3, '0108', 'Banco Provincial'), (4, '0134', 'Banesco')");
        }
        if ($pdo->query("SELECT COUNT(*) FROM cat_patologias")->fetchColumn() == 0) {
            $pdo->exec("INSERT IGNORE INTO cat_patologias (id, tipo, nombre) VALUES (1, 'Alergia', 'Penicilina'), (2, 'Enfermedad Crónica', 'Hipertensión Arterial'), (3, 'Enfermedad Crónica', 'Diabetes Tipo II'), (4, 'Alergia', 'Polvo / Ácaros')");
        }
        if ($pdo->query("SELECT COUNT(*) FROM cat_tipos_personal")->fetchColumn() == 0) {
            $pdo->exec("INSERT IGNORE INTO cat_tipos_personal (id, nombre) VALUES (1, 'Docente'), (2, 'Administrativo'), (3, 'Obrero')");
            $pdo->exec("INSERT IGNORE INTO cat_cargos_areas (cat_tipo_personal_id, nombre, descripcion) VALUES 
                (1, 'Biología', 'Cátedra de Ciencias Naturales'), (1, 'Matemáticas', 'Cátedra de Ciencias Exactas'), 
                (2, 'Director/a', 'Dirección e Inspección del Plantel'), (2, 'Secretaria', 'Atención y Control de Expedientes'), 
                (3, 'Mantenimiento General', 'Mantenimiento de Planta Física')");
        }
        if ($pdo->query("SELECT COUNT(*) FROM cat_tipos_documentos")->fetchColumn() == 0) {
            $pdo->exec("INSERT IGNORE INTO cat_tipos_documentos (id, clave, nombre) VALUES
                (1, 'CED', 'Cédula de Identidad'), (2, 'FOT', 'Fotografía Tamaño Carnet'),
                (3, 'TIT', 'Título Universitario o Certificado'), (4, 'MED', 'Informe o Certificado Médico'),
                (5, 'SOP', 'Soporte de Justificación / Reposo'), (6, 'MEM', 'Memorándum o Acta Institucional'),
                (7, 'OTR', 'Otro Documento')");
        }

        // E. SEMILLA RBAC JERÁRQUICA COMPLETA
        $pdo->exec("INSERT IGNORE INTO `rol` (`id`, `nombre_rol`, `descripcion`) VALUES
            (1, 'SuperAdmin', 'Control total de módulos, vistas, permisos, seguridad y configuración'),
            (2, 'Gestor',     'Gestión operativa de personal, asistencias, horarios, cronograma y archivos sin eliminación'),
            (3, 'Operador',   'Operador de recepción: panel principal, registro diario de asistencias y consulta de cronograma')");

        $pdo->exec("INSERT IGNORE INTO `vistas` (`id`, `modulo_id`, `nombre_vista`, `ruta_acceso`, `descripcion`) VALUES
            (1,  1, 'Dashboard',               '/Pages/dashboard.php',           'bi-speedometer2'),
            (2,  1, 'Personal Docente',        '/Pages/personal.php?tipo=1',     'bi-book'),
            (3,  1, 'Personal Administrativo', '/Pages/personal.php?tipo=2',     'bi-pc-display'),
            (4,  1, 'Personal Obrero',         '/Pages/personal.php?tipo=3',     'bi-tools'),
            (5,  1, 'Organigrama',             '/Pages/organigrama.php',         'bi-diagram-3'),
            (6,  2, 'Calendario Laboral',      '/Pages/calendario.php',          'bi-calendar3'),
            (7,  2, 'Control Asistencias',     '/Pages/asistencias.php',         'bi-person-check'),
            (8,  2, 'Cronograma',              '/Pages/cronograma.php',          'bi-calendar-event'),
            (9,  2, 'Archivo Digital',         '/Pages/documentos.php',          'bi-folder2-open'),
            (10, 3, 'Auditoría',               '/Pages/historial.php',           'bi-clock-history'),
            (11, 3, 'Configuración',           '/Pages/configuracion.php',       'bi-gear'),
            (12, 3, 'Usuarios y Roles',        '/Pages/usuarios_roles.php',      'bi-shield-lock'),
            (13, 3, 'Exportar Reportes',       '/PHP/exportar.php',              'bi-cloud-arrow-down'),
            (14, 3, 'Importar Datos',          '/PHP/importar.php',              'bi-cloud-arrow-up')");

        $pdo->exec("INSERT IGNORE INTO `permisos` (`id`, `nombre_permiso`, `descripcion`) VALUES
            (1, 'LEER',     'Visualizar módulo, listado o expediente'),
            (2, 'CREAR',    'Registrar nuevos datos o subir archivos'),
            (3, 'EDITAR',   'Modificar información existente'),
            (4, 'ELIMINAR', 'Borrar registros o archivos'),
            (5, 'EXPORTAR', 'Emitir reportes descargables')");

        if ($pdo->query("SELECT COUNT(*) FROM `usuario` WHERE `nombre` = 'admin'")->fetchColumn() == 0) {
            $hAdmin = password_hash('admin123', PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO `usuario` (`id`, `nombre`, `email`, `password_hash`, `activo`) VALUES (1, 'admin', 'admin@urdaneta.edu.ve', ?, 1)")->execute([$hAdmin]);
        }
        if ($pdo->query("SELECT COUNT(*) FROM `usuario` WHERE `nombre` = 'gestor'")->fetchColumn() == 0) {
            $hGestor = password_hash('gestor123', PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO `usuario` (`nombre`, `email`, `password_hash`, `activo`) VALUES ('gestor', 'gestor@urdaneta.edu.ve', ?, 1)")->execute([$hGestor]);
        }
        if ($pdo->query("SELECT COUNT(*) FROM `usuario` WHERE `nombre` = 'operador'")->fetchColumn() == 0) {
            $hOper = password_hash('operador123', PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO `usuario` (`nombre`, `email`, `password_hash`, `activo`) VALUES ('operador', 'operador@urdaneta.edu.ve', ?, 1)")->execute([$hOper]);
        }

        $idAdmin = $pdo->query("SELECT id FROM usuario WHERE nombre = 'admin' LIMIT 1")->fetchColumn();
        $idGestor = $pdo->query("SELECT id FROM usuario WHERE nombre = 'gestor' LIMIT 1")->fetchColumn();
        $idOper = $pdo->query("SELECT id FROM usuario WHERE nombre = 'operador' LIMIT 1")->fetchColumn();

        if ($idAdmin)  $pdo->prepare("INSERT IGNORE INTO r_usuario_rol (usuario_id, rol_id) VALUES (?, 1)")->execute([$idAdmin]);
        if ($idGestor) $pdo->prepare("INSERT IGNORE INTO r_usuario_rol (usuario_id, rol_id) VALUES (?, 2)")->execute([$idGestor]);
        if ($idOper)   $pdo->prepare("INSERT IGNORE INTO r_usuario_rol (usuario_id, rol_id) VALUES (?, 3)")->execute([$idOper]);

        if ($pdo->query("SELECT COUNT(*) FROM r_modulo_rol")->fetchColumn() == 0) {
            foreach ([1, 2, 3] as $mId) {
                $pdo->prepare("INSERT INTO r_modulo_rol (rol_id, modulo_id, habilitado) VALUES (1, ?, 1)")->execute([$mId]);
                $rmrId = $pdo->lastInsertId();
                $vList = ($mId == 1) ? [1,2,3,4,5] : (($mId == 2) ? [6,7,8,9] : [10,11,12,13,14]);
                foreach ($vList as $vId) {
                    foreach ([1,2,3,4,5] as $pId) {
                        $pdo->prepare("INSERT IGNORE INTO vistas_permiso (r_modulo_rol_id, vista_id, permiso_id, permitido) VALUES (?, ?, ?, 1)")
                            ->execute([$rmrId, $vId, $pId]);
                    }
                }
            }

            foreach ([1, 2] as $mId) {
                $pdo->prepare("INSERT INTO r_modulo_rol (rol_id, modulo_id, habilitado) VALUES (2, ?, 1)")->execute([$mId]);
                $rmrId = $pdo->lastInsertId();
                $vList = ($mId == 1) ? [1,2,3,4,5] : [6,7,8,9];
                foreach ($vList as $vId) {
                    foreach ([1,2,3,5] as $pId) {
                        $pdo->prepare("INSERT IGNORE INTO vistas_permiso (r_modulo_rol_id, vista_id, permiso_id, permitido) VALUES (?, ?, ?, 1)")
                            ->execute([$rmrId, $vId, $pId]);
                    }
                }
            }

            $pdo->exec("INSERT INTO r_modulo_rol (rol_id, modulo_id, habilitado) VALUES (3, 1, 1)");
            $rmrOp1 = $pdo->lastInsertId();
            $pdo->prepare("INSERT IGNORE INTO vistas_permiso (r_modulo_rol_id, vista_id, permiso_id, permitido) VALUES (?, 1, 1, 1)")->execute([$rmrOp1]);

            $pdo->exec("INSERT INTO r_modulo_rol (rol_id, modulo_id, habilitado) VALUES (3, 2, 1)");
            $rmrOp2 = $pdo->lastInsertId();
            $pdo->prepare("INSERT IGNORE INTO vistas_permiso (r_modulo_rol_id, vista_id, permiso_id, permitido) VALUES (?, 7, 1, 1), (?, 7, 2, 1), (?, 8, 1, 1)")
                ->execute([$rmrOp2, $rmrOp2, $rmrOp2]);
        }

        // F. VISTAS SQL ANALÍTICAS PARA EL DASHBOARD
        $pdo->exec("CREATE OR REPLACE VIEW `vw_resumen_personal_categoria` AS
            SELECT t.id AS tipo_id, t.nombre AS categoria, COUNT(DISTINCT p.id) AS total_activos
            FROM cat_tipos_personal t
            LEFT JOIN cat_cargos_areas c ON t.id = c.cat_tipo_personal_id
            LEFT JOIN personal_cargos pc ON c.id = pc.cat_cargo_area_id AND pc.estado_cargo = 'Vigente'
            LEFT JOIN personal p ON pc.personal_id = p.id AND p.estado_laboral = 'Activo'
            GROUP BY t.id, t.nombre");

        $pdo->exec("CREATE OR REPLACE VIEW `vw_resumen_estados_laborales` AS
            SELECT estado_laboral, COUNT(*) AS total
            FROM personal
            GROUP BY estado_laboral");

        $pdo->exec("CREATE OR REPLACE VIEW `vw_asistencia_hoy` AS
            SELECT estado_asistencia, COUNT(*) AS total
            FROM asistencias
            WHERE fecha = CURDATE()
            GROUP BY estado_asistencia");

        $pdo->exec("CREATE OR REPLACE VIEW `vw_documentos_resumen` AS
            SELECT COUNT(*) AS total_documentos, COALESCE(SUM(tamano_bytes), 0) AS total_bytes
            FROM documentos");

        // G. PROCEDIMIENTO ALMACENADO DINÁMICO (1FN)
        $pdo->exec("DROP PROCEDURE IF EXISTS `sp_cierre_diario_asistencias`");
        $pdo->exec("CREATE PROCEDURE `sp_cierre_diario_asistencias`(IN p_fecha DATE)
        BEGIN
            DECLARE v_hora_cierre TIME DEFAULT '18:00:00';
            DECLARE v_dia_iso INT DEFAULT (WEEKDAY(p_fecha) + 1);
            DECLARE v_aplica TINYINT(1) DEFAULT 0;

            SELECT CAST(COALESCE((SELECT `valor` FROM `configuracion_sistema` WHERE `clave` = 'hora_fin_jornada' LIMIT 1), '18:00:00') AS TIME)
              INTO v_hora_cierre;

            SELECT COUNT(*) > 0 INTO v_aplica
            FROM `config_dias_cierre`
            WHERE `dia_iso` = v_dia_iso AND `activo` = 1;

            IF v_aplica = 1 THEN
                UPDATE `asistencias`
                SET `hora_salida` = v_hora_cierre,
                    `cierre_automatico` = 1,
                    `observaciones` = TRIM(CONCAT(IFNULL(`observaciones`, ''), ' [Salida cerrada automáticamente]'))
                WHERE `fecha` = p_fecha AND `hora_entrada` IS NOT NULL AND `hora_salida` IS NULL;

                INSERT INTO `asistencias` (`personal_id`, `fecha`, `estado_asistencia`, `cierre_automatico`, `observaciones`)
                SELECT p.id, p_fecha, 'Ausente', 1, '[Inasistencia automática al finalizar el día]'
                FROM `personal` p
                WHERE p.estado_laboral = 'Activo' AND p.fecha_ingreso <= p_fecha
                  AND NOT EXISTS (SELECT 1 FROM `asistencias` a WHERE a.personal_id = p.id AND a.fecha = p_fecha);
            END IF;
        END");

        $chkEv = $pdo->prepare("SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA = ? AND EVENT_NAME = 'ev_cierre_automatico_diario'");
        $chkEv->execute([$dbname]);
        if ($chkEv->fetchColumn() == 0) {
            try { $pdo->exec("SET GLOBAL event_scheduler = ON"); } catch (Exception $e) {}
            $pdo->exec("CREATE EVENT `ev_cierre_automatico_diario`
                ON SCHEDULE EVERY 1 DAY
                STARTS (TIMESTAMP(CURDATE()) + INTERVAL 23 HOUR + INTERVAL 59 MINUTE)
                DO CALL sp_cierre_diario_asistencias(CURDATE())");
        }
    }

    // Convertir marcadores __PENDING_BCRYPT__ (si se importó crud.sql directo) a hashes BCRYPT reales
    if (empty($_SESSION['bcrypt_seed_checked'])) {
        $pendientesBcrypt = $pdo->query("SELECT id, nombre FROM `usuario` WHERE `password_hash` = '__PENDING_BCRYPT__'")->fetchAll();
        if (!empty($pendientesBcrypt)) {
            $clavesDefault = ['admin' => 'admin123', 'gestor' => 'gestor123', 'operador' => 'operador123'];
            $stUpdHash = $pdo->prepare("UPDATE `usuario` SET `password_hash` = ? WHERE `id` = ?");
            foreach ($pendientesBcrypt as $pb) {
                $clavePlana = $clavesDefault[strtolower($pb['nombre'])] ?? 'admin123';
                $stUpdHash->execute([password_hash($clavePlana, PASSWORD_BCRYPT), $pb['id']]);
            }
        }
        $_SESSION['bcrypt_seed_checked'] = 1;
    }

} catch (PDOException $e) {
    die("<div style='padding:20px; background:#f8d7da; color:#721c24; border-radius:8px; font-family:sans-serif;'>
            <h3>⚠️ Error Crítico de Base de Datos:</h3>
            <p>" . htmlspecialchars($e->getMessage()) . "</p>
            <small>Verifique que el servicio de MySQL en XAMPP esté activo.</small>
         </div>");
}

// =========================================================================
// 3. HELPERS DE HORARIO DE JORNADA, SESIÓN, CSRF, ORIGEN Y ARCHIVOS SEGUROS
// =========================================================================
function obtenerConfigSistema($pdo, $clave, $default = '') {
    try {
        $st = $pdo->prepare("SELECT valor FROM configuracion_sistema WHERE clave = ? LIMIT 1");
        $st->execute([$clave]);
        $val = $st->fetchColumn();
        if ($val !== false && $val !== null && trim((string)$val) !== '') {
            return trim((string)$val);
        }
    } catch (PDOException $e) {}
    return $default;
}

function obtenerHoraInicioJornada($pdo) {
    $val = obtenerConfigSistema($pdo, 'hora_inicio_jornada', '07:00:00');
    if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', $val)) {
        return strlen($val) === 5 ? ($val . ':00') : $val;
    }
    return '07:00:00';
}

function obtenerHoraFinJornada($pdo) {
    $val = obtenerConfigSistema($pdo, 'hora_fin_jornada', '18:00:00');
    if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', $val)) {
        return strlen($val) === 5 ? ($val . ':00') : $val;
    }
    return '18:00:00';
}

function obtenerConfigDiasCierre($pdo) {
    try {
        $rows = $pdo->query("SELECT id, dia_iso, nombre_dia, abreviatura, activo FROM config_dias_cierre ORDER BY dia_iso ASC")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) return $rows;
    } catch (PDOException $e) {}
    return [
        ['id' => 1, 'dia_iso' => 1, 'nombre_dia' => 'Lunes',     'abreviatura' => 'LUN', 'activo' => 1],
        ['id' => 2, 'dia_iso' => 2, 'nombre_dia' => 'Martes',    'abreviatura' => 'MAR', 'activo' => 1],
        ['id' => 3, 'dia_iso' => 3, 'nombre_dia' => 'Miércoles', 'abreviatura' => 'MIÉ', 'activo' => 1],
        ['id' => 4, 'dia_iso' => 4, 'nombre_dia' => 'Jueves',    'abreviatura' => 'JUE', 'activo' => 1],
        ['id' => 5, 'dia_iso' => 5, 'nombre_dia' => 'Viernes',   'abreviatura' => 'VIE', 'activo' => 1],
        ['id' => 6, 'dia_iso' => 6, 'nombre_dia' => 'Sábado',    'abreviatura' => 'SÁB', 'activo' => 0],
        ['id' => 7, 'dia_iso' => 7, 'nombre_dia' => 'Domingo',   'abreviatura' => 'DOM', 'activo' => 0]
    ];
}

function obtenerDiasCierreJornada($pdo) {
    $dias = [];
    foreach (obtenerConfigDiasCierre($pdo) as $d) {
        if ((int)$d['activo'] === 1) $dias[] = (int)$d['dia_iso'];
    }
    return !empty($dias) ? implode(',', $dias) : '1,2,3,4,5';
}

function validarSesionContinua($pdo) {
    if (php_sapi_name() === 'cli') return;
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (in_array($script, ['procesar_login.php', 'logout.php', 'index.php', 'login.php'], true)) return;
    if (!isset($_SESSION['admin_id'])) return;

    $uid   = (int)$_SESSION['admin_id'];
    $token = $_SESSION['session_token'] ?? '';

    $esAjax = ($script === 'organigrama.php' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nodos']))
           || ($script === 'cronograma.php' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_accion']))
           || strpos($script, 'ajax_') === 0
           || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

    $invalidar = function($motivo) use ($esAjax) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        @session_destroy();
        if ($esAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Sesión expirada o revocada. Inicia sesión nuevamente.']);
        } else {
            header("Location: ../login.php?error=" . urlencode($motivo));
        }
        exit;
    };

    if ($uid <= 0 || $token === '') {
        $invalidar('sesion_invalida');
    }

    try {
        $stmt = $pdo->prepare("
            SELECT u.id, u.nombre, u.email, u.activo,
                   r.id AS rol_id, r.nombre_rol,
                   s.id AS sesion_id,
                   CASE WHEN s.fecha_expiracion IS NOT NULL AND s.fecha_expiracion <= NOW() THEN 1 ELSE 0 END AS sesion_expirada,
                   s.dispositivo_agente
            FROM usuario u
            LEFT JOIN r_usuario_rol ur ON u.id = ur.usuario_id
            LEFT JOIN rol r ON ur.rol_id = r.id
            LEFT JOIN sesiones_usuarios s ON s.usuario_id = u.id AND s.token = ?
            WHERE u.id = ?
            LIMIT 1
        ");
        $stmt->execute([$token, $uid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || (int)$row['activo'] !== 1) {
            if ($row && !empty($row['sesion_id'])) {
                $pdo->prepare("DELETE FROM sesiones_usuarios WHERE usuario_id = ?")->execute([$uid]);
            }
            $invalidar('cuenta_bloqueada');
        }

        if (empty($row['sesion_id'])) {
            $invalidar('sesion_revocada');
        }

        if ((int)$row['sesion_expirada'] === 1) {
            $pdo->prepare("DELETE FROM sesiones_usuarios WHERE id = ?")->execute([$row['sesion_id']]);
            $invalidar('sesion_expirada');
        }

        $uaActual   = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $uaGuardado = substr($row['dispositivo_agente'] ?? '', 0, 500);
        if ($uaGuardado !== '' && $uaActual !== '' && !hash_equals($uaGuardado, $uaActual)) {
            $pdo->prepare("DELETE FROM sesiones_usuarios WHERE id = ?")->execute([$row['sesion_id']]);
            $invalidar('sesion_dispositivo');
        }

        $_SESSION['admin_user']  = $row['nombre'];
        $_SESSION['admin_email'] = $row['email'];
        if (!empty($row['rol_id'])) {
            $_SESSION['rol_id']     = (int)$row['rol_id'];
            $_SESSION['rol_nombre'] = $row['nombre_rol'];
        }

        $pdo->prepare("UPDATE sesiones_usuarios SET fecha_expiracion = DATE_ADD(NOW(), INTERVAL 4 HOUR) WHERE id = ?")
            ->execute([$row['sesion_id']]);

    } catch (PDOException $e) {
        $invalidar('error_sesion');
    }
}

validarSesionContinua($pdo);

function generarTokenCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function campoCSRF() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generarTokenCSRF(), ENT_QUOTES, 'UTF-8') . '">';
}

function exigirCSRF($jsonResponse = false) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $tokenEnviado = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $tokenSesion  = $_SESSION['csrf_token'] ?? '';
    if ($tokenSesion === '' || !is_string($tokenEnviado) || !hash_equals($tokenSesion, $tokenEnviado)) {
        http_response_code(403);
        if ($jsonResponse) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Token de seguridad CSRF inválido o expirado. Recarga la página.']);
        } else {
            die("Solicitud rechazada (HTTP 403): Token de seguridad CSRF inválido o expirado. Vuelve atrás, recarga la página e inténtalo de nuevo.");
        }
        exit;
    }
}

function exigirOrigenLocal($jsonResponse = false) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $origenCheck = $origin !== '' ? $origin : $referer;
    if ($origenCheck !== '' && $host !== '') {
        $parsedHost = parse_url($origenCheck, PHP_URL_HOST);
        $parsedPort = parse_url($origenCheck, PHP_URL_PORT);
        $hostSinPuerto = explode(':', $host)[0];
        $reqHostFull = $parsedPort ? ($parsedHost . ':' . $parsedPort) : $parsedHost;
        if ($parsedHost && strcasecmp($parsedHost, $hostSinPuerto) !== 0 && strcasecmp($reqHostFull, $host) !== 0) {
            http_response_code(403);
            if ($jsonResponse) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => 'Origen de solicitud no autorizado (HTTP 403).']);
            } else {
                die("Origen de solicitud no autorizado (HTTP 403).");
            }
            exit;
        }
    }
}

function asegurarDirectorioDocumentos($directorio = null) {
    if ($directorio === null) {
        $directorio = dirname(__DIR__) . '/documentos/';
    }
    if (!file_exists($directorio)) {
        @mkdir($directorio, 0755, true);
    }
    $htaccess = rtrim($directorio, '/\\') . '/.htaccess';
    $reglas = "# =========================================================================\n"
            . "# BLOQUEO TOTAL DE ACCESO HTTP DIRECTO A EXPEDIENTES Y DOCUMENTOS\n"
            . "# Los archivos solo se sirven bajo autorizacion en PHP/descargar.php\n"
            . "# =========================================================================\n"
            . "Options -Indexes -ExecCGI\n"
            . "<IfModule mod_authz_core.c>\n"
            . "    Require all denied\n"
            . "</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n"
            . "    Order allow,deny\n"
            . "    Deny from all\n"
            . "</IfModule>\n";

    if (!file_exists($htaccess) || strpos((string)@file_get_contents($htaccess), 'Require all denied') === false) {
        @file_put_contents($htaccess, $reglas);
    }
}

function validarArchivoSubido($archivo, $maxBytes = 15728640) {
    if (!is_array($archivo) || empty($archivo['tmp_name']) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'No se recibió ningún archivo válido.'];
    }
    if (!is_uploaded_file($archivo['tmp_name'])) {
        return ['ok' => false, 'error' => 'Origen de archivo inválido.'];
    }
    $tamano = (int)($archivo['size'] ?? 0);
    if ($tamano <= 0 || $tamano > $maxBytes) {
        return ['ok' => false, 'error' => 'El archivo excede el tamaño máximo permitido (15 MB).'];
    }
    $ext = strtolower(pathinfo($archivo['name'] ?? '', PATHINFO_EXTENSION));
    $mimesPorExt = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/octet-stream', 'application/CDFV2'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream']
    ];
    if (!isset($mimesPorExt[$ext])) {
        return ['ok' => false, 'error' => 'Extensión de archivo no permitida.'];
    }
    $mimeReal = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mimeReal = finfo_file($finfo, $archivo['tmp_name']) ?: '';
            finfo_close($finfo);
        }
    } elseif (function_exists('mime_content_type')) {
        $mimeReal = mime_content_type($archivo['tmp_name']) ?: '';
    }
    if ($mimeReal !== '' && !in_array($mimeReal, $mimesPorExt[$ext], true)) {
        return ['ok' => false, 'error' => 'El contenido del archivo no coincide con su extensión.'];
    }
    $cabecera = @file_get_contents($archivo['tmp_name'], false, null, 0, 512);
    if ($cabecera !== false && stripos($cabecera, '<?php') !== false) {
        return ['ok' => false, 'error' => 'Archivo rechazado por contener código ejecutable.'];
    }
    return ['ok' => true, 'ext' => $ext, 'mime' => ($mimeReal ?: 'application/octet-stream'), 'tamano' => $tamano];
}

function sanitizarCeldaCSV($valor) {
    $str = (string)$valor;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

// =========================================================================
// 4. HELPERS DE NORMALIZACIÓN 3FN PARA CATÁLOGOS
// =========================================================================
function resolverBancoId($pdo, $nombreBanco, $cuenta = '') {
    $nombre = trim((string)$nombreBanco);
    $digitos = preg_replace('/[^0-9]/', '', (string)$cuenta);
    $cod = (strlen($digitos) >= 4) ? substr($digitos, 0, 4) : '';
    if ($nombre === '' && $cod === '') return null;
    if ($cod !== '') {
        $st = $pdo->prepare("SELECT id FROM cat_bancos WHERE codigo = ? LIMIT 1"); $st->execute([$cod]);
        if ($id = $st->fetchColumn()) return (int)$id;
    }
    if ($nombre !== '') {
        $st = $pdo->prepare("SELECT id FROM cat_bancos WHERE LOWER(nombre) = LOWER(?) LIMIT 1"); $st->execute([$nombre]);
        if ($id = $st->fetchColumn()) return (int)$id;
    }
    $codFinal = $cod !== '' ? $cod : strtoupper(substr(md5($nombre), 0, 4));
    $nomFinal = $nombre !== '' ? $nombre : ('Banco ' . $codFinal);
    $pdo->prepare("INSERT IGNORE INTO cat_bancos (codigo, nombre) VALUES (?, ?)")->execute([$codFinal, $nomFinal]);
    $st = $pdo->prepare("SELECT id FROM cat_bancos WHERE codigo = ? LIMIT 1"); $st->execute([$codFinal]);
    return (int)$st->fetchColumn() ?: null;
}

function normalizarCuentaBancaria($pdo, $nombreBanco, $cuentaRaw) {
    $bancoId = resolverBancoId($pdo, $nombreBanco, $cuentaRaw);
    $digitos = preg_replace('/[^0-9]/', '', (string)$cuentaRaw);
    if ($digitos === '') {
        $limpia = trim((string)$cuentaRaw);
        return [
            'cat_banco_id'  => $bancoId,
            'cuenta_sufijo' => ($limpia !== '' ? substr($limpia, 0, 30) : null)
        ];
    }
    if ($bancoId !== null && strlen($digitos) === 20) {
        $st = $pdo->prepare("SELECT codigo FROM cat_bancos WHERE id = ? LIMIT 1");
        $st->execute([$bancoId]);
        $codBanco = (string)$st->fetchColumn();
        if ($codBanco !== '' && strpos($digitos, $codBanco) === 0) {
            return [
                'cat_banco_id'  => $bancoId,
                'cuenta_sufijo' => substr($digitos, 4)
            ];
        }
    }
    return [
        'cat_banco_id'  => $bancoId,
        'cuenta_sufijo' => substr($digitos, 0, 30)
    ];
}

function expresionCuentaBancariaSQL($aliasPda = 'pda', $aliasBanco = 'cb') {
    return "CASE
        WHEN $aliasPda.cuenta_sufijo IS NULL OR $aliasPda.cuenta_sufijo = '' THEN NULL
        WHEN $aliasBanco.codigo IS NOT NULL AND CHAR_LENGTH($aliasPda.cuenta_sufijo) = 16
            THEN CONCAT($aliasBanco.codigo, $aliasPda.cuenta_sufijo)
        ELSE $aliasPda.cuenta_sufijo
    END";
}

function resolverDependenciaId($pdo, $nombreDep, $codigoDep = '') {
    $nombre = trim($nombreDep ?? ''); $codigo = trim($codigoDep ?? '');
    if ($nombre === '' && $codigo === '') return null;
    if ($codigo !== '') {
        $st = $pdo->prepare("SELECT id FROM cat_dependencias WHERE codigo = ? LIMIT 1"); $st->execute([$codigo]);
        if ($id = $st->fetchColumn()) return (int)$id;
    }
    if ($nombre !== '') {
        $st = $pdo->prepare("SELECT id FROM cat_dependencias WHERE LOWER(nombre) = LOWER(?) LIMIT 1"); $st->execute([$nombre]);
        if ($id = $st->fetchColumn()) return (int)$id;
    }
    $codFinal = $codigo !== '' ? $codigo : ('DEP-' . strtoupper(substr(md5($nombre), 0, 6)));
    $nomFinal = $nombre !== '' ? $nombre : $codFinal;
    $pdo->prepare("INSERT IGNORE INTO cat_dependencias (codigo, nombre) VALUES (?, ?)")->execute([$codFinal, $nomFinal]);
    $st = $pdo->prepare("SELECT id FROM cat_dependencias WHERE codigo = ? LIMIT 1"); $st->execute([$codFinal]);
    return (int)$st->fetchColumn() ?: null;
}

function resolverCargoNominalId($pdo, $denominacion, $codigoCargo = '') {
    $nombre = trim($denominacion ?? ''); $codigo = trim($codigoCargo ?? '');
    if ($nombre === '' && $codigo === '') return null;
    if ($codigo !== '') {
        $st = $pdo->prepare("SELECT id FROM cat_cargos_nominales WHERE codigo = ? LIMIT 1"); $st->execute([$codigo]);
        if ($id = $st->fetchColumn()) return (int)$id;
    }
    if ($nombre !== '') {
        $st = $pdo->prepare("SELECT id FROM cat_cargos_nominales WHERE LOWER(denominacion) = LOWER(?) LIMIT 1"); $st->execute([$nombre]);
        if ($id = $st->fetchColumn()) return (int)$id;
    }
    $codFinal = $codigo !== '' ? $codigo : ('CN-' . strtoupper(substr(md5($nombre), 0, 6)));
    $nomFinal = $nombre !== '' ? $nombre : $codFinal;
    $pdo->prepare("INSERT IGNORE INTO cat_cargos_nominales (codigo, denominacion) VALUES (?, ?)")->execute([$codFinal, $nomFinal]);
    $st = $pdo->prepare("SELECT id FROM cat_cargos_nominales WHERE codigo = ? LIMIT 1"); $st->execute([$codFinal]);
    return (int)$st->fetchColumn() ?: null;
}

function resolverParroquiaId($pdo, $municipio, $parroquia) {
    $mun = trim($municipio ?? ''); $par = trim($parroquia ?? '');
    if ($mun === '' && $par === '') return null;
    if ($mun === '') $mun = 'No Especificado'; if ($par === '') $par = 'General';
    $stM = $pdo->prepare("SELECT id FROM cat_municipios WHERE LOWER(nombre) = LOWER(?) LIMIT 1"); $stM->execute([$mun]);
    $munId = $stM->fetchColumn();
    if (!$munId) { $pdo->prepare("INSERT INTO cat_municipios (nombre) VALUES (?)")->execute([$mun]); $munId = $pdo->lastInsertId(); }
    $stP = $pdo->prepare("SELECT id FROM cat_parroquias WHERE cat_municipio_id = ? AND LOWER(nombre) = LOWER(?) LIMIT 1"); $stP->execute([$munId, $par]);
    $parId = $stP->fetchColumn();
    if (!$parId) { $pdo->prepare("INSERT INTO cat_parroquias (cat_municipio_id, nombre) VALUES (?, ?)")->execute([$munId, $par]); $parId = $pdo->lastInsertId(); }
    return (int)$parId;
}

function sincronizarPatologiasPersonal($pdo, $personal_id, $patologiasStr, $alergiasStr, $condicionesStr, $medicamentosStr) {
    $pdo->prepare("DELETE FROM personal_salud_patologias WHERE personal_id = ?")->execute([$personal_id]);
    $grupos = ['Enfermedad Crónica' => $patologiasStr, 'Alergia' => $alergiasStr, 'Condición Especial' => $condicionesStr];
    foreach ($grupos as $tipo => $cadena) {
        $items = array_filter(array_map('trim', preg_split('/[,;]+/', $cadena ?? '')));
        foreach ($items as $item) {
            if (in_array(mb_strtolower($item, 'UTF-8'), ['ninguna', 'ninguno', 'no', 'n/a', '-', 's/r'], true)) continue;
            $stPat = $pdo->prepare("SELECT id FROM cat_patologias WHERE tipo = ? AND LOWER(nombre) = LOWER(?) LIMIT 1");
            $stPat->execute([$tipo, $item]);
            $patId = $stPat->fetchColumn();
            if (!$patId) {
                $pdo->prepare("INSERT INTO cat_patologias (tipo, nombre) VALUES (?, ?)")->execute([$tipo, substr($item, 0, 100)]);
                $patId = $pdo->lastInsertId();
            }
            $pdo->prepare("INSERT IGNORE INTO personal_salud_patologias (personal_id, cat_patologia_id) VALUES (?, ?)")->execute([$personal_id, $patId]);
        }
    }

    // Normalización 1FN/3FN independiente para medicamentos permanentes
    $pdo->prepare("DELETE FROM personal_medicamentos WHERE personal_id = ?")->execute([$personal_id]);
    $medItems = array_filter(array_map('trim', preg_split('/[,;]+/', $medicamentosStr ?? '')));
    foreach ($medItems as $medItem) {
        if (in_array(mb_strtolower($medItem, 'UTF-8'), ['ninguno', 'ninguna', 'no', 'n/a', '-', 's/r'], true)) continue;
        $stMed = $pdo->prepare("SELECT id FROM cat_medicamentos WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
        $stMed->execute([$medItem]);
        $medId = $stMed->fetchColumn();
        if (!$medId) {
            $pdo->prepare("INSERT INTO cat_medicamentos (nombre) VALUES (?)")->execute([substr($medItem, 0, 150)]);
            $medId = $pdo->lastInsertId();
        }
        $pdo->prepare("INSERT IGNORE INTO personal_medicamentos (personal_id, cat_medicamento_id) VALUES (?, ?)")->execute([$personal_id, $medId]);
    }
}

// =========================================================================
// 5. AUDITORÍA, TELÉFONO Y MIDDLEWARE RBAC
// =========================================================================
function registrarHistorial($pdo, $tabla, $accion_str, $descripcion, $registro_id = null) {
    $usuario_id = $_SESSION['admin_id'] ?? null;
    $accion_enum = 'ACTUALIZAR';
    $str = strtoupper($accion_str);
    if (strpos($str, 'CREA') !== false) $accion_enum = 'CREAR';
    elseif (strpos($str, 'ELIM') !== false) $accion_enum = 'ELIMINAR';
    elseif (strpos($str, 'LOGIN') !== false) $accion_enum = 'LOGIN';
    elseif (strpos($str, 'CRITI') !== false) $accion_enum = 'ACCESO_CRITICO';
    elseif (strpos($str, 'EXPOR') !== false) $accion_enum = 'EXPORTAR';

    $stmt = $pdo->prepare("INSERT INTO auditoria_logs (usuario_id, accion, tabla_afectada, registro_id, detalle) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$usuario_id, $accion_enum, $tabla, $registro_id, substr($descripcion, 0, 255)]);
}

function formatearTelefono($telefono) {
    $tel = trim($telefono);
    if (empty($tel)) return '<span class="text-muted small">No registrado</span>';
    return '<span class="text-body fw-medium"><i class="bi bi-telephone-fill text-success me-2"></i>' . htmlspecialchars($tel) . '</span>';
}

function tienePermisoVista($pdo, $usuario_id, $ruta_acceso, $nombre_permiso = 'LEER') {
    if (empty($usuario_id)) return false;
    try {
        $sql = "
            SELECT COUNT(*) > 0 AS autorizado
            FROM usuario u
            JOIN r_usuario_rol ur ON u.id = ur.usuario_id
            JOIN r_modulo_rol mr ON ur.rol_id = mr.rol_id
            JOIN vistas_permiso vp ON mr.id = vp.r_modulo_rol_id
            JOIN vistas v ON vp.vista_id = v.id
            JOIN permisos p ON vp.permiso_id = p.id
            WHERE u.id = ?
              AND u.activo = TRUE
              AND v.ruta_acceso = ?
              AND p.nombre_permiso = ?
              AND mr.habilitado = TRUE
              AND vp.permitido = TRUE
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuario_id, $ruta_acceso, strtoupper($nombre_permiso)]);
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return false;
    }
}

function obtenerTiposPersonalPermitidos($pdo, $usuario_id, $nombre_permiso = 'LEER') {
    $permitidos = [];
    foreach ([1, 2, 3] as $t) {
        if (tienePermisoVista($pdo, $usuario_id, '/Pages/personal.php?tipo=' . $t, $nombre_permiso)) {
            $permitidos[] = $t;
        }
    }
    return $permitidos;
}

function exigirAccesoVista($pdo, $ruta_acceso, $nombre_permiso = 'LEER') {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: ../login.php");
        exit;
    }
    $uid = $_SESSION['admin_id'];
    if (!tienePermisoVista($pdo, $uid, $ruta_acceso, $nombre_permiso)) {
        http_response_code(403);
        include '../Includes/header.php';
        include '../Includes/sidebar.php';
        echo '<div class="alert alert-danger shadow-sm p-4 text-center rounded-4 mt-5">
                <i class="bi bi-shield-lock-fill fs-1 d-block mb-2"></i>
                <h4>Acceso Denegado (HTTP 403)</h4>
                <p class="mb-0">Tu rol no posee permiso <strong>' . htmlspecialchars($nombre_permiso) . '</strong> habilitado para la vista <code>' . htmlspecialchars($ruta_acceso) . '</code>.</p>
              </div>';
        include '../Includes/footer.php';
        exit;
    }
}

function obtenerSidebarRBAC($pdo, $usuario_id) {
    $sql = "
        SELECT DISTINCT m.id AS modulo_id, m.nombre_modulo, m.orden,
               v.id AS vista_id, v.nombre_vista, v.ruta_acceso, v.descripcion AS icono
        FROM r_usuario_rol ur
        JOIN r_modulo_rol mr ON ur.rol_id = mr.rol_id
        JOIN modulo m ON mr.modulo_id = m.id
        JOIN vistas_permiso vp ON mr.id = vp.r_modulo_rol_id
        JOIN vistas v ON vp.vista_id = v.id
        JOIN permisos p ON vp.permiso_id = p.id
        WHERE ur.usuario_id = ?
          AND mr.habilitado = TRUE
          AND vp.permitido = TRUE
          AND p.nombre_permiso = 'LEER'
          AND v.ruta_acceso LIKE '/Pages/%'
        ORDER BY m.orden ASC, v.id ASC
    ";
    $st = $pdo->prepare($sql);
    $st->execute([$usuario_id]);
    $agrupado = [];
    foreach ($st->fetchAll() as $row) {
        $agrupado[$row['nombre_modulo']][] = $row;
    }
    return $agrupado;
}

function _mapearRecursoARuta($nombre_recurso) {
    if ($nombre_recurso === 'expediente_personal') {
        $t = intval($_GET['tipo'] ?? 1);
        return '/Pages/personal.php?tipo=' . (in_array($t, [1,2,3], true) ? $t : 1);
    }
    $mapa = [
        'asistencias'   => '/Pages/asistencias.php',
        'organigrama'   => '/Pages/organigrama.php',
        'documentos'    => '/Pages/documentos.php',
        'cronograma'    => '/Pages/cronograma.php',
        'configuracion' => '/Pages/configuracion.php',
        'horarios'      => '/Pages/calendario.php',
        'auditoria'     => '/Pages/historial.php'
    ];
    return $mapa[$nombre_recurso] ?? '/Pages/dashboard.php';
}

function tienePermisoReBAC($pdo, $usuario_id, $nombre_recurso, $accion = 'leer', $objeto_id = 0) {
    return tienePermisoVista($pdo, $usuario_id, _mapearRecursoARuta($nombre_recurso), strtoupper($accion));
}

function exigirPermisoReBAC($pdo, $nombre_recurso, $accion = 'leer', $objeto_id = 0) {
    exigirAccesoVista($pdo, _mapearRecursoARuta($nombre_recurso), strtoupper($accion));
}

function obtenerPerfilSeguridad($pdo, $usuario_id) {
    $stmt = $pdo->prepare("
        SELECT u.nombre AS username, u.email, r.id AS rol_id, r.nombre_rol AS rol_nombre
        FROM usuario u
        LEFT JOIN r_usuario_rol ur ON u.id = ur.usuario_id
        LEFT JOIN rol r ON ur.rol_id = r.id
        WHERE u.id = ?
        LIMIT 1
    ");
    $stmt->execute([$usuario_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// =========================================================================
// 6. SUBSISTEMA DE CIFRADO EN REPOSO LOCAL (AES-256-GCM) Y VERIFICACIÓN
// =========================================================================
if (!defined('ACCESO_SISTEMA_LU')) {
    define('ACCESO_SISTEMA_LU', true);
}

function obtenerLlaveCifradoMaestra() {
    $rutaLlave = __DIR__ . '/clave_cifrado.php';
    if (!file_exists($rutaLlave)) {
        $bytes = random_bytes(32);
        $hex = bin2hex($bytes);
        $contenido = "<?php\n"
                   . "if (!defined('ACCESO_SISTEMA_LU')) { http_response_code(403); exit; }\n"
                   . "return '$hex';\n";
        @file_put_contents($rutaLlave, $contenido);
    }
    $hexClave = require $rutaLlave;
    return hex2bin($hexClave);
}

function encriptarArchivoLocal($rutaFisica) {
    if (!file_exists($rutaFisica) || !is_file($rutaFisica)) return false;
    $contenidoPlano = file_get_contents($rutaFisica);
    if ($contenidoPlano === false) return false;
    if (strpos($contenidoPlano, "LUENC1\0") === 0) return true;

    $llave = obtenerLlaveCifradoMaestra();
    $iv = openssl_random_pseudo_bytes(12);
    $tag = '';

    $cifrado = openssl_encrypt(
        $contenidoPlano,
        'aes-256-gcm',
        $llave,
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        'LU_DOC_AUTH',
        16
    );
    if ($cifrado === false) return false;

    $paquete = "LUENC1\0" . $iv . $tag . $cifrado;
    return file_put_contents($rutaFisica, $paquete, LOCK_EX) !== false;
}

function desencriptarArchivoLocal($rutaFisica) {
    if (!file_exists($rutaFisica) || !is_file($rutaFisica)) return false;
    $datos = file_get_contents($rutaFisica);
    if ($datos === false) return false;

    if (strpos($datos, "LUENC1\0") !== 0) {
        return $datos;
    }

    $llave = obtenerLlaveCifradoMaestra();
    $iv  = substr($datos, 7, 12);
    $tag = substr($datos, 19, 16);
    $cifrado = substr($datos, 35);

    $plano = openssl_decrypt(
        $cifrado,
        'aes-256-gcm',
        $llave,
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        'LU_DOC_AUTH'
    );
    return $plano !== false ? $plano : false;
}

function resolverRutaFisicaDocumento($rutaAlmacenada) {
    if (file_exists($rutaAlmacenada) && is_file($rutaAlmacenada)) {
        return realpath($rutaAlmacenada);
    }
    $base = dirname(__DIR__) . '/documentos/';
    $nombre = basename($rutaAlmacenada);
    if ($nombre !== '' && file_exists($base . $nombre) && is_file($base . $nombre)) {
        return realpath($base . $nombre);
    }
    return false;
}

function verificarEstadoArchivoLocal($rutaAlmacenada, $hashGuardado = '') {
    $real = resolverRutaFisicaDocumento($rutaAlmacenada);
    if (!$real) {
        return ['existe' => false, 'cifrado' => false, 'integro' => false];
    }

    $fp = @fopen($real, 'rb');
    if (!$fp) {
        return ['existe' => false, 'cifrado' => false, 'integro' => false];
    }
    $header = fread($fp, 7);
    fclose($fp);

    $esCifrado = ($header === "LUENC1\0");
    if ($esCifrado) {
        $plano = desencriptarArchivoLocal($real);
        $integro = ($plano !== false) && (empty($hashGuardado) || hash('sha256', $plano) === $hashGuardado);
    } else {
        $integro = empty($hashGuardado) || (hash_file('sha256', $real) === $hashGuardado);
    }

    return ['existe' => true, 'cifrado' => $esCifrado, 'integro' => $integro];
}
?>