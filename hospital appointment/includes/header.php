<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
$flash = get_flash();
$user = current_user();
$current_page = basename($_SERVER['PHP_SELF']);
function nav_active(string $page, string $current): string {
    return $page === $current ? ' class="active"' : '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo e($page_title ?? 'CarePoint Hospital'); ?></title>
  <meta name="description" content="CarePoint Hospital - Book doctor appointments online. Easy, fast, and secure." />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css" />
  <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>
  <div class="page-bg" aria-hidden="true">
    <span class="orb orb-a"></span>
    <span class="orb orb-b"></span>
  </div>

  <header class="site-header">
    <div class="container nav">
      <a class="brand" href="<?= BASE_URL ?>/index.php" aria-label="CarePoint home">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M12 5v14M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="5"/>
          </svg>
        </span>
        <span class="brand-name">CarePoint <small>Hospital</small></span>
      </a>
      <button class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav">
        <span></span><span></span><span></span>
      </button>
      <nav class="main-nav" id="mainNav">
        <a href="<?= BASE_URL ?>/index.php"<?php echo nav_active('index.php', $current_page); ?>>Home</a>
        <a href="<?= BASE_URL ?>/about.php"<?php echo nav_active('about.php', $current_page); ?>>About</a>
        <a href="<?= BASE_URL ?>/doctors.php"<?php echo nav_active('doctors.php', $current_page); ?>>Doctors</a>
        <a href="<?= BASE_URL ?>/departments.php"<?php echo nav_active('departments.php', $current_page); ?>>Departments</a>
        <a href="<?= BASE_URL ?>/book_appointment.php"<?php echo nav_active('book_appointment.php', $current_page); ?>>Book Appointment</a>
        <a href="<?= BASE_URL ?>/contact.php"<?php echo nav_active('contact.php', $current_page); ?>>Contact</a>
        <?php if ($user): ?>
          <div class="nav-user">
            <button class="nav-user-btn" id="userMenuBtn" aria-haspopup="true" aria-expanded="false">
              <span class="avatar"><?php echo e(strtoupper(substr($user['name'], 0, 1))); ?></span>
              <span class="nav-user-name"><?php echo e(explode(' ', $user['name'])[0]); ?></span>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </button>
            <div class="nav-dropdown" id="userDropdown">
              <div class="nav-dropdown-head">
                <strong><?php echo e($user['name']); ?></strong>
                <span><?php echo e(ucfirst($user['role'])); ?></span>
              </div>
              <?php if ($user['role'] === 'patient'): ?>
                <a href="<?= BASE_URL ?>/patient/dashboard.php">My Dashboard</a>
                <a href="<?= BASE_URL ?>/patient/appointments.php">My Appointments</a>
                <a href="<?= BASE_URL ?>/patient/profile.php">Profile</a>
              <?php elseif ($user['role'] === 'doctor'): ?>
                <a href="<?= BASE_URL ?>/doctor/dashboard.php">Doctor Dashboard</a>
                <a href="<?= BASE_URL ?>/doctor/appointments.php">Appointments</a>
                <a href="<?= BASE_URL ?>/doctor/schedule.php">My Schedule</a>
              <?php elseif ($user['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php">Admin Dashboard</a>
                <a href="<?= BASE_URL ?>/admin/doctors.php">Manage Doctors</a>
                <a href="<?= BASE_URL ?>/admin/appointments.php">Appointments</a>
              <?php endif; ?>
              <a href="<?= BASE_URL ?>/logout.php" class="logout-link">Logout</a>
            </div>
          </div>
        <?php else: ?>
          <a class="nav-cta" href="<?= BASE_URL ?>/login.php">Login</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="container flash-wrap">
      <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert">
        <span class="alert-icon" aria-hidden="true"><?php echo $flash['type'] === 'success' ? '&#10003;' : '&#9432;'; ?></span>
        <span class="alert-text"><?php echo e($flash['message']); ?></span>
        <button class="alert-close" aria-label="Dismiss" onclick="this.parentElement.remove()">&times;</button>
      </div>
    </div>
  <?php endif; ?>
  <main>
