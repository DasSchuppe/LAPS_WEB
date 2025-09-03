<?php
// lib/dashboard_data.php
require __DIR__.'/auth.php';
start_secure_session();

if (empty($_SESSION['logged_in'])) {
    http_response_code(403);
    echo json_encode(['error' => 'not authorized']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$cfg = require __DIR__.'/../config.php';

$serverName = $cfg['audit_db']['host'] ?? '';
$connectionOptions = [
    "Database" => $cfg['audit_db']['dbname'] ?? '',
    "Uid"      => $cfg['audit_db']['user'] ?? '',
    "PWD"      => $cfg['audit_db']['pass'] ?? '',
];
$conn = @sqlsrv_connect($serverName, $connectionOptions);

if (!$conn) {
    $errs = sqlsrv_errors() ?: [];
    echo json_encode(['error' => 'db connect failed', 'details' => $errs]);
    exit;
}

// Anzahl Tage (sicher begrenzen)
$days = 14;
$days = max(1, min(90, (int)$days)); // 1..90

// Labels (ältester → neuester)
$labels = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $labels[] = date('d.m.', strtotime("-{$i} days"));
}

// Map für Counts je Tag und Aktion
$map_pw = [];
$map_fail = [];

// Hole beide Aktionen in einem Query (performant & konsistent)
$sql = "
    SELECT CAST(created_at AS date) AS d, action, COUNT(*) AS c
    FROM AuditLog
    WHERE created_at >= DATEADD(day, -?, CAST(GETDATE() AS date))
      AND (action LIKE 'Passwort anzeigen%' OR action LIKE 'Login fehlgeschlagen%')
    GROUP BY CAST(created_at AS date), action
";
$stmt = @sqlsrv_query($conn, $sql, [$days]);
if ($stmt === false) {
    $errs = sqlsrv_errors() ?: [];
    // return Fehler (für debugging)
    echo json_encode(['error' => 'query failed', 'details' => $errs]);
    sqlsrv_close($conn);
    exit;
}

while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    // $r['d'] ist ein DateTime-Objekt bei sqlsrv
    if ($r['d'] instanceof DateTime) {
        $dayKey = $r['d']->format('Y-m-d');
    } else {
        $dayKey = date('Y-m-d', strtotime($r['d']));
    }
    $cnt = (int)($r['c'] ?? 0);
    if (stripos($r['action'], 'Passwort anzeigen') !== false) {
        $map_pw[$dayKey] = $cnt;
    } elseif (stripos($r['action'], 'Login fehlgeschlagen') !== false) {
        $map_fail[$dayKey] = $cnt;
    }
}

// Fülle arrays in fester Reihenfolge (keine Lücken)
$pw_data = [];
$fail_data = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $key = date('Y-m-d', strtotime("-{$i} days"));
    $pw_data[]   = $map_pw[$key]   ?? 0;
    $fail_data[] = $map_fail[$key] ?? 0;
}

// KPIs (24h)
function countAction($conn, $pattern, $hours = 24) {
    $sql = "SELECT COUNT(*) AS c FROM AuditLog WHERE action LIKE ? AND created_at >= DATEADD(hour, -?, GETDATE())";
    $stmt = @sqlsrv_query($conn, $sql, [$pattern, $hours]);
    if (!$stmt) return 0;
    $r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    return (int)($r['c'] ?? 0);
}

$kpi_pw_views_24h  = countAction($conn, 'Passwort anzeigen%', 24);
$kpi_failed_24h    = countAction($conn, 'Login fehlgeschlagen%', 24);

// aktive Benutzer (distinct in 24h)
$sql = "SELECT COUNT(DISTINCT username) AS c FROM AuditLog WHERE created_at >= DATEADD(hour, -24, GETDATE())";
$stmt = @sqlsrv_query($conn, $sql);
$row = $stmt ? sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) : ['c' => 0];
$kpi_active_users = (int)($row['c'] ?? 0);

// letzter Event
$sql = "SELECT TOP 1 created_at FROM AuditLog ORDER BY created_at DESC";
$stmt = @sqlsrv_query($conn, $sql);
$last = '–';
if ($stmt && ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))) {
    $ts = $r['created_at'];
    if ($ts instanceof DateTime) {
        $last = $ts->format('d.m.Y H:i:s');
    } elseif (is_string($ts)) {
        $last = date('d.m.Y H:i:s', strtotime($ts));
    }
}

// Security Alerts (kurz)
$alerts = [];
// Top IPs mit Fehlversuchen (>=5)
$sql = "SELECT TOP 5 ip_address, COUNT(*) c FROM AuditLog
        WHERE action LIKE 'Login fehlgeschlagen%' AND created_at >= DATEADD(hour, -24, GETDATE())
        GROUP BY ip_address HAVING COUNT(*) >= 5 ORDER BY c DESC";
$stmt = @sqlsrv_query($conn, $sql);
if ($stmt) {
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $ip = $r['ip_address'] ?: '(unbekannt)';
        $alerts[] = "🚨 <strong>$ip</strong> mit <strong>{$r['c']}</strong> fehlgeschlagenen Logins (24h).";
    }
}

// Close
sqlsrv_close($conn);

// Ausgabe
echo json_encode([
    'kpis' => [
        'pw_views_24h'     => $kpi_pw_views_24h,
        'failed_24h'       => $kpi_failed_24h,
        'active_users_24h' => $kpi_active_users,
        'last_event'       => $last,
    ],
    'trend' => [
        'labels'   => $labels,
        'pw_views' => $pw_data,
        'failed'   => $fail_data,
    ],
    'security' => $alerts,
], JSON_UNESCAPED_UNICODE);
