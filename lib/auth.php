<?php
// lib/auth.php
function start_secure_session() {
    // optional eigenen Namen setzen
    session_name("lapsweb_session");
    session_start();

    $timeout = 300; // 5 Minuten

    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        // Session zu alt → zerstören und zum Logout schicken
        session_unset();
        session_destroy();
        header("Location: logout.php?reason=timeout");
        exit;
    }

    // Aktivität aktualisieren
    $_SESSION['last_activity'] = time();
}
