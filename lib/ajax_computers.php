<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/ldap_helper.php';
require __DIR__. '/auth.php';
start_secure_session();

if (empty($_SESSION['logged_in'])) {
    header("Location: login.php?msg=Bitte%20neu%20einloggen");
    exit;
}

$cfg = require __DIR__.'/../config.php';
$selected_ou = $_POST['ou'] ?? null;
$computers = [];

if ($selected_ou) {
    $computers = get_computers_from_ou($cfg['laps_tool_path'], $selected_ou);
}
?>

<?php if ($selected_ou && count($computers) > 0): ?>
<div class="card card-custom p-3">
  <h5 class="mb-3">Computer in <?=htmlspecialchars(array_search($selected_ou, $cfg['computer_ou']))?></h5>
  <table class="table table-striped table-hover table-sm">
  <thead class="table-primary">
  <tr><th>Computer</th><th>Status</th><th>Ablauf</th><th>Aktionen</th></tr>
  </thead>
  <tbody>
  <?php foreach ($computers as $c): ?>
  <tr>
      <td><?=htmlspecialchars($c['Computer'] ?? '')?></td>
      <td><?=htmlspecialchars($c['Status'] ?? '')?></td>
      <td><?=htmlspecialchars($c['Expiry'] ?? '')?></td>
      <td>
          <a class="btn btn-sm btn-outline-primary" href="view.php?cn=<?=urlencode($c['Computer'] ?? '')?>">Anzeigen</a>
      </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
  </table>
</div>
<?php else: ?>
<p class="text-muted">Keine Computer in dieser OU gefunden.</p>
<?php endif; ?>
