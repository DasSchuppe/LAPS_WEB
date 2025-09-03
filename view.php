<?php
require __DIR__.'/config.php';
require __DIR__.'/lib/ldap_helper.php';
require __DIR__.'/lib/auth.php';

$cn = $_GET['cn'] ?? null;
if (!$cn) {
    die("Kein Computer ausgewählt");
}

$cfg = require __DIR__.'/config.php';
$details = get_computer_details($cfg['laps_tool_path'], $cn);

start_secure_session();

if (empty($_SESSION['logged_in'])) {
    header("Location: login.php?msg=Bitte%20neu%20einloggen");
    exit;
}



include __DIR__.'/lib/navbar.php';
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>LAPS Web — <?=htmlspecialchars($cn)?></title>
<link rel="stylesheet" href="css/bootstrap.min.css">
<style>
    .card-tile {
        min-height: 120px;
    }
    .card-header {
        font-weight: bold;
    }
</style>
</head>
<body class="bg-light">

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Details: <?=htmlspecialchars($cn)?></h3>
        <a href="index.php" class="btn btn-outline-primary">← Zurück</a>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card card-tile shadow-sm">
                <div class="card-header bg-light">Computer</div>
                <div class="card-body">
                    <?=htmlspecialchars($details['Computer'] ?? '')?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-tile shadow-sm">
                <div class="card-header bg-light">Status</div>
                <div class="card-body">
                    <?php
                        $status = $details['Status'] ?? '';
                        $badgeClass = $status === 'OK' ? 'bg-success' : 'bg-secondary';
                    ?>
                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-tile shadow-sm">
                <div class="card-header bg-light">Ablauf</div>
                <div class="card-body">
                    <?= format_expiry($details['Expiry'] ?? '') ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-tile shadow-sm">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <span>Passwort</span>
                </div>
                <div class="card-body d-flex align-items-center">
                    <code id="password-field" style="flex:1;">•••••••</code>
                    <button class="btn btn-sm btn-outline-secondary ms-2" 
                            type="button" 
                            onclick="togglePassword()">
                        👁
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let passwordVisible = false;
function togglePassword() {
    const field = document.getElementById("password-field");
    if (!passwordVisible) {
        field.textContent = "<?=htmlspecialchars($details['Password'] ?? '')?>";
        passwordVisible = true;

        fetch("lib/audit.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        credentials: "same-origin",
        body: new URLSearchParams({
            action: "Passwort anzeigen",
            details: "Computer: <?=addslashes($details['Computer'])?>",
            user: "<?=addslashes($_SESSION['ldap_user'] ?? 'unbekannt')?>",
            ip: "<?=addslashes($_SERVER['REMOTE_ADDR'] ?? 'unknown')?>"
        })
    })
    .then(res => res.json())
    .then(data => console.log(data))
    .catch(err => console.error(err));
    } else {
        field.textContent = "•••••••";
        passwordVisible = false;
    }
}
</script>

</body>
</html>
