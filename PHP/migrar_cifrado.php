<?php
require_once __DIR__ . '/connection.php';

// Exclusivo para el SuperAdmin autenticado
if (!isset($_SESSION['admin_id']) || (int)($_SESSION['rol_id'] ?? 0) !== 1) {
    http_response_code(403);
    die("Acceso denegado: Solo el SuperAdmin puede ejecutar la migración criptográfica.");
}

$dir = dirname(__DIR__) . '/documentos/';
$archivos = glob($dir . '*.*');
$encriptados = 0;
$yaEstaban = 0;

echo "<h3>Iniciando cifrado en reposo (AES-256-GCM)...</h3><ul>";

foreach ($archivos as $archivo) {
    $nombre = basename($archivo);
    if ($nombre === '.htaccess') continue;

    $contenido = file_get_contents($archivo);
    if (strpos($contenido, "LUENC1\0") === 0) {
        echo "<li style='color:gray;'>$nombre ya estaba encriptado.</li>";
        $yaEstaban++;
    } else {
        if (encriptarArchivoLocal($archivo)) {
            echo "<li style='color:green;'><strong>$nombre</strong> encriptado exitosamente.</li>";
            $encriptados++;
        } else {
            echo "<li style='color:red;'>Error al encriptar $nombre.</li>";
        }
    }
}

// Borrar miniaturas físicas viejas no encriptadas (ahora se procesan al vuelo en RAM)
$thumbsViejos = glob($dir . 'thumbs/*.*');
if ($thumbsViejos) {
    foreach ($thumbsViejos as $th) {
        @unlink($th);
    }
    @rmdir($dir . 'thumbs');
    echo "<li style='color:blue;'>Miniaturas residuales no encriptadas eliminadas de disco.</li>";
}

echo "</ul>";
echo "<p><strong>Resumen:</strong> $encriptados archivos convertidos a cifrado militar, $yaEstaban ya listos.</p>";
echo "<p><a href='../Pages/documentos.php'>Volver al Archivo Digital</a></p>";