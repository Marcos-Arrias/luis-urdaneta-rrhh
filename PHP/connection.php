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

/**
 * Ejecuta un archivo .sql completo soportando comentarios (--, #, /* * /),
 * cadenas con escapes y directivas DELIMITER $$ ... DELIMITER ;
 */
function ejecutarArchivoSQL(PDO $pdo, string $rutaSql): void {
    if (!is_file($rutaSql) || !is_readable($rutaSql)) {
        throw new RuntimeException("No se encontró el archivo SQL en: $rutaSql");
    }

    $contenido = file_get_contents($rutaSql);
    $contenido = preg_replace('/^\xEF\xBB\xBF/', '', (string)$contenido);
    $lineas = preg_split('/\R/', $contenido);

    $delimitador     = ';';
    $buffer          = '';
    $enComillaSimple = false;
    $enComillaDoble  = false;
    $enBloqueComent  = false;

    $ejecutarSentencia = function(string $sql) use ($pdo) {
        $sql = trim($sql);
        if ($sql === '') return;
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            // Si el usuario MySQL no tiene privilegio SUPER para SET GLOBAL, no abortar la instalación
            if (stripos($sql, 'SET GLOBAL event_scheduler') === 0) {
                return;
            }
            throw $e;
        }
    };

    foreach ($lineas as $linea) {
        $trim = ltrim($linea);

        if (!$enComillaSimple && !$enComillaDoble && !$enBloqueComent && preg_match('/^DELIMITER\s+(\S+)\s*$/i', $trim, $m)) {
            $delimitador = $m[1];
            continue;
        }

        $len = strlen($linea);
        for ($i = 0; $i < $len; $i++) {
            $ch   = $linea[$i];
            $next = ($i + 1 < $len) ? $linea[$i + 1] : '';

            if ($enBloqueComent) {
                if ($ch === '*' && $next === '/') {
                    $enBloqueComent = false;
                    $i++;
                }
                continue;
            }

            if (!$enComillaSimple && !$enComillaDoble) {
                if ($ch === '#' || ($ch === '-' && $next === '-' && ($i + 2 >= $len || $linea[$i + 2] === ' ' || $linea[$i + 2] === "\t"))) {
                    break;
                }
                if ($ch === '/' && $next === '*') {
                    $enBloqueComent = true;
                    $i++;
                    continue;
                }
                $delimLen = strlen($delimitador);
                if (substr($linea, $i, $delimLen) === $delimitador) {
                    $ejecutarSentencia($buffer);
                    $buffer = '';
                    $i += $delimLen - 1;
                    continue;
                }
            }

            if ($ch === '\\' && ($enComillaSimple || $enComillaDoble)) {
                $buffer .= $ch . $next;
                $i++;
                continue;
            }
            if ($ch === "'" && !$enComillaDoble) {
                $enComillaSimple = !$enComillaSimple;
            } elseif ($ch === '"' && !$enComillaSimple) {
                $enComillaDoble = !$enComillaDoble;
            }

            $buffer .= $ch;
        }

        if ($buffer !== '' && !$enBloqueComent) {
            $buffer .= "\n";
        }
    }

    if (trim($buffer) !== '') {
        $ejecutarSentencia($buffer);
    }
}

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // =========================================================================
    // 1. VERIFICACIÓN DIRECTA E INSTALACIÓN AUTOMÁTICA DESDE crud.sql
    // =========================================================================
    $necesitaInstalar = false;
    try {
        $pdo->exec("USE `$dbname`");
        $pdo->query("SELECT 1 FROM `usuario` LIMIT 1");
        $pdo->query("SELECT 1 FROM `vistas` WHERE `modulo_id` > 0 LIMIT 1");
        $pdo->query("SELECT 1 FROM `config_dias_cierre` LIMIT 1");
        $pdo->query("SELECT 1 FROM `personal_medicamentos` LIMIT 1");
    } catch (PDOException $e) {
        $stTablas = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?");
        $stTablas->execute([$dbname]);
        $totalTablas = (int)$stTablas->fetchColumn();

        if ($totalTablas === 0) {
            $necesitaInstalar = true;
        } else {
            die("<div style='padding:20px; background:#fff3cd; color:#664d03; border-radius:8px; font-family:sans-serif;'>
                    <h3>⚠️ Base de Datos Desactualizada</h3>
                    <p>La base de datos <code>" . htmlspecialchars($dbname) . "</code> ya existe con $totalTablas tablas, pero no coincide con la versión actual de <code>crud.sql</code>.</p>
                    <p>Por seguridad, <code>connection.php</code> no ejecuta <code>DROP DATABASE</code> sobre una base de datos con contenido. Haz respaldo si es necesario e importa <code>crud.sql</code> en phpMyAdmin (o elimina la BD vacía para que se regenere sola).</p>
                 </div>");
        }
    }

    if ($necesitaInstalar) {
        @set_time_limit(0); // Evita el corte de los 120 segundos
        @ignore_user_abort(true);

        $rutaCrudSql = dirname(__DIR__) . '/crud.sql';
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0; SET UNIQUE_CHECKS = 0;");
        try {
            ejecutarArchivoSQL($pdo, $rutaCrudSql);
        } finally {
            try { $pdo->exec("SET UNIQUE_CHECKS = 1; SET FOREIGN_KEY_CHECKS = 1;"); } catch (Throwable $ignore) {}
        }
        $pdo->exec("USE `$dbname`");

        // Limpiar variables de sesión previas si la BD fue reinstalada desde cero
        unset(
            $_SESSION['bd_lista_ok'],
            $_SESSION['bcrypt_seed_checked'],
            $_SESSION['admin_id'],
            $_SESSION['admin_user'],
            $_SESSION['admin_email'],
            $_SESSION['rol_id'],
            $_SESSION['rol_nombre'],
            $_SESSION['session_token']
        );
    }

    $pdo->exec("SET time_zone = '-04:00'");

    // Convertir marcadores __PENDING_BCRYPT__ (de crud.sql o demoMulti) a hashes BCRYPT reales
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

catch (Throwable $e) {
    die("<div style='padding:20px; background:#f8d7da; color:#721c24; border-radius:8px; font-family:sans-serif;'>
            <h3>⚠️ Error Crítico de Base de Datos:</h3>
            <p>" . htmlspecialchars($e->getMessage()) . "</p>
            <small>Verifique que el servicio de MySQL en XAMPP esté activo y que exista <code>crud.sql</code>.</small>
         </div>");
}

// =========================================================================
// 2. HELPERS DE HORARIO DE JORNADA, SESIÓN, CSRF, ORIGEN Y ARCHIVOS SEGUROS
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
// 3. HELPERS DE NORMALIZACIÓN 3FN PARA CATÁLOGOS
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
// 4. AUDITORÍA, TELÉFONO Y MIDDLEWARE RBAC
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
// 5. SUBSISTEMA DE CIFRADO EN REPOSO LOCAL (AES-256-GCM) Y VERIFICACIÓN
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