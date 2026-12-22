<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_login('doctor');
$user = current_user();
$pdo = db();

$dst = $pdo->prepare("SELECT d.*, u.name, u.email, u.phone, dep.name AS department_name FROM doctors d JOIN users u ON u.id=d.user_id JOIN departments dep ON dep.id=d.department_id WHERE d.user_id=? LIMIT 1");
$dst->execute([$user['id']]);
$doctor = $dst->fetch();
if (!$doctor) {
    set_flash('error', 'Doctor profile not found. Please contact admin.');
    redirect('/login.php');
}
$doctorId = (int)$doctor['id'];
$_SESSION['user']['doctor_id'] = $doctorId;

$active = $active ?? '';
function dnav(string $key, string $active): string { return $key === $active ? ' class="active"' : ''; }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo e($page_title ?? 'Doctor Dashboard - CarePoint'); ?></title>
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
        <a href="<?= BASE_URL ?>/doctor/dashboard.php">Dashboard</a>
        <a href="<?= BASE_URL ?>/doctor/appointments.php">Appointments</a>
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
            <p><?php echo e($doctor['specialization']); ?></p>
          </div>
        </div>
        <nav class="dash-nav">
          <a href="<?= BASE_URL ?>/doctor/dashboard.php"<?php echo dnav('dashboard',$active); ?>>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
          </a>
          <a href="<?= BASE_URL ?>/doctor/appointments.php"<?php echo dnav('appointments',$active); ?>>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            Appointments
          </a>
          <a href="<?= BASE_URL ?>/doctor/schedule.php"<?php echo dnav('schedule',$active); ?>>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
            My Schedule
          </a>
          <a href="<?= BASE_URL ?>/doctor/profile.php"<?php echo dnav('profile',$active); ?>>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Profile
          </a>
          <div class="nav-divider"></div>
          <a href="<?= BASE_URL ?>/logout.php">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
            Logout
          </a>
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
