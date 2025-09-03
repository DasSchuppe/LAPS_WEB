<?php
function audit_log($cfg, $user, $action, $details = null, $ip = null) {
    $serverName = $cfg['audit_db']['host'];
    $connectionOptions = [
        "Database" => $cfg['audit_db']['dbname'],
        "Uid" => $cfg['audit_db']['user'],
        "PWD" => $cfg['audit_db']['pass']
    ];
    $conn = sqlsrv_connect($serverName, $connectionOptions);
    if (!$conn) return;

    // IP ermitteln, falls nicht übergeben
    if ($ip === null) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    $sql = "INSERT INTO AuditLog (username, action, details, ip_address, created_at) 
            VALUES (?, ?, ?, ?, GETDATE())";

    sqlsrv_query($conn, $sql, [$user, $action, $details, $ip]);
}



// --- Ajax-Endpoint-Modus ---
if (php_sapi_name() !== 'cli' && basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    session_start();
    $cfg = require __DIR__ . '/../config.php';

    //if (empty($_SESSION['logged_in'])) {
    //    http_response_code(403);
    //    echo json_encode(['status'=>'error','message'=>'Not logged in']);
    //    exit;
    //}

    $action  = $_POST['action'] ?? 'Unbekannt';
    $details = $_POST['details'] ?? null;
    $user    = $_POST['user'] ?? ($_SESSION['ldap_user'] ?? 'unbekannt');
    $ip      = $_POST['ip'] ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

    audit_log($cfg, $user, $action, $details, $ip);

    echo json_encode(['status'=>'ok']);
}