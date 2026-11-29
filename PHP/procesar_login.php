<?php
require_once 'connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

exigirOrigenLocal();

$csrfPost = $_POST['login_csrf'] ?? '';
$csrfSess = $_SESSION['login_csrf_token'] ?? '';
if ($csrfSess === '' || !is_string($csrfPost) || !hash_equals($csrfSess, $csrfPost)) {
    header("Location: ../login.php?error=sesion_invalida");
    exit;
}

$credencial = trim($_POST['usuario'] ?? '');
$password   = $_POST['password'] ?? '';

if ($credencial === '' || $password === '') {
    header("Location: ../login.php?error=1");
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.id, u.nombre, u.email, u.password_hash, u.activo, ur.rol_id, r.nombre_rol
    FROM usuario u
    LEFT JOIN r_usuario_rol ur ON u.id = ur.usuario_id
    LEFT JOIN rol r ON ur.rol_id = r.id
    WHERE u.nombre = ? OR u.email = ?
    LIMIT 1
");
$stmt->execute([$credencial, $credencial]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password_hash']) && (int)$user['activo'] === 1) {
    try {
        session_regenerate_id(true);

        $_SESSION = [];
        $_SESSION['admin_id']   = (int)$user['id'];
        $_SESSION['admin_user'] = $user['nombre'];
        $_SESSION['rol_id']     = (int)($user['rol_id'] ?? 1);
        $_SESSION['rol_nombre'] = $user['nombre_rol'] ?? 'Sin Rol';
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $token  = bin2hex(random_bytes(32));
        $ip     = $_SERVER['REMOTE_ADDR'] ?? '';
        $agente = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $_SESSION['session_token'] = $token;

        $pdo->beginTransaction();

        $pdo->prepare("DELETE FROM sesiones_usuarios WHERE usuario_id = ? AND fecha_expiracion IS NOT NULL AND fecha_expiracion <= NOW()")
            ->execute([$user['id']]);

        $pdo->prepare("INSERT INTO sesiones_usuarios (usuario_id, token, ip_direccion, dispositivo_agente, fecha_expiracion) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 4 HOUR))")
            ->execute([$user['id'], $token, $ip, $agente]);

        registrarHistorial($pdo, 'usuario', 'LOGIN', "Inicio de sesión exitoso ({$user['nombre']} - {$_SESSION['rol_nombre']}).", $user['id']);

        $pdo->commit();

        header("Location: ../Pages/dashboard.php");
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION = [];
        header("Location: ../login.php?error=error_sesion");
        exit;
    }
} else {
    $motivo = ($user && (int)$user['activo'] !== 1) ? 'cuenta bloqueada' : 'credenciales inválidas';
    $pdo->prepare("INSERT INTO auditoria_logs (usuario_id, accion, tabla_afectada, registro_id, detalle) VALUES (?, 'LOGIN', 'usuario', ?, ?)")
        ->execute([
            $user['id'] ?? null,
            $user['id'] ?? null,
            substr("Intento de acceso fallido para '$credencial' ($motivo).", 0, 255)
        ]);

    header("Location: ../login.php?error=1");
    exit;
}
?>
```

---

### 5. `PHP/logout.php` *(Cierre de sesión y auditoría en transacción ACID)*
```php
<?php
require_once 'connection.php';

if (isset($_SESSION['admin_id'])) {
    try {
        $pdo->beginTransaction();

        registrarHistorial($pdo, 'usuario', 'LOGIN', 'Cierre de sesión manual (Logout).', $_SESSION['admin_id']);

        $token = $_SESSION['session_token'] ?? '';
        if ($token !== '') {
            $pdo->prepare("DELETE FROM sesiones_usuarios WHERE usuario_id = ? AND token = ?")
                ->execute([$_SESSION['admin_id'], $token]);
        }

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header("Location: ../index.php");
exit;
?>