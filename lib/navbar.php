<?php
// Navbar-Komponente
$username = $_SESSION['ldap_user'] ?? 'Gast';

// Logo aus Config, Fallback auf Standard
$cfg = require __DIR__ . '/../config.php';
$logoPath = $cfg['logo_path'] ?? 'img/logo.png';

// Optional: Berechtigungscheck für Setup-Link
$isAdmin = !empty($_SESSION['ldap_user']); // hier könnte ein echter Admin-Check rein

// Aktuelle Seite ermitteln
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<head>
  <link rel="icon" type="image/x-icon" href="<?=htmlspecialchars($logoPath)?>">
</head>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
  <div class="container-fluid">

    <!-- Logo -->
    <a class="navbar-brand d-flex align-items-center me-3" href="index.php">
      <img src="<?=htmlspecialchars($logoPath)?>" 
           alt="Logo" 
           width="48" height="48" 
           class="rounded shadow-sm bg-light p-1">
    </a>

    <!-- Titel -->
    <span class="navbar-text fw-bold text-white me-4" style="font-size:1.3rem;">
      LAPS Web
    </span>

    <!-- Toggler -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Menü -->
    <div class="collapse navbar-collapse" id="navbarContent">
      <!-- Mittig: Links -->
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link fw-semibold <?=($currentPage=='index.php'?'active':'')?>" href="index.php">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link fw-semibold <?=($currentPage=='computers.php'?'active':'')?>" href="computers.php">
            <i class="bi bi-pc-display me-1"></i> Computer
          </a>
        </li>
        <?php if($isAdmin): ?>
        <li class="nav-item">
          <a class="nav-link fw-semibold <?=($currentPage=='setup.php'?'active':'')?>" href="setup.php">
            <i class="bi bi-gear-fill me-1"></i> Setup
          </a>
        </li>
        <?php endif; ?>
      </ul>

      <!-- Rechts: User + Logout -->
      <div class="d-flex align-items-center">
        <span class="badge rounded-pill bg-light text-primary me-3 px-3 py-2 shadow-sm">
          <i class="bi bi-person-circle me-1"></i> <?=htmlspecialchars($username)?>
        </span>
        <a class="btn btn-outline-light btn-sm px-3" href="logout.php">
          <i class="bi bi-box-arrow-right me-1"></i> Logout
        </a>
      </div>
    </div>
  </div>
</nav>
