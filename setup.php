<?php
require __DIR__ . '/lib/auth.php';       // <- stellt start_secure_session bereit
$cfgFile = __DIR__ . '/config.php';
$cfg     = require $cfgFile;

start_secure_session();                  // Session und Timeout-Handling

// Flash-Message lesen
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

if (empty($_SESSION['logged_in'])) {
    header("Location: login.php?msg=Bitte%20neu%20einloggen");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Neue Config aus POST (verwende dieselben Namen wie im Formular!)
    $newCfg = [
        'ldap' => [
            'host'         => trim($_POST['ldap_host'] ?? ''),
            'method'       => trim($_POST['ldap_method'] ?? 'ldap'),
            'user_base_dn' => trim($_POST['user_base_dn'] ?? ''),
            'service_user' => trim($_POST['service_user'] ?? ''),
            'service_pass' => trim($_POST['service_pass'] ?? ''),
        ],
        'computer_ou'    => [],
        'laps_tool_path' => trim($_POST['laps_tool_path'] ?? ''),
        'logo_path'      => $cfg['logo_path'] ?? 'img/logo.png',
        'audit_db'       => [
            'host'   => trim($_POST['audit_host'] ?? ''),
            'dbname' => trim($_POST['audit_dbname'] ?? ''),
            'user'   => trim($_POST['audit_user'] ?? ''),
            'pass'   => trim($_POST['audit_pass'] ?? ''),
        ],
        'info_text'      => trim($_POST['info_text'] ?? ''),
    ];

    // OUs dynamisch übernehmen
    if (!empty($_POST['ou_label']) && !empty($_POST['ou_value'])) {
        foreach ($_POST['ou_label'] as $i => $label) {
            $label = trim($label);
            $value = trim($_POST['ou_value'][$i] ?? '');
            if ($label !== '' && $value !== '') {
                $newCfg['computer_ou'][$label] = $value;
            }
        }
    }

    // Logo Upload
    if (isset($_FILES['logo_upload']) && $_FILES['logo_upload']['error'] === UPLOAD_ERR_OK) {
        $uploadDir  = __DIR__ . '/img/';
        if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }
        $tmpName    = $_FILES['logo_upload']['tmp_name'];
        $fileName   = basename($_FILES['logo_upload']['name']);
        $targetPath = $uploadDir . $fileName;
        if (move_uploaded_file($tmpName, $targetPath)) {
            $newCfg['logo_path'] = 'img/' . $fileName;
        }
    }

    // Änderungen feststellen (Arrays vs. Skalare korrekt behandeln)
    $changes = [];
    foreach ($newCfg as $section => $values) {
        if (is_array($values)) {
            foreach ($values as $k => $v) {
                $old = $cfg[$section][$k] ?? '';
                if ($old !== $v) {
                    $changes[] = "$section.$k: '$old' → '$v'";
                }
            }
        } else {
            $old = $cfg[$section] ?? '';
            if ($old !== $values) {
                $changes[] = "$section: '$old' → '$values'";
            }
        }
    }

    // Config-Datei schreiben (sichere Variante mit Newlines)
    $configContent = "<?php\nreturn " . var_export($newCfg, true) . ";\n";
    $writeOk = (file_put_contents($cfgFile, $configContent) !== false);

    // === Audit-Log immer VOR Redirect, mit passender DB-Config ===
    if (!empty($changes)) {
        require_once __DIR__ . '/lib/audit.php';
        // Wenn die neue DB-Config vollständig ist, dorthin loggen, sonst alte verwenden
        $cfgToUse = (!empty($newCfg['audit_db']['host']) && !empty($newCfg['audit_db']['dbname']))
            ? $newCfg
            : $cfg;
        audit_log(
            $cfgToUse,
            $_SESSION['ldap_user'] ?? 'setup',
            $writeOk ? 'Config geändert' : 'Config speichern fehlgeschlagen',
            implode('; ', $changes)
        );
    }

    if ($writeOk) {
        $_SESSION['message']    = 'Konfiguration gespeichert!';
        $_SESSION['just_saved'] = true; // unterdrückt initiales Audit-Load
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $message = '<div class="alert alert-danger">Fehler beim Speichern!</div>';
    }
}
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>LAPS Web Setup</title>
<link rel="stylesheet" href="css/bootstrap.min.css">
<style>
/* Sidebar nur innerhalb des Setup-Bereiches */
.setup-container {
    display: flex;
    min-height: calc(100vh - 56px); /* Navbar-Höhe abziehen */
}
.sidebar {
    min-width: 220px; 
    background: #0d6efd; 
    color: #fff;
    padding-top: 1rem;
}
.sidebar a { 
    color: #fff; 
    display: block; 
    padding: 10px 15px; 
    text-decoration: none; 
}
.sidebar a:hover { background: #0b5ed7; }
.content { 
    flex: 1; 
    padding: 20px; 
    background: #f8f9fa; 
}
.card { margin-bottom: 1rem; }
</style>
</head>
<body>

<?php include __DIR__ . '/lib/navbar.php'; ?>

<div class="setup-container">
    <div class="sidebar">
        <h5 class="text-center">⚙️ Setup</h5>
        <a href="#" onclick="showSection('ldap');return false;">LDAP</a>
        <a href="#" onclick="showSection('ous');return false;">Computer OUs</a>
        <a href="#" onclick="showSection('web');return false;">Webseite</a>
        <a href="#" onclick="showSection('audit');return false;">Audit DB</a>
        <a href="#" onclick="showSection('auditlog');return false;">Audit Log</a>
    </div>

    <div class="content">
        <h3>LAPS Web Setup</h3>
        <a href="index.php" class="btn btn-secondary">⬅ Zurück zur Startseite</a>
        <?= $message ?>
        <form method="post" enctype="multipart/form-data">
            <!-- LDAP Settings -->
            <div id="section-ldap" class="section">
                <div class="card p-3">
                    <h5>LDAP Einstellungen</h5>
                    <div class="mb-2">
                        <label>Host</label>
                        <input type="text" class="form-control" name="ldap_host" value="<?=htmlspecialchars($cfg['ldap']['host'] ?? '')?>">
                    </div>
                    <div class="mb-2">
                        <label>Methode</label>
                        <select class="form-select" name="ldap_method">
                            <?php foreach(['ldap','ldaps','tls'] as $method): ?>
                                <option value="<?=$method?>" <?=($cfg['ldap']['method']??'ldap')===$method?'selected':''?>><?=$method?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label>User Base DN</label>
                        <input type="text" class="form-control" name="user_base_dn" value="<?=htmlspecialchars($cfg['ldap']['user_base_dn'] ?? '')?>">
                    </div>
                    <div class="mb-2">
                        <label>Service User</label>
                        <input type="text" class="form-control" name="service_user" value="<?=htmlspecialchars($cfg['ldap']['service_user'] ?? '')?>">
                    </div>
                    <div class="mb-2">
                        <label>Service Passwort</label>
                        <input type="password" class="form-control" name="service_pass" value="<?=htmlspecialchars($cfg['ldap']['service_pass'] ?? '')?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-success mt-3">💾 Speichern</button>
            </div>

            <!-- Computer OUs -->
            <div id="section-ous" class="section" style="display:none;">
                <div class="card p-3">
                    <h5>Computer OUs</h5>
                    <div id="ou-list">
                        <?php foreach(($cfg['computer_ou'] ?? []) as $label => $value): ?>
                            <div class="row mb-2 ou-item">
                                <div class="col-4">
                                    <input type="text" class="form-control" name="ou_label[]" value="<?=htmlspecialchars($label)?>" placeholder="Label">
                                </div>
                                <div class="col-7">
                                    <input type="text" class="form-control" name="ou_value[]" value="<?=htmlspecialchars($value)?>" placeholder="OU DN">
                                </div>
                                <div class="col-1">
                                    <button type="button" class="btn btn-danger" onclick="removeOu(this)">✖</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary mt-2" onclick="addOu()">+ OU hinzufügen</button>
                </div>
                <button type="submit" class="btn btn-success mt-3">💾 Speichern</button>
            </div>

            <!-- Webseite Settings -->
            <div id="section-web" class="section" style="display:none;">
                <div class="card p-3">
                    <h5>Webseiten Einstellungen</h5>
                    <div class="mb-2">
                        <label>Pfad zur LAPS Tool EXE</label>
                        <input type="text" class="form-control" name="laps_tool_path" value="<?=htmlspecialchars($cfg['laps_tool_path'] ?? '')?>">
                    </div>
                    <div class="mb-3">
                        <label>Info Text</label>
                        <textarea class="form-control" name="info_text" rows="3" placeholder="Info Text anzeigen"><?=htmlspecialchars($cfg['info_text'] ?? '')?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="logo_upload" class="form-label">Logo hochladen</label>
                        <input type="file" class="form-control" name="logo_upload" id="logo_upload" accept="image/*">
                        <?php if(!empty($cfg['logo_path'])): ?>
                            <img src="<?=htmlspecialchars($cfg['logo_path'])?>" alt="aktuelles Logo" class="mt-2" style="height:40px;">
                        <?php endif; ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-success mt-3">💾 Speichern</button>
            </div>

            <!-- Audit DB Settings -->
            <div id="section-audit" class="section" style="display:none;">
                <div class="card p-3">
                    <h5>Audit DB Einstellungen</h5>
                    <div class="mb-2">
                        <label>Host</label>
                        <input type="text" class="form-control" name="audit_host" value="<?=htmlspecialchars($cfg['audit_db']['host'] ?? '')?>">
                    </div>
                    <div class="mb-2">
                        <label>Datenbankname</label>
                        <input type="text" class="form-control" name="audit_dbname" value="<?=htmlspecialchars($cfg['audit_db']['dbname'] ?? '')?>">
                    </div>
                    <div class="mb-2">
                        <label>Benutzer</label>
                        <input type="text" class="form-control" name="audit_user" value="<?=htmlspecialchars($cfg['audit_db']['user'] ?? '')?>">
                    </div>
                    <div class="mb-2">
                        <label>Passwort</label>
                        <input type="password" class="form-control" name="audit_pass" value="<?=htmlspecialchars($cfg['audit_db']['pass'] ?? '')?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-success mt-3">💾 Speichern</button>
            </div>
        </form>

        <!-- Audit Log -->
        <div id="section-auditlog" class="section" style="display:none;">
            <div class="card p-3">
                <h5>Audit Log</h5>
                <form id="audit-form">
                    Filter Type:
                    <select name="filterType">
                        <option value="">Alle</option>
                        <option value="Config geändert">Config geändert</option>
                        <option value="Login">Login</option>
                        <option value="Passwort anzeigen">Passwort anzeigen</option>
                    </select>
                    Benutzer: <input type="text" name="searchUser">
                    IP: <input type="text" name="searchIP">
                    Von: <input type="datetime-local" name="startTime">
                    Bis: <input type="datetime-local" name="endTime">
                    <button type="submit">Filtern</button>
                    <button type="submit" name="exportCSV" value="1">CSV Export</button>
                </form>
                <div id="audit-results"></div>
            </div>
        </div>
    </div>
</div>

<script>
function showSection(id) {
    document.querySelectorAll('.section').forEach(sec => sec.style.display='none');
    document.getElementById('section-'+id).style.display='block';
}
function addOu() {
    const container = document.getElementById('ou-list');
    const div = document.createElement('div');
    div.className = 'row mb-2 ou-item';
    div.innerHTML = `
        <div class="col-4"><input type="text" class="form-control" name="ou_label[]" placeholder="Label"></div>
        <div class="col-7"><input type="text" class="form-control" name="ou_value[]" placeholder="OU DN"></div>
        <div class="col-1"><button type="button" class="btn btn-danger" onclick="removeOu(this)">✖</button></div>`;
    container.appendChild(div);
}
function removeOu(btn) { btn.closest('.ou-item').remove(); }

document.getElementById('audit-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('lib/auditlog_data.php', { method: 'POST', body: formData })
        .then(r => r.text())
        .then(html => { document.getElementById('audit-results').innerHTML = html; })
        .catch(() => { document.getElementById('audit-results').innerHTML = "<div class='alert alert-danger'>Fehler beim Laden</div>"; });
});

// Initial laden: nur Filter laden, kein CSV
<?php if (empty($_SESSION['just_saved']) && !empty($cfg['audit_db']['host']) && !empty($cfg['audit_db']['dbname'])): ?>
fetch('lib/auditlog_data.php', { method: 'POST', body: new FormData(document.getElementById('audit-form')) })
    .then(r => r.text())
    .then(html => { document.getElementById('audit-results').innerHTML = html; })
    .catch(() => { document.getElementById('audit-results').innerHTML = "<div class='alert alert-danger'>Fehler beim Laden</div>"; });
<?php endif; ?>
<?php unset($_SESSION['just_saved']); ?>

document.querySelector('button[name="exportCSV"]').addEventListener('click', function(e){
    e.preventDefault();
    const formData = new FormData(document.getElementById('audit-form'));
    const params = new URLSearchParams(formData).toString();
    window.location.href = 'lib/auditlog_data.php?' + params;
});
</script>
</body>
</html>
