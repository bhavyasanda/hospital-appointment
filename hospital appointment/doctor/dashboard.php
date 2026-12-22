<?php
$active = 'dashboard';
$page_title = 'Doctor Dashboard - CarePoint Hospital';
require_once __DIR__ . '/_layout_top.php';

$today = (new DateTime('today'))->format('Y-m-d');

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND appointment_date=? AND status IN ('Pending','Confirmed')");
$stmt->execute([$doctorId, $today]);
$todayCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND status='Pending'");
$stmt->execute([$doctorId]);
$pendingCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND appointment_date >= ? AND status IN ('Pending','Confirmed')");
$stmt->execute([$doctorId, $today]);
$upcomingCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND status='Completed'");
$stmt->execute([$doctorId]);
$completedCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT a.*, up.name AS patient_name, up.phone AS patient_phone, up.email AS patient_email
    FROM appointments a
    JOIN patients p ON p.id=a.patient_id
    JOIN users up ON up.id=p.user_id
    WHERE a.doctor_id=? AND a.appointment_date >= ? AND a.status IN ('Pending','Confirmed')
    ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 8");
$stmt->execute([$doctorId, $today]);
$upcoming = $stmt->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>Doctor Dashboard</h1>
    <p>Welcome back, <?php echo e($user['name']); ?>. Here's your appointment overview.</p>
  </div>
  <a class="btn btn-primary" href="<?= BASE_URL ?>/doctor/appointments.php">View All Appointments</a>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon blue"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div></div>
    <div class="stat-value"><?php echo $todayCount; ?></div>
    <div class="stat-label">Today's Appointments</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon amber"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div></div>
    <div class="stat-value"><?php echo $pendingCount; ?></div>
    <div class="stat-label">Pending</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon green"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div></div>
    <div class="stat-value"><?php echo $upcomingCount; ?></div>
    <div class="stat-label">Upcoming</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon blue"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg></div></div>
    <div class="stat-value"><?php echo $completedCount; ?></div>
    <div class="stat-label">Completed</div>
  </div>
</div>

<div class="table-card">
  <div class="table-head">
    <h2>Upcoming Appointments</h2>
    <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/doctor/appointments.php">View all</a>
  </div>
  <?php if (empty($upcoming)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
      <h3>No upcoming appointments</h3>
      <p>New patient bookings will appear here.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>Patient</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($upcoming as $a): ?>
            <tr>
              <td class="td-strong"><?php echo e($a['appointment_uid']); ?></td>
              <td><?php echo e($a['patient_name']); ?><div class="td-muted" style="font-size:0.76rem;"><?php echo e($a['patient_phone']); ?></div></td>
              <td><?php echo e(fmt_date($a['appointment_date'])); ?></td>
              <td><?php echo e(fmt_time($a['appointment_time'])); ?></td>
              <td class="td-muted"><?php echo e($a['reason'] ?: '—'); ?></td>
              <td><?php echo status_badge($a['status']); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
