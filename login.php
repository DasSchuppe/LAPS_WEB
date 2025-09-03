<?php
session_name("lapsweb_session");
session_start();
require __DIR__.'/config.php';
require __DIR__.'/lib/ldap_helper.php';
require __DIR__.'/lib/audit.php';

$cfg = require __DIR__.'/config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // IP-Adresse ermitteln
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unbekannt';

    try {
        $conn = ldap_connect_service($cfg['ldap']);
        $user_dn = ldap_authenticate_user($conn, $cfg['ldap'], $username, $password);

        $_SESSION['logged_in'] = true;
        $_SESSION['ldap_user'] = $username;
        $_SESSION['ldap_password'] = $password;
        $_SESSION['last_activity'] = time();

        // Audit-Log schreiben (Login erfolgreich)
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        audit_log($cfg, $username, 'Login erfolgreich', '', $ip);

        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();

        // Audit-Log schreiben (Login fehlgeschlagen, inkl. eingegebener Username)
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $details = !empty($e->getMessage()) ? "Fehler: " . $e->getMessage() : null;
        audit_log($cfg, $username !== '' ? $username : 'unbekannt', 'Login fehlgeschlagen', $details, $ip);
    }
}
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <title>LAPS Web Login</title>
  <link href="css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(to right, #4e73df, #224abe);
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }
    .login-card {
      background: #fff;
      padding: 2rem;
      border-radius: 0.75rem;
      box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.2);
      width: 100%;
      max-width: 400px;
    }
  </style>
</head>
<body>
  <div class="login-card">
    <h3 class="text-center mb-4">LAPS Web Login</h3>
    <?php if (!empty($_GET['msg'])): ?>
    <div class="alert alert-warning text-center">
      <?=htmlspecialchars($_GET['msg'])?>
    </div>
    <?php endif; ?>
    <div class="alert alert-warning text-center" role="alert">
            ⚠️ Bitte melden Sie sich mit Ihrem LDAP-Benutzer an.
    </div>
    <?php if($error): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>
    <form method="post">
      <div class="mb-3">
        <label for="username" class="form-label">Benutzername</label>
        <input type="text" class="form-control" id="username" name="username" required autofocus>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Passwort</label>
        <input type="password" class="form-control" id="password" name="password" required>
      </div>
      <button type="submit" class="btn btn-primary w-100">Anmelden</button>
    </form>
  </div>
</body>
</html>