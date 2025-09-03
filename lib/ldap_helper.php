<?php
function ldap_connect_service($ldap_cfg) {
    $url = match($ldap_cfg['method']) {
        'ldap', 'tls' => "ldap://{$ldap_cfg['host']}",
        'ldaps' => "ldaps://{$ldap_cfg['host']}",
        default => throw new Exception("Ungültige LDAP Methode"),
    };

    $conn = ldap_connect($url);
    if (!$conn) throw new Exception("LDAP Verbindung fehlgeschlagen");

    ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);

    if ($ldap_cfg['method'] === 'tls' && !ldap_start_tls($conn)) {
        throw new Exception("StartTLS konnte nicht gestartet werden");
    }

    if (!@ldap_bind($conn, $ldap_cfg['service_user'], $ldap_cfg['service_pass'])) {
        throw new Exception("Service-Benutzer Bind fehlgeschlagen");
    }

    return $conn;
}

function ldap_authenticate_user($conn, $ldap_cfg, $username, $password) {
    $filter = sprintf(
        "(&(objectClass=user)(|(sAMAccountName=%s)(userPrincipalName=%s)))",
        ldap_escape($username, '', LDAP_ESCAPE_FILTER),
        ldap_escape($username, '', LDAP_ESCAPE_FILTER)
    );

    $result = @ldap_search($conn, $ldap_cfg['user_base_dn'], $filter);
    if (!$result) throw new Exception("LDAP Suche fehlgeschlagen");

    $entries = ldap_get_entries($conn, $result);
    if ($entries['count'] === 0) throw new Exception("Benutzer nicht gefunden");

    $user_dn = $entries[0]['distinguishedname'][0];

    // Verbindung für User-Bind korrekt aufbauen
    switch ($ldap_cfg['method']) {
        case 'ldap':
        case 'tls':
            $url = "ldap://" . $ldap_cfg['host'];
            break;
        case 'ldaps':
            $url = "ldaps://" . $ldap_cfg['host'];
            break;
    }

    $user_conn = ldap_connect($url);
    ldap_set_option($user_conn, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($user_conn, LDAP_OPT_REFERRALS, 0);

    if ($ldap_cfg['method'] === 'tls') {
        if (!ldap_start_tls($user_conn)) {
            throw new Exception("StartTLS konnte nicht gestartet werden");
        }
    }

    if (!@ldap_bind($user_conn, $user_dn, $password)) {
        throw new Exception("Benutzername oder Passwort falsch");
    }

    ldap_unbind($user_conn);
    return $user_dn;
}


if (!function_exists('ldap_escape')) {
    function ldap_escape($str, $ignore = '', $flags = 0) {
        return addcslashes($str, '\\*()');
    }
}

/**
 * LAPS EXE Funktionen bleiben gleich
 */
function get_computers_from_ou($exe_path, $ou_dn) {
    $cmd = escapeshellarg($exe_path) . " --list " . escapeshellarg($ou_dn);
    $output = shell_exec($cmd);
    if (!$output) return [];
    $data = json_decode($output, true);
    return $data ?: [];
}

function get_computer_details($exe_path, $computer_name) {
    $cmd = escapeshellarg($exe_path) . " --details " . escapeshellarg($computer_name);
    $output = shell_exec($cmd);
    if (!$output) return [];
    $data = json_decode($output, true);
    return $data ?: [];
}

function format_expiry($ad_time) {
    if (!$ad_time) return '';
    $timestamp = strtotime($ad_time);
    return $timestamp ? date('d.m.Y H:i:s', $timestamp) : '';
}
