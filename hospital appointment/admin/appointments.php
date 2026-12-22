<?php
$active = 'appointments';
$page_title = 'Manage Appointments - CarePoint Admin';
require_once __DIR__ . '/_layout_top.php';

$today = (new DateTime('today'))->format('Y-m-d');
$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');
$date = trim($_GET['date'] ?? '');

$where = "WHERE 1=1";
$params = [];
if ($status !== '' && in_array($status, ['Pending','Confirmed','Completed','Cancelled'], true)) {
    $where .= " AND a.status = ?"; $params[] = $status;
}
if ($date !== '' && is_valid_date($date)) {
    $where .= " AND a.appointment_date = ?"; $params[] = $date;
}
if ($q !== '') {
    $where .= " AND (a.appointment_uid LIKE ? OR up.name LIKE ? OR ud.name LIKE ? OR up.phone LIKE ?)";
    $like = "%$q%"; array_push($params, $like, $like, $like, $like);
}

$stmt = $pdo->prepare("SELECT a.*, up.name AS patient_name, up.phone AS patient_phone, up.email AS patient_email,
    ud.name AS doctor_name, d.specialization, dep.name AS department_name
    FROM appointments a
    JOIN patients p ON p.id=a.patient_id
    JOIN users up ON up.id=p.user_id
    JOIN doctors d ON d.id=a.doctor_id
    JOIN users ud ON ud.id=d.user_id
    JOIN departments dep ON dep.id=a.department_id
    $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$stmt->execute($params);
$appointments = $stmt->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>Manage Appointments</h1>
    <p>View and manage all patient appointments.</p>
  </div>
</div>

<form class="filter-bar" method="get" action="<?= BASE_URL ?>/admin/appointments.php">
  <label class="field grow">
    <span>Search</span>
    <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Appointment ID, patient, doctor, phone...">
  </label>
  <label class="field">
    <span>Status</span>
    <select name="status">
      <option value="">All statuses</option>
      <?php foreach (['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
        <option value="<?php echo $s; ?>" <?php echo $status===$s?'selected':''; ?>><?php echo $s; ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="field">
    <span>Date</span>
    <input type="date" name="date" value="<?php echo e($date); ?>">
  </label>
  <div class="field" style="flex:0 0 auto; min-width:auto;">
    <span>&nbsp;</span>
    <button type="submit" class="btn btn-primary">Filter</button>
  </div>
</form>

<div class="table-card">
  <div class="table-head">
    <h2>All Appointments</h2>
    <span class="muted" style="font-size:0.84rem;"><?php echo count($appointments); ?> record(s)</span>
  </div>
  <?php if (empty($appointments)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
      <h3>No appointments found</h3>
      <p>Try adjusting your filters.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table" style="min-width:980px;">
        <thead>
          <tr>
            <th>ID</th>
            <th>Patient</th>
            <th>Doctor</th>
            <th>Department</th>
            <th>Date</th>
            <th>Time</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($appointments as $a): ?>
            <tr>
              <td class="td-strong"><?php echo e($a['appointment_uid']); ?></td>
              <td>
                <?php echo e($a['patient_name']); ?>
                <div class="td-muted" style="font-size:0.74rem;"><?php echo e($a['patient_phone'] ?: $a['patient_email']); ?></div>
              </td>
              <td><?php echo e($a['doctor_name']); ?><div class="td-muted" style="font-size:0.74rem;"><?php echo e($a['specialization']); ?></div></td>
              <td><?php echo e($a['department_name']); ?></td>
              <td><?php echo e(fmt_date($a['appointment_date'])); ?></td>
              <td><?php echo e(fmt_time($a['appointment_time'])); ?></td>
              <td><?php echo status_badge($a['status']); ?></td>
              <td>
                <form method="post" action="<?= BASE_URL ?>/actions/update_appointment_status.php" class="action-row">
                  <input type="hidden" name="appointment_id" value="<?php echo (int)$a['id']; ?>">
                  <input type="hidden" name="redirect" value="/admin/appointments.php?<?php echo e(http_build_query(['status'=>$status,'q'=>$q,'date'=>$date])); ?>">
                  <select name="status" style="padding:8px 10px; border:1px solid #cfdceb; border-radius:8px; font-size:0.8rem; background:#fff;">
                    <?php foreach (['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
                      <option value="<?php echo $s; ?>" <?php echo $a['status']===$s?'selected':''; ?>><?php echo $s; ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-primary btn-sm">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
