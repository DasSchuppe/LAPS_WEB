<?php
// dashboard.php
require __DIR__.'/lib/auth.php';
start_secure_session();

if (empty($_SESSION['logged_in'])) {
    header("Location: login.php?msg=Bitte%20neu%20einloggen");
    exit;
}

$cfg = require __DIR__.'/config.php';
include __DIR__.'/lib/navbar.php';
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>LAPS Web – Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background:#f7f9fc; }
  .card-kpi { border:0; border-radius:0.75rem; box-shadow:0 0.5rem 1rem rgba(0,0,0,.08); }
  .kpi-value { font-size:1.75rem; font-weight:700; line-height:1; }
  .kpi-sub { font-size:.9rem; opacity:.8; }
  .list-tight li { margin-bottom:.35rem; }

  .chart-holder {
    position: relative;
    height: 360px;
    width: 100%;
  }
  .chart-holder canvas {
    position: absolute;
    inset: 0;
    width: 100% !important;
    height: 100% !important;
  }
</style>
</head>
<body class="pb-5">
<div class="container-fluid mt-3">

  <!-- Info-Card -->
  <div class="row g-3 mb-3">
    <div class="col-12">
      <div class="card card-kpi p-3">
        <h5 class="mb-2">Info</h5>
        <p class="mb-0"><?= nl2br(htmlspecialchars($cfg['info_text'] ?? '')) ?></p>
      </div>
    </div>
  </div>

  <!-- Rechnersuche -->
  <div class="row g-3 mb-3">
    <div class="col-12">
      <div class="card card-kpi p-3">
        <h5 class="mb-2">Rechner suchen</h5>
        <form method="get" action="view.php" class="d-flex">
          <input type="text" name="cn" class="form-control me-2" placeholder="Rechnername eingeben" required>
          <button type="submit" class="btn btn-primary">Suchen</button>
        </form>
      </div>
    </div>
  </div>

  <!-- KPIs -->
  <div class="row g-3">
    <div class="col-12 col-md-6 col-xl-3">
      <div class="card card-kpi p-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="kpi-sub">Passwortanzeigen (24h)</div>
            <div id="kpiPwViews" class="kpi-value">–</div>
          </div>
          <div class="display-6">🔑</div>
        </div>
        <div class="kpi-sub mt-2 text-muted">Aktion: „Passwort anzeigen“</div>
      </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
      <div class="card card-kpi p-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="kpi-sub">Login fehlgeschlagen (24h)</div>
            <div id="kpiFailed" class="kpi-value">–</div>
          </div>
          <div class="display-6">🚫</div>
        </div>
        <div class="kpi-sub mt-2 text-muted">Sicherheitsindikator</div>
      </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
      <div class="card card-kpi p-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="kpi-sub">Aktive Benutzer (24h)</div>
            <div id="kpiActiveUsers" class="kpi-value">–</div>
          </div>
          <div class="display-6">👥</div>
        </div>
        <div class="kpi-sub mt-2 text-muted">Distinct User in AuditLog</div>
      </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
      <div class="card card-kpi p-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="kpi-sub">Letzter Zugriff</div>
            <div id="kpiLastEvent" class="kpi-value" style="font-size:1.1rem;">–</div>
          </div>
          <div class="display-6">⏱️</div>
        </div>
        <div class="kpi-sub mt-2 text-muted">Zeit letzter Audit-Eintrag</div>
      </div>
    </div>
  </div>

  <!-- Chart + Security -->
  <div class="row g-3 mt-1">
    <div class="col-12 col-xl-8">
      <div class="card card-kpi p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h5 class="mb-0">Trends (14 Tage)</h5>
          <div class="text-muted small">„Passwort anzeigen“ vs. „Login fehlgeschlagen“</div>
        </div>
        <div class="chart-holder">
          <canvas id="trendChart"></canvas>
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="card card-kpi p-3">
        <h5 class="mb-2">Security / Auffälligkeiten</h5>
        <ul id="secList" class="list-unstyled list-tight mb-0">
          <li class="text-muted">Wird geladen …</li>
        </ul>
      </div>
    </div>
  </div>

</div>

<script src="script/bootstrap.bundle.min.js"></script>
<script src="script/chart.umd.min.js"></script>
<script>
let chartInstance = null;

async function loadDashboard() {
  try {
    const res = await fetch('lib/dashboard_data.php', { cache: 'no-store' });
    const data = await res.json();
    if (data.error) {
      console.error('Dashboard error:', data);
      return;
    }

    // KPIs
    document.getElementById('kpiPwViews').textContent = data.kpis?.pw_views_24h ?? '0';
    document.getElementById('kpiFailed').textContent  = data.kpis?.failed_24h ?? '0';
    document.getElementById('kpiActiveUsers').textContent = data.kpis?.active_users_24h ?? '0';
    document.getElementById('kpiLastEvent').textContent   = data.kpis?.last_event ?? '–';

    // Security list
    const secList = document.getElementById('secList');
    secList.innerHTML = '';
    if (Array.isArray(data.security) && data.security.length) {
      data.security.forEach(item => {
        const li = document.createElement('li');
        li.innerHTML = item;
        secList.appendChild(li);
      });
    } else {
      secList.innerHTML = '<li class="text-muted">Keine Auffälligkeiten</li>';
    }

    // Chart data
    const labels = data.trend?.labels ?? [];
    const pwData = data.trend?.pw_views ?? [];
    const failData = data.trend?.failed ?? [];

    if (chartInstance) {
      chartInstance.destroy();
      chartInstance = null;
    }

    const ctx = document.getElementById('trendChart').getContext('2d');
    chartInstance = new Chart(ctx, {
      type: 'line',
      data: {
        labels,
        datasets: [
          { label: 'Passwort anzeigen', data: pwData, tension: .2, fill: false },
          { label: 'Login fehlgeschlagen', data: failData, tension: .2, fill: false }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        scales: { y: { beginAtZero: true, ticks: { precision:0 } } }
      }
    });

  } catch (e) {
    console.error('loadDashboard error', e);
  }
}

loadDashboard();
</script>
</body>
</html>
