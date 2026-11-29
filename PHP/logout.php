<?php
require_once 'connection.php';

if (isset($_SESSION['admin_id'])) {
    registrarHistorial($pdo, 'usuario', 'LOGIN', 'Cierre de sesión manual (Logout).', $_SESSION['admin_id']);

    $token = $_SESSION['session_token'] ?? '';
    if ($token !== '') {
        $pdo->prepare("DELETE FROM sesiones_usuarios WHERE usuario_id = ? AND token = ?")
            ->execute([$_SESSION['admin_id'], $token]);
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