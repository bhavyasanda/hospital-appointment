<?php
$active = 'dashboard';
$page_title = 'My Dashboard - CarePoint Hospital';
require_once __DIR__ . '/_layout_top.php';

$today = (new DateTime('today'))->format('Y-m-d');
$upcomingCount = (int)$pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id=? AND appointment_date >= ? AND status IN ('Pending','Confirmed')")->execute([$patientId, $today]) ? 0 : 0;
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id=? AND appointment_date >= ? AND status IN ('Pending','Confirmed')");
$stmt->execute([$patientId, $today]);
$upcomingCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id=?");
$stmt->execute([$patientId]);
$totalCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id=? AND status='Completed'");
$stmt->execute([$patientId]);
$completedCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id=? AND status='Cancelled'");
$stmt->execute([$patientId]);
$cancelledCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT a.*, udoc.name AS doctor_name, d.specialization, dep.name AS department_name
    FROM appointments a
    JOIN doctors d ON d.id=a.doctor_id
    JOIN users udoc ON udoc.id=d.user_id
    JOIN departments dep ON dep.id=a.department_id
    WHERE a.patient_id=? AND a.appointment_date >= ? AND a.status IN ('Pending','Confirmed')
    ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 5");
$stmt->execute([$patientId, $today]);
$upcoming = $stmt->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>Welcome, <?php echo e(explode(' ', $user['name'])[0]); ?></h1>
    <p>Manage your appointments and personal information from your dashboard.</p>
  </div>
  <a class="btn btn-primary" href="<?= BASE_URL ?>/book_appointment.php">Book Appointment</a>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon blue"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div></div>
    <div class="stat-value"><?php echo $upcomingCount; ?></div>
    <div class="stat-label">Upcoming Appointments</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon green"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg></div></div>
    <div class="stat-value"><?php echo $completedCount; ?></div>
    <div class="stat-label">Completed Visits</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon amber"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg></div></div>
    <div class="stat-value"><?php echo $totalCount; ?></div>
    <div class="stat-label">Total Appointments</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon red"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6M9 9l6 6"/></svg></div></div>
    <div class="stat-value"><?php echo $cancelledCount; ?></div>
    <div class="stat-label">Cancelled</div>
  </div>
</div>

<div class="table-card">
  <div class="table-head">
    <h2>Upcoming Appointments</h2>
    <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/patient/appointments.php">View all</a>
  </div>
  <?php if (empty($upcoming)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
      <h3>No upcoming appointments</h3>
      <p>You don't have any scheduled appointments. Book one with a specialist today.</p>
      <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/book_appointment.php">Book Appointment</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Appointment ID</th><th>Doctor</th><th>Department</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($upcoming as $a): ?>
            <tr>
              <td class="td-strong"><?php echo e($a['appointment_uid']); ?></td>
              <td><?php echo e($a['doctor_name']); ?><div class="td-muted" style="font-size:0.76rem;"><?php echo e($a['specialization']); ?></div></td>
              <td><?php echo e($a['department_name']); ?></td>
              <td><?php echo e(fmt_date($a['appointment_date'])); ?></td>
              <td><?php echo e(fmt_time($a['appointment_time'])); ?></td>
              <td><?php echo status_badge($a['status']); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
