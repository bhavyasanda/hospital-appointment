<?php
$active = 'appointments';
$page_title = 'My Appointments - CarePoint Hospital';
require_once __DIR__ . '/_layout_top.php';

$today = (new DateTime('today'))->format('Y-m-d');
$filter = $_GET['filter'] ?? 'all';
$where = "WHERE a.patient_id = ?";
$params = [$patientId];
if ($filter === 'upcoming') {
    $where .= " AND a.appointment_date >= ? AND a.status IN ('Pending','Confirmed')";
    $params[] = $today;
} elseif ($filter === 'past') {
    $where .= " AND (a.appointment_date < ? OR a.status IN ('Completed','Cancelled'))";
    $params[] = $today;
} elseif ($filter === 'cancelled') {
    $where .= " AND a.status = 'Cancelled'";
}

$stmt = $pdo->prepare("SELECT a.*, udoc.name AS doctor_name, d.specialization, dep.name AS department_name
    FROM appointments a
    JOIN doctors d ON d.id=a.doctor_id
    JOIN users udoc ON udoc.id=d.user_id
    JOIN departments dep ON dep.id=a.department_id
    $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$stmt->execute($params);
$appointments = $stmt->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>My Appointments</h1>
    <p>View and manage your appointment bookings.</p>
  </div>
  <a class="btn btn-primary" href="<?= BASE_URL ?>/book_appointment.php">Book New Appointment</a>
</div>

<div class="filter-bar" style="margin-bottom:20px;">
  <a class="btn <?php echo $filter==='all'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/patient/appointments.php?filter=all">All</a>
  <a class="btn <?php echo $filter==='upcoming'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/patient/appointments.php?filter=upcoming">Upcoming</a>
  <a class="btn <?php echo $filter==='past'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/patient/appointments.php?filter=past">Past / Completed</a>
  <a class="btn <?php echo $filter==='cancelled'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/patient/appointments.php?filter=cancelled">Cancelled</a>
</div>

<div class="table-card">
  <div class="table-head">
    <h2>Appointment History</h2>
    <span class="muted" style="font-size:0.84rem;"><?php echo count($appointments); ?> record(s)</span>
  </div>
  <?php if (empty($appointments)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
      <h3>No appointments found</h3>
      <p>There are no appointments in this view.</p>
      <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/book_appointment.php">Book Appointment</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Appointment ID</th>
            <th>Doctor</th>
            <th>Department</th>
            <th>Date</th>
            <th>Time</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($appointments as $a): 
            $canCancel = in_array($a['status'], ['Pending','Confirmed'], true) && $a['appointment_date'] >= $today;
          ?>
            <tr>
              <td class="td-strong"><?php echo e($a['appointment_uid']); ?></td>
              <td>
                <?php echo e($a['doctor_name']); ?>
                <div class="td-muted" style="font-size:0.76rem;"><?php echo e($a['specialization']); ?></div>
              </td>
              <td><?php echo e($a['department_name']); ?></td>
              <td><?php echo e(fmt_date($a['appointment_date'])); ?></td>
              <td><?php echo e(fmt_time($a['appointment_time'])); ?></td>
              <td><?php echo status_badge($a['status']); ?></td>
              <td>
                <?php if ($canCancel): ?>
                  <form method="post" action="<?= BASE_URL ?>/actions/cancel_appointment.php" class="inline-form" onsubmit="return confirm('Cancel this appointment?');">
                    <input type="hidden" name="appointment_id" value="<?php echo (int)$a['id']; ?>">
                    <input type="hidden" name="redirect" value="/patient/appointments.php?filter=<?php echo e($filter); ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                  </form>
                <?php else: ?>
                  <span class="td-muted" style="font-size:0.8rem;">&mdash;</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
