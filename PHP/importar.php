<?php
require_once 'connection.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    die("Sesión no iniciada.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("Método no permitido.");
}

exigirOrigenLocal();
exigirCSRF();

$uid = (int)$_SESSION['admin_id'];
if (!tienePermisoVista($pdo, $uid, '/PHP/importar.php', 'CREAR')) {
    http_response_code(403);
    die("Acceso denegado (HTTP 403): Tu rol no tiene permiso para importar datos ni restaurar copias.");
}

$tipo = $_POST['tipo_importacion'] ?? '';

// 1. CARGA MASIVA CSV DE PERSONAL (CONSULTAS PREPARADAS + ACID + VALIDACIÓN)
if ($tipo === 'csv_personal' && isset($_FILES['archivo_csv']) && is_uploaded_file($_FILES['archivo_csv']['tmp_name'])) {
    $fileCsv = $_FILES['archivo_csv'];
    $extCsv = strtolower(pathinfo($fileCsv['name'] ?? '', PATHINFO_EXTENSION));
    if ($extCsv !== 'csv' || (int)$fileCsv['size'] <= 0 || (int)$fileCsv['size'] > 10485760) {
        header("Location: ../Pages/configuracion.php?msg=import_err#importar");
        exit;
    }

    $archivo = $fileCsv['tmp_name'];
    if (($gestor = fopen($archivo, "r")) !== FALSE) {
        // Detectar separador ',' o ';' automáticamente (Excel en español suele usar ';')
        $primeraLinea = fgets($gestor);
        rewind($gestor);
        $delimitador = (substr_count((string)$primeraLinea, ';') > substr_count((string)$primeraLinea, ',')) ? ';' : ',';

        $pdo->beginTransaction();
        $fila = 0;
        $importados = 0;
        try {
            $cargosValidos = array_flip($pdo->query("SELECT id FROM cat_cargos_areas")->fetchAll(PDO::FETCH_COLUMN));
            $cargoDefault = (int)($pdo->query("SELECT id FROM cat_cargos_areas ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);

            $stmtInsert = $pdo->prepare("INSERT INTO personal (cedula, nombres, apellidos, fecha_ingreso, estado_laboral, usuario_id) VALUES (?, ?, ?, ?, 'Activo', ?) ON DUPLICATE KEY UPDATE nombres=VALUES(nombres), apellidos=VALUES(apellidos), usuario_id=VALUES(usuario_id)");
            $stmtBuscarId = $pdo->prepare("SELECT id FROM personal WHERE cedula = ? LIMIT 1");
            $stmtCerrarCargos = $pdo->prepare("UPDATE personal_cargos SET estado_cargo = 'Finalizado' WHERE personal_id = ? AND estado_cargo = 'Vigente'");
            $stmtCargo = $pdo->prepare("INSERT INTO personal_cargos (personal_id, cat_cargo_area_id, fecha_asignacion, estado_cargo) VALUES (?, ?, ?, 'Vigente')");

            while (($datos = fgetcsv($gestor, 2000, $delimitador)) !== FALSE) {
                $fila++;
                if ($fila === 1) continue;

                $cedula    = substr(trim($datos[0] ?? ''), 0, 20);
                $nombres   = substr(trim($datos[1] ?? ''), 0, 80);
                $apellidos = substr(trim($datos[2] ?? ''), 0, 80);
                $cargo_id  = intval($datos[3] ?? $cargoDefault);
                $fecha_ing = trim($datos[4] ?? '');

                if (!isset($cargosValidos[$cargo_id])) $cargo_id = $cargoDefault;
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_ing)) $fecha_ing = date('Y-m-d');

                if ($cedula !== '' && $nombres !== '' && $apellidos !== '') {
                    $stmtInsert->execute([$cedula, $nombres, $apellidos, $fecha_ing, $uid]);
                    $pid = (int)$pdo->lastInsertId();
                    if ($pid <= 0) {
                        $stmtBuscarId->execute([$cedula]);
                        $pid = (int)$stmtBuscarId->fetchColumn();
                    }
                    if ($pid > 0) {
                        $stmtCerrarCargos->execute([$pid]);
                        $stmtCargo->execute([$pid, $cargo_id, $fecha_ing]);
                        $importados++;
                    }
                }
            }
            registrarHistorial($pdo, 'Importación', 'CREAR', "Importó $importados registros desde archivo CSV.");
            $pdo->commit();
            fclose($gestor);
            header("Location: ../Pages/configuracion.php?msg=import_csv_ok#importar");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (is_resource($gestor)) fclose($gestor);
            header("Location: ../Pages/configuracion.php?msg=import_err#importar");
            exit;
        }
    }
}

// 2. CARGA DE DOCUMENTO -> REPOSITORIO UNIFICADO CIFRADO + ARCO EXCLUSIVO
elseif ($tipo === 'documento_personal' && isset($_FILES['archivo_adjunto'])) {
    $personal_id = intval($_POST['personal_id'] ?? 0);
    $tipo_clave  = strtoupper(trim($_POST['tipo_documento'] ?? 'OTR'));

    $stmtC = $pdo->prepare("SELECT cedula FROM personal WHERE id = ?");
    $stmtC->execute([$personal_id]);
    $cedula = $stmtC->fetchColumn();

    $val = validarArchivoSubido($_FILES['archivo_adjunto']);
    if ($cedula && $val['ok']) {
        $directorio = dirname(__DIR__) . '/documentos/';
        asegurarDirectorioDocumentos($directorio);

        $ext    = $val['ext'];
        $tamano = $val['tamano'];
        $mime   = $val['mime'];
        $hash   = hash_file('sha256', $_FILES['archivo_adjunto']['tmp_name']);

        $stmtT = $pdo->prepare("SELECT id FROM cat_tipos_documentos WHERE clave = ?");
        $stmtT->execute([$tipo_clave]);
        $tipoDocId = $stmtT->fetchColumn() ?: 7;

        $stmtS = $pdo->prepare("SELECT COUNT(*) FROM documentos d JOIN documentos_enlaces de ON d.id = de.documento_id WHERE de.personal_id = ? AND d.cat_tipo_documento_id = ?");
        $stmtS->execute([$personal_id, $tipoDocId]);
        $secuencia = intval($stmtS->fetchColumn()) + 1;

        $cedula_limpia = preg_replace('/[^0-9]/', '', $cedula) ?: '0';
        $nombre_codigo = sprintf("V%s_%d_%s_%02d.%s", $cedula_limpia, $personal_id, $tipo_clave, $secuencia, $ext);
        $chkCod = $pdo->prepare("SELECT COUNT(*) FROM documentos WHERE codigo_archivo = ?");
        $chkCod->execute([$nombre_codigo]);
        if ($chkCod->fetchColumn() > 0) {
            $nombre_codigo = sprintf("V%s_%d_%s_%02d_%s.%s", $cedula_limpia, $personal_id, $tipo_clave, $secuencia, bin2hex(random_bytes(2)), $ext);
        }

        $rutaFinal = $directorio . $nombre_codigo;
        $rutaRelativaBD = '../documentos/' . $nombre_codigo;
        $nombreOrig = basename($_FILES['archivo_adjunto']['name']);

        if (move_uploaded_file($_FILES['archivo_adjunto']['tmp_name'], $rutaFinal)) {
            encriptarArchivoLocal($rutaFinal);

            $pdo->beginTransaction();
            try {
                $pdo->prepare("INSERT INTO documentos (cat_tipo_documento_id, codigo_archivo, nombre_original, ruta_archivo, mime_type, tamano_bytes, hash_verificacion, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$tipoDocId, $nombre_codigo, $nombreOrig, $rutaRelativaBD, $mime, $tamano, $hash, $uid]);
                $docId = $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO documentos_enlaces (documento_id, personal_id, es_institucional, notas) VALUES (?, ?, 0, 'Subido desde módulo de importación')")
                    ->execute([$docId, $personal_id]);
                registrarHistorial($pdo, 'Documentos', 'CREAR', "Adjuntó y cifró $nombre_codigo al expediente #$personal_id.", $docId);
                $pdo->commit();
                header("Location: ../Pages/configuracion.php?msg=import_doc_ok#importar");
                exit;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if (file_exists($rutaFinal)) @unlink($rutaFinal);
            }
        }
    }
    header("Location: ../Pages/configuracion.php?msg=import_err#importar");
    exit;
}

// 3. RESTAURAR COPIA DE SEGURIDAD (.JSON) CON VALIDACIÓN 3FN
elseif ($tipo === 'json_restore' && isset($_FILES['archivo_json']) && is_uploaded_file($_FILES['archivo_json']['tmp_name'])) {
    $fileJson = $_FILES['archivo_json'];
    $extJson = strtolower(pathinfo($fileJson['name'] ?? '', PATHINFO_EXTENSION));
    if ($extJson !== 'json' || (int)$fileJson['size'] <= 0 || (int)$fileJson['size'] > 20971520) {
        header("Location: ../Pages/configuracion.php?msg=import_err#importar");
        exit;
    }

    $contenido = file_get_contents($fileJson['tmp_name']);
    $data = json_decode($contenido, true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
        $pdo->beginTransaction();
        try {
            $cargosRows = $pdo->query("SELECT id, nombre FROM cat_cargos_areas ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $cargosValidos = [];
            $cargosPorNombre = [];
            foreach ($cargosRows as $cr) {
                $cargosValidos[(int)$cr['id']] = true;
                $cargosPorNombre[mb_strtolower(trim($cr['nombre']), 'UTF-8')] = (int)$cr['id'];
            }
            $cargoDefault = !empty($cargosRows) ? (int)$cargosRows[0]['id'] : 1;

            $estadosLabValidos = ['Activo','Permiso','Reposo','Inactivo','Jubilado'];
            $estadosCivValidos = ['Soltero/a','Casado/a','Divorciado/a','Viudo/a','Concubinato'];
            $turnosValidos     = ['Mañana','Tarde','Completo','Integral','Nocturno'];

            $stmtP = $pdo->prepare("INSERT INTO personal (cedula, nombres, apellidos, fecha_nacimiento, fecha_ingreso, estado_laboral, usuario_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE nombres=VALUES(nombres), apellidos=VALUES(apellidos), fecha_nacimiento=VALUES(fecha_nacimiento), estado_laboral=VALUES(estado_laboral), usuario_id=VALUES(usuario_id)");
            $stmtQ = $pdo->prepare("SELECT id FROM personal WHERE cedula = ?");
            $restaurados = 0;

            foreach ($data as $d) {
                if (!is_array($d)) continue;
                $ced = substr(trim($d['cedula'] ?? ''), 0, 20);
                $nom = substr(trim($d['nombres'] ?? ''), 0, 80);
                $ape = substr(trim($d['apellidos'] ?? ''), 0, 80);
                if ($ced === '' || $nom === '' || $ape === '') continue;

                $fIng = (!empty($d['fecha_ingreso']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fecha_ingreso'])) ? $d['fecha_ingreso'] : date('Y-m-d');
                $fNac = (!empty($d['fecha_nacimiento']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fecha_nacimiento'])) ? $d['fecha_nacimiento'] : null;
                $estLab = in_array($d['estado_laboral'] ?? '', $estadosLabValidos, true) ? $d['estado_laboral'] : 'Activo';
                $estCiv = in_array($d['estado_civil'] ?? '', $estadosCivValidos, true) ? $d['estado_civil'] : 'Soltero/a';
                $turno  = in_array($d['turno'] ?? '', $turnosValidos, true) ? $d['turno'] : 'Mañana';
                $fMppe  = (!empty($d['fecha_ingreso_mppe']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fecha_ingreso_mppe'])) ? $d['fecha_ingreso_mppe'] : null;

                $stmtP->execute([$ced, $nom, $ape, $fNac, $fIng, $estLab, $uid]);
                $pid = (int)$pdo->lastInsertId();
                if ($pid <= 0) {
                    $stmtQ->execute([$ced]);
                    $pid = (int)$stmtQ->fetchColumn();
                }

                // Resolver cargo con respaldo por nombre o cargo por defecto para no quedar invisible en INNER JOIN
                $cargoAreaId = intval($d['cat_cargo_area_id'] ?? $d['cargo_area_id'] ?? 0);
                if (!isset($cargosValidos[$cargoAreaId])) {
                    $nomCargo = mb_strtolower(trim($d['cargo_nombre'] ?? ''), 'UTF-8');
                    $cargoAreaId = ($nomCargo !== '' && isset($cargosPorNombre[$nomCargo]))
                        ? $cargosPorNombre[$nomCargo]
                        : $cargoDefault;
                }
                if ($cargoAreaId > 0 && isset($cargosValidos[$cargoAreaId])) {
                    $pdo->prepare("UPDATE personal_cargos SET estado_cargo='Finalizado' WHERE personal_id=? AND estado_cargo='Vigente'")->execute([$pid]);
                    $pdo->prepare("INSERT INTO personal_cargos (personal_id, cat_cargo_area_id, fecha_asignacion, estado_cargo) VALUES (?, ?, ?, 'Vigente')")
                        ->execute([$pid, $cargoAreaId, $fIng]);
                }

                $pdo->prepare("DELETE FROM personal_contactos WHERE personal_id=?")->execute([$pid]);
                if (!empty($d['telefono'])) $pdo->prepare("INSERT INTO personal_contactos (personal_id, tipo_contacto, valor) VALUES (?, 'Teléfono Personal', ?)")->execute([$pid, substr(trim($d['telefono']), 0, 255)]);
                if (!empty($d['correo_electronico'])) $pdo->prepare("INSERT INTO personal_contactos (personal_id, tipo_contacto, valor) VALUES (?, 'Email', ?)")->execute([$pid, substr(trim($d['correo_electronico']), 0, 255)]);
                if (!empty($d['direccion_habitacion'])) $pdo->prepare("INSERT INTO personal_contactos (personal_id, tipo_contacto, valor) VALUES (?, 'Dirección Habitación', ?)")->execute([$pid, substr(trim($d['direccion_habitacion']), 0, 255)]);

                $ctaNorm          = normalizarCuentaBancaria($pdo, $d['banco_nomina'] ?? '', $d['cuenta_bancaria'] ?? ($d['cuenta_sufijo'] ?? ''));
                $banco_id         = $ctaNorm['cat_banco_id'];
                $cuenta_sufijo    = $ctaNorm['cuenta_sufijo'];
                $dependencia_id   = resolverDependenciaId($pdo, $d['dependencia'] ?? '', $d['codigo_dependencia'] ?? '');
                $cargo_nominal_id = resolverCargoNominalId($pdo, $d['cargo_nominal'] ?? '', $d['codigo_cargo'] ?? '');
                $parroquia_id     = resolverParroquiaId($pdo, $d['municipio'] ?? '', $d['parroquia'] ?? '');

                $pdo->prepare("INSERT INTO personal_datos_adicionales (
                    personal_id, estado_civil, cantidad_hijos, etnia, fecha_ingreso_mppe, cat_dependencia_id,
                    turno, nivel_academico, cat_banco_id, cuenta_sufijo, cat_cargo_nominal_id,
                    horas_laborales, cat_parroquia_id, centro_votacion, tipo_sangre, talla_camisa, talla_pantalon, talla_calzado
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    estado_civil=VALUES(estado_civil), cantidad_hijos=VALUES(cantidad_hijos), etnia=VALUES(etnia),
                    fecha_ingreso_mppe=VALUES(fecha_ingreso_mppe), cat_dependencia_id=VALUES(cat_dependencia_id), turno=VALUES(turno),
                    nivel_academico=VALUES(nivel_academico), cat_banco_id=VALUES(cat_banco_id), cuenta_sufijo=VALUES(cuenta_sufijo),
                    cat_cargo_nominal_id=VALUES(cat_cargo_nominal_id), horas_laborales=VALUES(horas_laborales), cat_parroquia_id=VALUES(cat_parroquia_id),
                    centro_votacion=VALUES(centro_votacion), tipo_sangre=VALUES(tipo_sangre), talla_camisa=VALUES(talla_camisa),
                    talla_pantalon=VALUES(talla_pantalon), talla_calzado=VALUES(talla_calzado)")
                ->execute([
                    $pid, $estCiv, intval($d['cantidad_hijos'] ?? 0), $d['etnia'] ?? null,
                    $fMppe, $dependencia_id, $turno, $d['nivel_academico'] ?? null,
                    $banco_id, $cuenta_sufijo, $cargo_nominal_id, intval($d['horas_laborales'] ?? 0),
                    $parroquia_id, $d['centro_votacion'] ?? null, $d['tipo_sangre'] ?? null,
                    $d['talla_camisa'] ?? null, $d['talla_pantalon'] ?? null, $d['talla_calzado'] ?? null
                ]);

                sincronizarPatologiasPersonal($pdo, $pid, $d['patologias'] ?? '', $d['alergias_medicas'] ?? '', $d['condiciones_especiales'] ?? '', $d['medicamentos_permanentes'] ?? '');
                $restaurados++;
            }
            registrarHistorial($pdo, 'Importación', 'ACTUALIZAR', "Restauró $restaurados registros desde copia de seguridad JSON.");
            $pdo->commit();
            header("Location: ../Pages/configuracion.php?msg=import_json_ok#importar");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            header("Location: ../Pages/configuracion.php?msg=import_err#importar");
            exit;
        }
    }
}

header("Location: ../Pages/configuracion.php?msg=import_err#importar");
exit;
?>