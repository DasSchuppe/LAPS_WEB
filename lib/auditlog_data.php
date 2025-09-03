<?php
$cfg = require_once __DIR__ . '/../config.php';

$filterType = $_POST['filterType'] ?? '';
$searchUser = $_POST['searchUser'] ?? '';
$searchIP   = $_POST['searchIP'] ?? '';
$startTime  = $_POST['startTime'] ?? '';
$endTime    = $_POST['endTime'] ?? '';
$exportCSV  = isset($_POST['exportCSV']);

$serverName = $cfg['audit_db']['host'];
$connectionOptions = [
    "Database" => $cfg['audit_db']['dbname'],
    "Uid" => $cfg['audit_db']['user'],
    "PWD" => $cfg['audit_db']['pass']
];
$conn = sqlsrv_connect($serverName, $connectionOptions);

if (!$conn) {
    http_response_code(500);
    echo "Audit DB Verbindung fehlgeschlagen";
    exit;
}

// SQL-Abfrage
$sql = "SELECT id, username, action, details, created_at, ip_address FROM AuditLog WHERE 1=1";
$params = [];

// Filter Aktion
if (!empty($filterType)) {
    $sql .= " AND action LIKE ?";
    $params[] = $filterType . '%';
}

// Suche nach Benutzer
if (!empty($searchUser)) {
    $sql .= " AND username LIKE ?";
    $params[] = "%$searchUser%";
}

// Suche nach IP
if (!empty($searchIP)) {
    $sql .= " AND details LIKE ?";
    $params[] = "%$searchIP%";
}

// Startzeit
if (!empty($startTime)) {
    // datetime-local liefert z.B. 2025-08-21T13:00 → MSSQL will 2025-08-21 13:00:00
    $startTime = str_replace('T',' ',$startTime).":00";
    $sql .= " AND created_at >= ?";
    $params[] = $startTime;
}

// Endzeit
if (!empty($endTime)) {
    $endTime = str_replace('T',' ',$endTime).":00";
    $sql .= " AND created_at <= ?";
    $params[] = $endTime;
}

$sql .= " ORDER BY created_at DESC";
$stmt = sqlsrv_query($conn, $sql, $params);

$logs = [];
if ($stmt !== false) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $row['created_at'] = $row['created_at'] instanceof DateTime ? 
            $row['created_at']->format('Y-m-d H:i:s') : (new DateTime($row['created_at']))->format('Y-m-d H:i:s');
        $logs[] = $row;
    }
}

// CSV-Export
if ($exportCSV) {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=auditlog.csv");
    $out = fopen("php://output", "w");
    fputcsv($out, ["ID", "Benutzer", "Aktion", "Details", "Zeit"]);
    foreach ($logs as $log) {
        fputcsv($out, [$log['id'], $log['username'], $log['action'], $log['details'], $log['ip_address'], $log['created_at']]);
    }
    fclose($out);
    exit;
}

// HTML-Table zurückgeben
?>
<table class="table table-sm table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Benutzer</th>
            <th>IP</th>
            <th>Aktion</th>
            <th>Details</th>
            <th>Zeit</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($logs as $log): ?>
        <tr>
            <td><?= $log['id'] ?></td>
            <td><?= htmlspecialchars($log['username']) ?></td>
            <td><?= htmlspecialchars($log['ip_address'] ?? '') ?></td>
            <td><?= htmlspecialchars($log['action']) ?></td>
            <td><?= htmlspecialchars($log['details']) ?></td>
            <td><?= $log['created_at'] ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
