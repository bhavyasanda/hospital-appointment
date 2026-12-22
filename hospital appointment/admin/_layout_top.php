<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');
$user = current_user();
$pdo = db();
$active = $active ?? '';
function anav(string $key, string $active): string { return $key === $active ? ' class="active"' : ''; }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo e($page_title ?? 'Admin Dashboard - CarePoint'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
  <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>
  <header class="site-header">
    <div class="container nav">
      <a class="brand" href="<?= BASE_URL ?>/index.php">
        <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="5"/></svg></span>
        <span class="brand-name">CarePoint <small>Hospital</small></span>
      </a>
      <button class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav">
        <span></span><span></span><span></span>
      </button>
      <nav class="main-nav" id="mainNav">
        <a href="<?= BASE_URL ?>/index.php">Home</a>
        <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
        <a href="<?= BASE_URL ?>/admin/appointments.php">Appointments</a>
        <a class="nav-cta" href="<?= BASE_URL ?>/logout.php">Logout</a>
      </nav>
    </div>
  </header>
  <main>
    <div class="container dash-layout">
      <aside class="dash-sidebar">
        <div class="dash-user">
          <div class="dash-avatar"><?php echo e(strtoupper(substr($user['name'],0,1))); ?></div>
          <div>
            <h3><?php echo e($user['name']); ?></h3>
            <p>Administrator</p>
          </div>
        </div>
        <nav class="dash-nav">
          <a href="<?= BASE_URL ?>/admin/dashboard.php"<?php echo anav('dashboard',$active); ?>><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard</a>
          <a href="<?= BASE_URL ?>/admin/doctors.php"<?php echo anav('doctors',$active); ?>><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>Doctors</a>
          <a href="<?= BASE_URL ?>/admin/departments.php"<?php echo anav('departments',$active); ?>><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><path d="M9 22V12h6v10"/></svg>Departments</a>
          <a href="<?= BASE_URL ?>/admin/patients.php"<?php echo anav('patients',$active); ?>><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>Patients</a>
          <a href="<?= BASE_URL ?>/admin/appointments.php"<?php echo anav('appointments',$active); ?>><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>Appointments</a>
          <a href="<?= BASE_URL ?>/admin/schedules.php"<?php echo anav('schedules',$active); ?>><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>Doctor Schedules</a>
          <a href="<?= BASE_URL ?>/admin/reports.php"<?php echo anav('reports',$active); ?>><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>Reports</a>
          <div class="nav-divider"></div>
          <a href="<?= BASE_URL ?>/logout.php"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>Logout</a>
        </nav>
      </aside>
      <div class="dash-main">
        <?php $flash = get_flash(); if ($flash): ?>
          <div class="alert alert-<?php echo e($flash['type']); ?>" style="margin-bottom:20px;">
            <span class="alert-icon"><?php echo $flash['type'] === 'success' ? '&#10003;' : '&#9432;'; ?></span>
            <span class="alert-text"><?php echo e($flash['message']); ?></span>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
          </div>
        <?php endif; ?>
