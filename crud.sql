-- =========================================================================
-- SISTEMA DE GESTIÓN DE RRHH - U.E.N. LUIS URDANETA (RBAC + 3FN ESTRICTA)
-- Compatible con MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- =========================================================================

DROP DATABASE IF EXISTS `crud`;
CREATE DATABASE `crud` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `crud`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "-04:00";
START TRANSACTION;

-- -------------------------------------------------------------------------
-- 1. SUBSISTEMA OBLIGATORIO RBAC JERÁRQUICO Y AUDITORÍA (9 TABLAS + SESIONES)
-- -------------------------------------------------------------------------

CREATE TABLE `usuario` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL UNIQUE,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `activo` BOOLEAN DEFAULT TRUE,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `rol` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre_rol` VARCHAR(50) NOT NULL UNIQUE,
  `descripcion` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `modulo` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre_modulo` VARCHAR(60) NOT NULL UNIQUE,
  `descripcion` VARCHAR(255) DEFAULT NULL,
  `icono` VARCHAR(50) DEFAULT NULL,
  `orden` INT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `vistas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `modulo_id` INT NOT NULL,
  `nombre_vista` VARCHAR(80) NOT NULL,
  `ruta_acceso` VARCHAR(120) NOT NULL UNIQUE,
  `descripcion` VARCHAR(255) DEFAULT NULL,
  CONSTRAINT `fk_vistas_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulo`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `permisos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre_permiso` VARCHAR(50) NOT NULL UNIQUE,
  `descripcion` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `r_usuario_rol` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `rol_id` INT NOT NULL,
  `fecha_asignacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_usuario_rol` (`usuario_id`, `rol_id`),
  CONSTRAINT `fk_rur_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rur_rol` FOREIGN KEY (`rol_id`) REFERENCES `rol`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `r_modulo_rol` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `rol_id` INT NOT NULL,
  `modulo_id` INT NOT NULL,
  `habilitado` BOOLEAN DEFAULT TRUE,
  UNIQUE KEY `uk_modulo_rol` (`rol_id`, `modulo_id`),
  CONSTRAINT `fk_rmr_rol` FOREIGN KEY (`rol_id`) REFERENCES `rol`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rmr_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulo`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `vistas_permiso` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `r_modulo_rol_id` INT NOT NULL,
  `vista_id` INT NOT NULL,
  `permiso_id` INT NOT NULL,
  `permitido` BOOLEAN DEFAULT TRUE,
  UNIQUE KEY `uk_vp` (`r_modulo_rol_id`, `vista_id`, `permiso_id`),
  CONSTRAINT `fk_vp_rmr` FOREIGN KEY (`r_modulo_rol_id`) REFERENCES `r_modulo_rol`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vp_vista` FOREIGN KEY (`vista_id`) REFERENCES `vistas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vp_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `auditoria_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NULL,
  `accion` VARCHAR(100) NOT NULL,
  `tabla_afectada` VARCHAR(50) NOT NULL,
  `registro_id` INT NULL,
  `detalle` VARCHAR(255) DEFAULT NULL,
  `fecha_hora` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_aud_fecha` (`fecha_hora`),
  CONSTRAINT `fk_aud_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `sesiones_usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `token` VARCHAR(255) NULL,
  `ip_direccion` VARCHAR(45) NULL,
  `dispositivo_agente` TEXT NULL,
  `fecha_inicio` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `fecha_expiracion` TIMESTAMP NULL,
  KEY `idx_ses_usr_tok` (`usuario_id`, `token`(64)),
  CONSTRAINT `fk_ses_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `configuracion_sistema` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `clave` VARCHAR(60) NOT NULL UNIQUE,
  `valor` VARCHAR(255) NOT NULL,
  `descripcion` VARCHAR(255) DEFAULT NULL,
  `actualizado_en` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `config_dias_cierre` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `dia_iso` TINYINT NOT NULL UNIQUE,
  `nombre_dia` VARCHAR(15) NOT NULL,
  `abreviatura` VARCHAR(5) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------------------
-- 2. CATÁLOGOS DE NEGOCIO NORMALIZADOS (11 TABLAS)
-- -------------------------------------------------------------------------

CREATE TABLE `cat_municipios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_parroquias` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cat_municipio_id` INT NOT NULL,
  `nombre` VARCHAR(80) NOT NULL,
  UNIQUE KEY `uk_mp` (`cat_municipio_id`, `nombre`),
  CONSTRAINT `fk_par_mun` FOREIGN KEY (`cat_municipio_id`) REFERENCES `cat_municipios`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_dependencias` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo` VARCHAR(50) NOT NULL UNIQUE,
  `nombre` VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_cargos_nominales` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo` VARCHAR(50) NOT NULL UNIQUE,
  `denominacion` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_bancos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo` CHAR(4) NOT NULL UNIQUE,
  `nombre` VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_tipos_personal` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_cargos_areas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cat_tipo_personal_id` INT NOT NULL,
  `nombre` VARCHAR(100) NOT NULL,
  `descripcion` VARCHAR(255) DEFAULT 'Cátedra / Función institucional.',
  CONSTRAINT `fk_ca_tipo` FOREIGN KEY (`cat_tipo_personal_id`) REFERENCES `cat_tipos_personal`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_patologias` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tipo` ENUM('Alergia','Enfermedad Crónica','Condición Especial','Otra') NOT NULL,
  `nombre` VARCHAR(100) NOT NULL,
  UNIQUE KEY `uk_tn` (`tipo`, `nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_medicamentos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_tipos_documentos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `clave` CHAR(3) NOT NULL UNIQUE,
  `nombre` VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cat_roles_participacion` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(60) NOT NULL UNIQUE,
  `color_badge` VARCHAR(20) NOT NULL DEFAULT 'secondary',
  `es_sistema` TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------------------
-- 3. ENTIDADES DE NEGOCIO RRHH 3FN (13 TABLAS + FK ESTRICTAS + ARCO EXCLUSIVO)
-- -------------------------------------------------------------------------

CREATE TABLE `personal` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cedula` VARCHAR(20) NOT NULL UNIQUE,
  `nombres` VARCHAR(80) NOT NULL,
  `apellidos` VARCHAR(80) NOT NULL,
  `fecha_nacimiento` DATE DEFAULT NULL,
  `fecha_ingreso` DATE NOT NULL,
  `estado_laboral` ENUM('Activo','Permiso','Reposo','Inactivo','Jubilado') DEFAULT 'Activo',
  `usuario_id` INT NULL,
  `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_pers_est_ape` (`estado_laboral`, `apellidos`),
  CONSTRAINT `fk_pers_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `personal_cargos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `personal_id` INT NOT NULL,
  `cat_cargo_area_id` INT NOT NULL,
  `fecha_asignacion` DATE NOT NULL,
  `estado_cargo` ENUM('Vigente','Finalizado') DEFAULT 'Vigente',
  CONSTRAINT `fk_pc_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pc_cargo` FOREIGN KEY (`cat_cargo_area_id`) REFERENCES `cat_cargos_areas`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `personal_contactos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `personal_id` INT NOT NULL,
  `tipo_contacto` ENUM('Teléfono Personal','Teléfono Emergencia','Email','Dirección','Dirección Habitación') NOT NULL,
  `valor` VARCHAR(255) NOT NULL,
  CONSTRAINT `fk_pcon_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `personal_datos_adicionales` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `personal_id` INT NOT NULL UNIQUE,
  `estado_civil` ENUM('Soltero/a','Casado/a','Divorciado/a','Viudo/a','Concubinato') DEFAULT 'Soltero/a',
  `cantidad_hijos` INT DEFAULT 0,
  `nivel_academico` VARCHAR(100) DEFAULT NULL,
  `tipo_sangre` VARCHAR(5) DEFAULT NULL,
  `talla_camisa` VARCHAR(10) DEFAULT NULL,
  `talla_pantalon` VARCHAR(10) DEFAULT NULL,
  `talla_calzado` VARCHAR(10) DEFAULT NULL,
  `cat_banco_id` INT DEFAULT NULL,
  `cuenta_sufijo` VARCHAR(30) DEFAULT NULL,
  `etnia` VARCHAR(50) DEFAULT NULL,
  `fecha_ingreso_mppe` DATE DEFAULT NULL,
  `cat_dependencia_id` INT DEFAULT NULL,
  `turno` ENUM('Mañana','Tarde','Completo','Integral','Nocturno') DEFAULT 'Mañana',
  `cat_cargo_nominal_id` INT DEFAULT NULL,
  `horas_laborales` INT DEFAULT 0,
  `cat_parroquia_id` INT DEFAULT NULL,
  `centro_votacion` VARCHAR(150) DEFAULT NULL,
  CONSTRAINT `fk_pda_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pda_banco` FOREIGN KEY (`cat_banco_id`) REFERENCES `cat_bancos`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pda_dep` FOREIGN KEY (`cat_dependencia_id`) REFERENCES `cat_dependencias`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pda_cn` FOREIGN KEY (`cat_cargo_nominal_id`) REFERENCES `cat_cargos_nominales`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pda_parr` FOREIGN KEY (`cat_parroquia_id`) REFERENCES `cat_parroquias`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `personal_salud_patologias` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `personal_id` INT NOT NULL,
  `cat_patologia_id` INT NOT NULL,
  `observaciones` TEXT DEFAULT NULL,
  UNIQUE KEY `uk_pp` (`personal_id`, `cat_patologia_id`),
  CONSTRAINT `fk_psp_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_psp_pat` FOREIGN KEY (`cat_patologia_id`) REFERENCES `cat_patologias`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `personal_medicamentos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `personal_id` INT NOT NULL,
  `cat_medicamento_id` INT NOT NULL,
  `observaciones` VARCHAR(255) DEFAULT NULL,
  UNIQUE KEY `uk_pm` (`personal_id`, `cat_medicamento_id`),
  CONSTRAINT `fk_pm_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pm_med` FOREIGN KEY (`cat_medicamento_id`) REFERENCES `cat_medicamentos`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `documentos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cat_tipo_documento_id` INT NOT NULL,
  `codigo_archivo` VARCHAR(100) NOT NULL UNIQUE,
  `nombre_original` VARCHAR(200) NOT NULL,
  `ruta_archivo` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `tamano_bytes` BIGINT DEFAULT 0,
  `hash_verificacion` VARCHAR(64) DEFAULT NULL,
  `usuario_id` INT NULL,
  `fecha_subida` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_doc_tipo` FOREIGN KEY (`cat_tipo_documento_id`) REFERENCES `cat_tipos_documentos`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_doc_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `asistencias` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `personal_id` INT NOT NULL,
  `fecha` DATE NOT NULL,
  `hora_entrada` TIME DEFAULT NULL,
  `hora_salida` TIME DEFAULT NULL,
  `estado_asistencia` ENUM('Presente','Ausente','Retardo','Falta Justificada') NOT NULL,
  `cierre_automatico` TINYINT(1) NOT NULL DEFAULT 0,
  `observaciones` VARCHAR(255) DEFAULT NULL,
  `usuario_id` INT NULL,
  UNIQUE KEY `asistencia_unica` (`personal_id`, `fecha`),
  KEY `idx_asis_fecha_est` (`fecha`, `estado_asistencia`),
  CONSTRAINT `fk_asis_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_asis_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `horarios_laborales` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `personal_id` INT NOT NULL,
  `dia_semana` ENUM('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo') NOT NULL,
  `hora_inicio` TIME NOT NULL,
  `hora_fin` TIME NOT NULL,
  `actividad` VARCHAR(150) NOT NULL,
  `color_fondo` VARCHAR(50) DEFAULT 'bg-primary',
  `usuario_id` INT NULL,
  CONSTRAINT `fk_hor_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hor_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cronograma_eventos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fecha` DATE NOT NULL,
  `hora_inicio` TIME NOT NULL,
  `hora_fin` TIME NOT NULL,
  `titulo` VARCHAR(150) NOT NULL,
  `descripcion` TEXT DEFAULT NULL,
  `usuario_id` INT NULL,
  KEY `idx_crono_fecha_hora` (`fecha`, `hora_inicio`),
  CONSTRAINT `fk_crono_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cronograma_participantes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cronograma_evento_id` INT NOT NULL,
  `personal_id` INT NOT NULL,
  `cat_rol_participacion_id` INT NOT NULL DEFAULT 3,
  UNIQUE KEY `uk_ep` (`cronograma_evento_id`, `personal_id`),
  CONSTRAINT `fk_cp_ev`   FOREIGN KEY (`cronograma_evento_id`)     REFERENCES `cronograma_eventos`(`id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_cp_pers` FOREIGN KEY (`personal_id`)              REFERENCES `personal`(`id`)                ON DELETE CASCADE,
  CONSTRAINT `fk_cp_rol`  FOREIGN KEY (`cat_rol_participacion_id`) REFERENCES `cat_roles_participacion`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `organigrama_jerarquia` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `personal_id` INT NOT NULL UNIQUE,
  `personal_jefe_id` INT DEFAULT NULL,
  `usuario_id` INT NULL,
  `fecha_asignacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado_jerarquia` ENUM('Vigente','Reasignado') DEFAULT 'Vigente',
  CONSTRAINT `fk_org_pers` FOREIGN KEY (`personal_id`) REFERENCES `personal`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_org_jefe` FOREIGN KEY (`personal_jefe_id`) REFERENCES `personal`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_org_usr`  FOREIGN KEY (`usuario_id`) REFERENCES `usuario`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `documentos_enlaces` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------------------
-- 4. POBLADO DE CATÁLOGOS BASE Y PARÁMETROS DEL SISTEMA
-- -------------------------------------------------------------------------

INSERT INTO `configuracion_sistema` (`clave`, `valor`, `descripcion`) VALUES
('hora_inicio_jornada', '07:00:00', 'Hora oficial de inicio de la jornada laboral'),
('hora_fin_jornada', '18:00:00', 'Hora oficial de cierre automático de la jornada laboral');

INSERT INTO `config_dias_cierre` (`id`, `dia_iso`, `nombre_dia`, `abreviatura`, `activo`) VALUES
(1, 1, 'Lunes',     'LUN', 1),
(2, 2, 'Martes',    'MAR', 1),
(3, 3, 'Miércoles', 'MIÉ', 1),
(4, 4, 'Jueves',    'JUE', 1),
(5, 5, 'Viernes',   'VIE', 1),
(6, 6, 'Sábado',    'SÁB', 0),
(7, 7, 'Domingo',   'DOM', 0);

INSERT INTO `cat_municipios` (`id`, `nombre`) VALUES
(1, 'Maracaibo'), (2, 'San Francisco');

INSERT INTO `cat_parroquias` (`id`, `cat_municipio_id`, `nombre`) VALUES
(1, 1, 'Chiquinquirá'),
(2, 1, 'Olegario Villalobos'),
(3, 2, 'San Francisco');

INSERT INTO `cat_dependencias` (`id`, `codigo`, `nombre`) VALUES
(1, 'DEP-00241', 'Zona Educativa Zulia'),
(2, 'DEP-00892', 'Plantel U.E.N Luis Urdaneta');

INSERT INTO `cat_cargos_nominales` (`id`, `codigo`, `denominacion`) VALUES
(1, 'DOC-IV', 'Docente IV'),
(2, 'ADM-II', 'Asistente Administrativo II'),
(3, 'OBR-I', 'Obrero de Mantenimiento');

INSERT INTO `cat_bancos` (`id`, `codigo`, `nombre`) VALUES
(1, '0102', 'Banco de Venezuela'),
(2, '0105', 'Banco Mercantil'),
(3, '0108', 'Banco Provincial'),
(4, '0134', 'Banesco');

INSERT INTO `cat_tipos_personal` (`id`, `nombre`) VALUES
(1, 'Docente'), (2, 'Administrativo'), (3, 'Obrero');

INSERT INTO `cat_cargos_areas` (`cat_tipo_personal_id`, `nombre`, `descripcion`) VALUES
(1, 'Biología', 'Cátedra de Ciencias Naturales'),
(1, 'Matemáticas', 'Cátedra de Ciencias Exactas'),
(2, 'Director/a', 'Dirección e Inspección del Plantel'),
(2, 'Secretaria', 'Atención y Control de Expedientes'),
(3, 'Mantenimiento General', 'Mantenimiento de Planta Física');

INSERT INTO `cat_patologias` (`id`, `tipo`, `nombre`) VALUES
(1, 'Alergia', 'Penicilina'),
(2, 'Enfermedad Crónica', 'Hipertensión Arterial'),
(3, 'Enfermedad Crónica', 'Diabetes Tipo II'),
(4, 'Alergia', 'Polvo / Ácaros');

INSERT INTO `cat_medicamentos` (`id`, `nombre`) VALUES
(1, 'Losartán 50mg'),
(2, 'Loratadina según indicación'),
(3, 'Metformina 850mg');

INSERT INTO `cat_tipos_documentos` (`id`, `clave`, `nombre`) VALUES
(1, 'CED', 'Cédula de Identidad'),
(2, 'FOT', 'Fotografía Tamaño Carnet'),
(3, 'TIT', 'Título Universitario o Certificado'),
(4, 'MED', 'Informe o Certificado Médico'),
(5, 'SOP', 'Soporte de Justificación / Reposo'),
(6, 'MEM', 'Memorándum o Acta Institucional'),
(7, 'OTR', 'Otro Documento');

INSERT INTO `cat_roles_participacion` (`id`, `nombre`, `color_badge`, `es_sistema`) VALUES
(1, 'Organizador', 'primary', 1),
(2, 'Ponente', 'info', 1),
(3, 'Asistente', 'secondary', 1),
(4, 'Apoyo', 'warning', 1);

-- -------------------------------------------------------------------------
-- 5. POBLADO DE MATRIZ RBAC JERÁRQUICA
-- -------------------------------------------------------------------------

INSERT INTO `rol` (`id`, `nombre_rol`, `descripcion`) VALUES
(1, 'SuperAdmin', 'Control total de módulos, vistas, permisos, seguridad y configuración'),
(2, 'Gestor',     'Gestión operativa de personal, asistencias, horarios, cronograma y archivos sin eliminación'),
(3, 'Operador',   'Operador de recepción: panel principal, registro diario de asistencias y consulta de cronograma');

INSERT INTO `modulo` (`id`, `nombre_modulo`, `descripcion`, `icono`, `orden`) VALUES
(1, 'Personal', 'Directorio institucional, cargos y estructura jerárquica', 'bi-people', 1),
(2, 'Gestión',  'Horarios, control diario de asistencias, eventos y archivos', 'bi-kanban', 2),
(3, 'Sistema',  'Auditoría, ajustes visuales, respaldos y administración de accesos', 'bi-gear', 3);

INSERT INTO `vistas` (`id`, `modulo_id`, `nombre_vista`, `ruta_acceso`, `descripcion`) VALUES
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
(14, 3, 'Importar Datos',          '/PHP/importar.php',              'bi-cloud-arrow-up');

INSERT INTO `permisos` (`id`, `nombre_permiso`, `descripcion`) VALUES
(1, 'LEER',     'Visualizar módulo, listado o expediente'),
(2, 'CREAR',    'Registrar nuevos datos o subir archivos'),
(3, 'EDITAR',   'Modificar información existente'),
(4, 'ELIMINAR', 'Borrar registros o archivos'),
(5, 'EXPORTAR', 'Emitir reportes descargables');

-- Cuentas base (PHP/connection.php convierte __PENDING_BCRYPT__ en PASSWORD_BCRYPT real)
-- Claves iniciales: admin -> admin123 | gestor -> gestor123 | operador -> operador123
INSERT INTO `usuario` (`id`, `nombre`, `email`, `password_hash`, `activo`) VALUES
(1, 'admin',    'admin@urdaneta.edu.ve',    '__PENDING_BCRYPT__', 1),
(2, 'gestor',   'gestor@urdaneta.edu.ve',   '__PENDING_BCRYPT__', 1),
(3, 'operador', 'operador@urdaneta.edu.ve', '__PENDING_BCRYPT__', 1);

INSERT INTO `r_usuario_rol` (`usuario_id`, `rol_id`) VALUES
(1, 1),
(2, 2),
(3, 3);

INSERT INTO `r_modulo_rol` (`id`, `rol_id`, `modulo_id`, `habilitado`) VALUES
(1, 1, 1, 1), (2, 1, 2, 1), (3, 1, 3, 1),
(4, 2, 1, 1), (5, 2, 2, 1),
(6, 3, 1, 1), (7, 3, 2, 1);

INSERT INTO `vistas_permiso` (`r_modulo_rol_id`, `vista_id`, `permiso_id`, `permitido`) VALUES
(1,1,1,1),(1,1,2,1),(1,1,3,1),(1,1,4,1),(1,1,5,1),
(1,2,1,1),(1,2,2,1),(1,2,3,1),(1,2,4,1),(1,2,5,1),
(1,3,1,1),(1,3,2,1),(1,3,3,1),(1,3,4,1),(1,3,5,1),
(1,4,1,1),(1,4,2,1),(1,4,3,1),(1,4,4,1),(1,4,5,1),
(1,5,1,1),(1,5,2,1),(1,5,3,1),(1,5,4,1),(1,5,5,1),
(2,6,1,1),(2,6,2,1),(2,6,3,1),(2,6,4,1),(2,6,5,1),
(2,7,1,1),(2,7,2,1),(2,7,3,1),(2,7,4,1),(2,7,5,1),
(2,8,1,1),(2,8,2,1),(2,8,3,1),(2,8,4,1),(2,8,5,1),
(2,9,1,1),(2,9,2,1),(2,9,3,1),(2,9,4,1),(2,9,5,1),
(3,10,1,1),(3,10,2,1),(3,10,3,1),(3,10,4,1),(3,10,5,1),
(3,11,1,1),(3,11,2,1),(3,11,3,1),(3,11,4,1),(3,11,5,1),
(3,12,1,1),(3,12,2,1),(3,12,3,1),(3,12,4,1),(3,12,5,1),
(3,13,1,1),(3,13,2,1),(3,13,3,1),(3,13,4,1),(3,13,5,1),
(3,14,1,1),(3,14,2,1),(3,14,3,1),(3,14,4,1),(3,14,5,1);

INSERT INTO `vistas_permiso` (`r_modulo_rol_id`, `vista_id`, `permiso_id`, `permitido`) VALUES
(4,1,1,1),(4,1,2,1),(4,1,3,1),(4,1,5,1),
(4,2,1,1),(4,2,2,1),(4,2,3,1),(4,2,5,1),
(4,3,1,1),(4,3,2,1),(4,3,3,1),(4,3,5,1),
(4,4,1,1),(4,4,2,1),(4,4,3,1),(4,4,5,1),
(4,5,1,1),(4,5,2,1),(4,5,3,1),(4,5,5,1),
(5,6,1,1),(5,6,2,1),(5,6,3,1),(5,6,5,1),
(5,7,1,1),(5,7,2,1),(5,7,3,1),(5,7,5,1),
(5,8,1,1),(5,8,2,1),(5,8,3,1),(5,8,5,1),
(5,9,1,1),(5,9,2,1),(5,9,3,1),(5,9,5,1);

INSERT INTO `vistas_permiso` (`r_modulo_rol_id`, `vista_id`, `permiso_id`, `permitido`) VALUES
(6,1,1,1),
(7,7,1,1),(7,7,2,1),(7,8,1,1);

-- -------------------------------------------------------------------------
-- 6. DATOS DE PRUEBA DEL NEGOCIO
-- -------------------------------------------------------------------------

INSERT INTO `personal` (`id`, `cedula`, `nombres`, `apellidos`, `fecha_nacimiento`, `fecha_ingreso`, `estado_laboral`, `usuario_id`) VALUES
(1, '12458963', 'María Elena',   'González de Pérez',    DATE_SUB(CURDATE(), INTERVAL 45 YEAR), '2012-09-16', 'Activo', 1),
(2, '15789412', 'Carlos Eduardo','Méndez Rojas',         '1984-05-12', '2016-02-01', 'Activo', 1),
(3, '18234567', 'Ana Sofía',     'Rodríguez Villalobos', '1988-11-20', '2018-10-01', 'Activo', 1),
(4, '19567123', 'Luis Alberto',  'Fernández Quintero',   '1990-03-08', '2020-01-15', 'Activo', 1),
(5, '16890321', 'José Gregorio', 'Briceño Morales',      '1982-08-25', '2015-05-10', 'Activo', 1),
(6, '14321987', 'Carmen Luisa',  'Pirela Soto',          '1979-07-04', '2014-09-15', 'Reposo', 1);

INSERT INTO `personal_cargos` (`personal_id`, `cat_cargo_area_id`, `fecha_asignacion`, `estado_cargo`) VALUES
(1, 3, '2012-09-16', 'Vigente'),
(2, 4, '2016-02-01', 'Vigente'),
(3, 1, '2018-10-01', 'Vigente'),
(4, 2, '2020-01-15', 'Vigente'),
(5, 5, '2015-05-10', 'Vigente'),
(6, 1, '2014-09-15', 'Vigente');

INSERT INTO `personal_contactos` (`personal_id`, `tipo_contacto`, `valor`) VALUES
(1, 'Teléfono Personal', '0414-6123456'),
(1, 'Email', 'mgonzalez@urdaneta.edu.ve'),
(1, 'Dirección Habitación', 'Av. Bella Vista con Calle 72, Maracaibo'),
(2, 'Teléfono Personal', '0424-6987654'),
(2, 'Email', 'cmendez@urdaneta.edu.ve'),
(3, 'Teléfono Personal', '0412-6554433'),
(3, 'Email', 'arodriguez@urdaneta.edu.ve'),
(4, 'Teléfono Personal', '0416-6778899'),
(5, 'Teléfono Personal', '0414-6332211'),
(6, 'Teléfono Personal', '0426-6112233');

INSERT INTO `personal_datos_adicionales` (
  `personal_id`, `estado_civil`, `cantidad_hijos`, `nivel_academico`, `tipo_sangre`,
  `talla_camisa`, `talla_pantalon`, `talla_calzado`, `cat_banco_id`, `cuenta_sufijo`,
  `etnia`, `fecha_ingreso_mppe`, `cat_dependencia_id`, `turno`, `cat_cargo_nominal_id`,
  `horas_laborales`, `cat_parroquia_id`, `centro_votacion`
) VALUES
(1, 'Casado/a', 2, 'Magíster en Gerencia Educativa', 'O+', 'M', '30', '38', 1, '0111223344556677', 'No Aplica', '2010-09-16', 2, 'Completo', 2, 40, 2, 'U.E.N. Luis Urdaneta'),
(2, 'Soltero/a', 1, 'TSU en Administración', 'A+', 'L', '32', '41', 2, '0222334455667788', 'No Aplica', '2016-02-01', 2, 'Mañana', 2, 36, 1, 'E.B.N. Francisco Ochoa'),
(3, 'Soltero/a', 0, 'Licenciada en Educación mención Biología', 'O-', 'S', '28', '37', 3, '0333445566778899', 'Añú', '2018-10-01', 2, 'Mañana', 1, 36, 1, 'Liceo Rafael María Baralt'),
(4, 'Casado/a', 1, 'Licenciado en Educación mención Matemáticas', 'B+', 'M', '32', '42', 4, '0444556677889900', 'No Aplica', '2020-01-15', 2, 'Tarde', 1, 36, 3, 'U.E. Eduardo Mathías Lossada'),
(5, 'Concubinato', 3, 'Bachiller en Ciencias', 'O+', 'XL', '36', '43', 1, '0555667788990011', 'Wayúu', '2015-05-10', 2, 'Mañana', 3, 40, 3, 'U.E.N. San Francisco'),
(6, 'Divorciado/a', 2, 'Licenciada en Educación Integral', 'A+', 'M', '30', '38', 1, '0666778899001122', 'No Aplica', '2014-09-15', 1, 'Tarde', 1, 36, 2, 'U.E.N. Luis Urdaneta');

INSERT INTO `personal_salud_patologias` (`personal_id`, `cat_patologia_id`, `observaciones`) VALUES
(1, 2, 'Control cardiológico semestral'),
(3, 1, 'Alergia severa a derivados de penicilina'),
(5, 4, 'Sensibilidad al polvo'),
(6, 3, 'En reposo médico preventivo');

INSERT INTO `personal_medicamentos` (`personal_id`, `cat_medicamento_id`) VALUES
(1, 1),
(5, 2),
(6, 3);

INSERT INTO `organigrama_jerarquia` (`personal_id`, `personal_jefe_id`, `usuario_id`, `estado_jerarquia`) VALUES
(1, NULL, 1, 'Vigente'),
(2, 1, 1, 'Vigente'),
(3, 1, 1, 'Vigente'),
(4, 1, 1, 'Vigente'),
(5, 2, 1, 'Vigente');

INSERT INTO `horarios_laborales` (`personal_id`, `dia_semana`, `hora_inicio`, `hora_fin`, `actividad`, `color_fondo`, `usuario_id`) VALUES
(1, 'Lunes',     '07:30:00', '12:00:00', 'Dirección y Atención de Plantel', 'bg-primary', 1),
(3, 'Lunes',     '07:30:00', '11:30:00', 'Cátedra Biología - 3er Año', 'bg-success', 1),
(4, 'Martes',    '13:00:00', '17:00:00', 'Cátedra Matemáticas - 4to Año', 'bg-primary', 1),
(2, 'Miércoles', '07:30:00', '12:30:00', 'Control de Expedientes MPPE', 'bg-secondary', 1),
(5, 'Jueves',    '07:00:00', '13:00:00', 'Mantenimiento General de Planta Física', 'bg-warning text-dark', 1);

INSERT INTO `cronograma_eventos` (`id`, `fecha`, `hora_inicio`, `hora_fin`, `titulo`, `descripcion`, `usuario_id`) VALUES
(1, CURDATE(), '09:00:00', '10:30:00', 'Consejo Técnico Docente', 'Evaluación académica y organización de turnos del lapso.', 1),
(2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:00:00', '16:00:00', 'Actualización de Expedientes MPPE', 'Recepción de títulos y constancias médicas en Secretaría.', 1);

INSERT INTO `cronograma_participantes` (`cronograma_evento_id`, `personal_id`, `cat_rol_participacion_id`) VALUES
(1, 1, 1),
(1, 3, 2),
(1, 4, 3),
(2, 2, 1),
(2, 5, 4);

INSERT INTO `asistencias` (`personal_id`, `fecha`, `hora_entrada`, `hora_salida`, `estado_asistencia`, `cierre_automatico`, `observaciones`, `usuario_id`) VALUES
(1, CURDATE(), '07:15:00', NULL, 'Presente', 0, 'Entrada registrada', 1),
(2, CURDATE(), '07:25:00', NULL, 'Presente', 0, 'Entrada registrada', 1),
(3, CURDATE(), '08:12:00', NULL, 'Retardo', 0, 'Retardo justificado', 1),
(6, CURDATE(), NULL, NULL, 'Falta Justificada', 0, 'Reposo médico vigente', 1);

INSERT INTO `auditoria_logs` (`usuario_id`, `accion`, `tabla_afectada`, `registro_id`, `detalle`) VALUES
(1, 'CREAR', 'personal', 1, 'Carga inicial de datos de prueba del plantel');

-- -------------------------------------------------------------------------
-- 7. VISTAS SQL ANALÍTICAS PARA EL DASHBOARD
-- -------------------------------------------------------------------------

CREATE OR REPLACE VIEW `vw_resumen_personal_categoria` AS
SELECT t.id AS tipo_id, t.nombre AS categoria, COUNT(DISTINCT p.id) AS total_activos
FROM cat_tipos_personal t
LEFT JOIN cat_cargos_areas c ON t.id = c.cat_tipo_personal_id
LEFT JOIN personal_cargos pc ON c.id = pc.cat_cargo_area_id AND pc.estado_cargo = 'Vigente'
LEFT JOIN personal p ON pc.personal_id = p.id AND p.estado_laboral = 'Activo'
GROUP BY t.id, t.nombre;

CREATE OR REPLACE VIEW `vw_resumen_estados_laborales` AS
SELECT estado_laboral, COUNT(*) AS total
FROM personal
GROUP BY estado_laboral;

CREATE OR REPLACE VIEW `vw_asistencia_hoy` AS
SELECT estado_asistencia, COUNT(*) AS total
FROM asistencias
WHERE fecha = CURDATE()
GROUP BY estado_asistencia;

CREATE OR REPLACE VIEW `vw_documentos_resumen` AS
SELECT COUNT(*) AS total_documentos, COALESCE(SUM(tamano_bytes), 0) AS total_bytes
FROM documentos;

-- -------------------------------------------------------------------------
-- 8. PROCEDIMIENTO ALMACENADO DINÁMICO Y EVENTO PROGRAMADO DE CIERRE DIARIO
-- -------------------------------------------------------------------------

DELIMITER $$

CREATE PROCEDURE `sp_cierre_diario_asistencias`(IN p_fecha DATE)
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
        WHERE `fecha` = p_fecha
          AND `hora_entrada` IS NOT NULL
          AND `hora_salida` IS NULL;

        INSERT INTO `asistencias` (`personal_id`, `fecha`, `estado_asistencia`, `cierre_automatico`, `observaciones`)
        SELECT p.id, p_fecha, 'Ausente', 1, '[Inasistencia automática al finalizar el día]'
        FROM `personal` p
        WHERE p.estado_laboral = 'Activo'
          AND p.fecha_ingreso <= p_fecha
          AND NOT EXISTS (SELECT 1 FROM `asistencias` a WHERE a.personal_id = p.id AND a.fecha = p_fecha);
    END IF;
END$$

DELIMITER ;

SET GLOBAL event_scheduler = ON;
DROP EVENT IF EXISTS `ev_cierre_automatico_diario`;
CREATE EVENT `ev_cierre_automatico_diario`
ON SCHEDULE EVERY 1 DAY
STARTS (TIMESTAMP(CURDATE()) + INTERVAL 23 HOUR + INTERVAL 59 MINUTE)
DO
    CALL sp_cierre_diario_asistencias(CURDATE());

COMMIT;