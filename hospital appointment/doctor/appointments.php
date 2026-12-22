<?php
$active = 'appointments';
$page_title = 'My Appointments - Doctor - CarePoint';
require_once __DIR__ . '/_layout_top.php';

$today = (new DateTime('today'))->format('Y-m-d');
$filter = $_GET['filter'] ?? 'upcoming';
$where = "WHERE a.doctor_id = ?";
$params = [$doctorId];
if ($filter === 'upcoming') {
    $where .= " AND a.appointment_date >= ? AND a.status IN ('Pending','Confirmed')";
    $params[] = $today;
} elseif ($filter === 'today') {
    $where .= " AND a.appointment_date = ?";
    $params[] = $today;
} elseif ($filter === 'completed') {
    $where .= " AND a.status = 'Completed'";
} elseif ($filter === 'cancelled') {
    $where .= " AND a.status = 'Cancelled'";
} // all = no extra filter

$stmt = $pdo->prepare("SELECT a.*, up.name AS patient_name, up.phone AS patient_phone, up.email AS patient_email, dep.name AS department_name
    FROM appointments a
    JOIN patients p ON p.id=a.patient_id
    JOIN users up ON up.id=p.user_id
    JOIN departments dep ON dep.id=a.department_id
    $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$stmt->execute($params);
$appointments = $stmt->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>Appointments</h1>
    <p>View and manage patient appointment bookings.</p>
  </div>
</div>

<div class="filter-bar" style="margin-bottom:20px;">
  <a class="btn <?php echo $filter==='upcoming'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/doctor/appointments.php?filter=upcoming">Upcoming</a>
  <a class="btn <?php echo $filter==='today'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/doctor/appointments.php?filter=today">Today</a>
  <a class="btn <?php echo $filter==='all'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/doctor/appointments.php?filter=all">All</a>
  <a class="btn <?php echo $filter==='completed'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/doctor/appointments.php?filter=completed">Completed</a>
  <a class="btn <?php echo $filter==='cancelled'?'btn-primary':'btn-light'; ?> btn-sm" href="<?= BASE_URL ?>/doctor/appointments.php?filter=cancelled">Cancelled</a>
</div>

<div class="table-card">
  <div class="table-head">
    <h2>Patient Appointments</h2>
    <span class="muted" style="font-size:0.84rem;"><?php echo count($appointments); ?> record(s)</span>
  </div>
  <?php if (empty($appointments)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
      <h3>No appointments found</h3>
      <p>No appointments match this filter.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Patient</th>
            <th>Contact</th>
            <th>Date</th>
            <th>Time</th>
            <th>Reason</th>
            <th>Status</th>
            <th>Update</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($appointments as $a): ?>
            <tr>
              <td class="td-strong"><?php echo e($a['appointment_uid']); ?></td>
              <td><?php echo e($a['patient_name']); ?></td>
              <td>
                <div style="font-size:0.82rem;"><?php echo e($a['patient_phone'] ?: '—'); ?></div>
                <div class="td-muted" style="font-size:0.74rem;"><?php echo e($a['patient_email']); ?></div>
              </td>
              <td><?php echo e(fmt_date($a['appointment_date'])); ?></td>
              <td><?php echo e(fmt_time($a['appointment_time'])); ?></td>
              <td class="td-muted" style="max-width:200px;"><?php echo e($a['reason'] ?: '—'); ?></td>
              <td><?php echo status_badge($a['status']); ?></td>
              <td>
                <?php if (!in_array($a['status'], ['Cancelled','Completed'], true)): ?>
                  <form method="post" action="<?= BASE_URL ?>/actions/update_appointment_status.php" class="action-row">
                    <input type="hidden" name="appointment_id" value="<?php echo (int)$a['id']; ?>">
                    <input type="hidden" name="redirect" value="/doctor/appointments.php?filter=<?php echo e($filter); ?>">
                    <select name="status" style="padding:8px 10px; border:1px solid #cfdceb; border-radius:8px; font-size:0.8rem; background:#fff;">
                      <option value="Pending" <?php echo $a['status']==='Pending'?'selected':''; ?>>Pending</option>
                      <option value="Confirmed" <?php echo $a['status']==='Confirmed'?'selected':''; ?>>Confirmed</option>
                      <option value="Completed" <?php echo $a['status']==='Completed'?'selected':''; ?>>Completed</option>
                      <option value="Cancelled" <?php echo $a['status']==='Cancelled'?'selected':''; ?>>Cancelled</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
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
