<?php
require __DIR__. '/lib/ldap_helper.php';
require __DIR__.'/lib/auth.php';

$cfg = require __DIR__.'/config.php';

start_secure_session();

// Login Check
if (empty($_SESSION['logged_in'])) {
    header("Location: login.php?msg=Bitte%20neu%20einloggen");
    exit;
}

include __DIR__.'/lib/navbar.php';

$selected_ou = $_POST['ou'] ?? null;
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>LAPS Web — Computer</title>
<link rel="stylesheet" href="css/bootstrap.min.css">
<style>
  body { background: #f4f6f9; }
  .card-custom { box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15); border-radius: 0.75rem; }
</style>
<script src="script/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container mt-4">
  <div class="card card-custom p-3 mb-4">
    <form id="ou-form" class="d-flex align-items-center">
      <label class="me-2 mb-0 fw-bold">OU auswählen:</label>
      <select name="ou" id="ou-select" class="form-select w-auto me-2">
          <option value="">-- OU auswählen --</option>
          <?php foreach ($cfg['computer_ou'] as $label => $ou): ?>
              <option value="<?=htmlspecialchars($ou)?>" <?=($selected_ou === $ou ? 'selected' : '')?>><?=htmlspecialchars($label)?></option>
          <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Computer laden</button>
    </form>
  </div>

  <div id="computer-table"></div>
</div>

<script>
$('#ou-form').on('submit', function(e){
    e.preventDefault();
    var ou = $('#ou-select').val();
    $.post('lib/ajax_computers.php', { ou: ou }, function(data){
        $('#computer-table').html(data);
    });
});
</script>
</body>
</html>
