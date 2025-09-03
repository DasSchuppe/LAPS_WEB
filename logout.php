<?php
session_start();

// Session wirklich löschen
$_SESSION = [];
session_destroy();

// Optional: Session-Cookie auch löschen (damit Browser sie nicht mehr mitschickt)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Grund für Logout bestimmen
$reason = $_GET['reason'] ?? '';
if ($reason === 'timeout') {
    header('Location: login.php?msg=Session%20abgelaufen');
} else {
    header('Location: login.php?msg=Logout%20erfolgreich');
}
exit;
