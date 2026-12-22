<?php
$active = 'dashboard';
$page_title = 'Admin Dashboard - CarePoint Hospital';
require_once __DIR__ . '/_layout_top.php';

$totalDoctors = (int)$pdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
$totalPatients = (int)$pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
$totalAppointments = (int)$pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$today = (new DateTime('today'))->format('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date=?");
$stmt->execute([$today]);
$todayAppointments = (int)$stmt->fetchColumn();

$recent = $pdo->query("SELECT a.appointment_uid, a.appointment_date, a.appointment_time, a.status,
    up.name AS patient_name, ud.name AS doctor_name, dep.name AS department_name
    FROM appointments a
    JOIN patients p ON p.id=a.patient_id
    JOIN users up ON up.id=p.user_id
    JOIN doctors d ON d.id=a.doctor_id
    JOIN users ud ON ud.id=d.user_id
    JOIN departments dep ON dep.id=a.department_id
    ORDER BY a.created_at DESC LIMIT 8")->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>Admin Dashboard</h1>
    <p>Overview of hospital activity and quick access to management tools.</p>
  </div>
  <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/appointments.php">Manage Appointments</a>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon blue"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div></div>
    <div class="stat-value"><?php echo $totalDoctors; ?></div>
    <div class="stat-label">Total Doctors</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon green"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg></div></div>
    <div class="stat-value"><?php echo $totalPatients; ?></div>
    <div class="stat-label">Registered Patients</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon amber"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div></div>
    <div class="stat-value"><?php echo $totalAppointments; ?></div>
    <div class="stat-label">Total Appointments</div>
  </div>
  <div class="stat-card">
    <div class="stat-top"><div class="stat-icon blue"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div></div>
    <div class="stat-value"><?php echo $todayAppointments; ?></div>
    <div class="stat-label">Today's Appointments</div>
  </div>
</div>

<div class="table-card">
  <div class="table-head">
    <h2>Recent Appointments</h2>
    <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/admin/appointments.php">View all</a>
  </div>
  <?php if (empty($recent)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
      <h3>No appointments yet</h3>
      <p>Appointments booked by patients will appear here.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>Patient</th><th>Doctor</th><th>Department</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recent as $a): ?>
            <tr>
              <td class="td-strong"><?php echo e($a['appointment_uid']); ?></td>
              <td><?php echo e($a['patient_name']); ?></td>
              <td><?php echo e($a['doctor_name']); ?></td>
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
