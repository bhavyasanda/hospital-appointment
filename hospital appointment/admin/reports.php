<?php
$active = 'reports';
$page_title = 'Reports - CarePoint Admin';
require_once __DIR__ . '/_layout_top.php';

$from = sanitize($_GET['from'] ?? date('Y-m-01'));
$to = sanitize($_GET['to'] ?? date('Y-m-d'));
if (!is_valid_date($from)) $from = date('Y-m-01');
if (!is_valid_date($to)) $to = date('Y-m-d');
$status = $_GET['status'] ?? '';
$doctorId = (int)($_GET['doctor_id'] ?? 0);

$doctors = $pdo->query("SELECT d.id, u.name FROM doctors d JOIN users u ON u.id=d.user_id ORDER BY u.name")->fetchAll();

$where = "WHERE a.appointment_date BETWEEN ? AND ?";
$params = [$from, $to];
if ($status !== '' && in_array($status, ['Pending','Confirmed','Completed','Cancelled'], true)) { $where .= " AND a.status=?"; $params[] = $status; }
if ($doctorId > 0) { $where .= " AND a.doctor_id=?"; $params[] = $doctorId; }

$stmt = $pdo->prepare("SELECT a.appointment_uid, a.appointment_date, a.appointment_time, a.status, a.reason,
    up.name AS patient_name, up.phone AS patient_phone, ud.name AS doctor_name, dep.name AS department_name
    FROM appointments a
    JOIN patients p ON p.id=a.patient_id JOIN users up ON up.id=p.user_id
    JOIN doctors d ON d.id=a.doctor_id JOIN users ud ON ud.id=d.user_id
    JOIN departments dep ON dep.id=a.department_id
    $where ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$counts = ['Pending'=>0,'Confirmed'=>0,'Completed'=>0,'Cancelled'=>0];
foreach ($rows as $r) { if (isset($counts[$r['status']])) $counts[$r['status']]++; }
?>
<div class="dash-page-head">
  <div>
    <h1>Appointment Reports</h1>
    <p>Generate and review appointment reports by date range, status, and doctor.</p>
  </div>
  <button class="btn btn-outline" onclick="window.print()">Print Report</button>
</div>

<form class="filter-bar" method="get" action="<?= BASE_URL ?>/admin/reports.php">
  <label class="field"><span>From</span><input type="date" name="from" value="<?php echo e($from); ?>"></label>
  <label class="field"><span>To</span><input type="date" name="to" value="<?php echo e($to); ?>"></label>
  <label class="field"><span>Status</span>
    <select name="status">
      <option value="">All statuses</option>
      <?php foreach (['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
        <option value="<?php echo $s; ?>" <?php echo $status===$s?'selected':''; ?>><?php echo $s; ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="field"><span>Doctor</span>
    <select name="doctor_id">
      <option value="0">All doctors</option>
      <?php foreach ($doctors as $d): ?>
        <option value="<?php echo (int)$d['id']; ?>" <?php echo $doctorId===(int)$d['id']?'selected':''; ?>><?php echo e($d['name']); ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <div class="field" style="flex:0 0 auto; min-width:auto;"><span>&nbsp;</span><button type="submit" class="btn btn-primary">Generate</button></div>
</form>

<div class="stats-grid" style="margin-bottom:24px;">
  <div class="stat-card"><div class="stat-value"><?php echo count($rows); ?></div><div class="stat-label">Total (Filtered)</div></div>
  <div class="stat-card"><div class="stat-value" style="color:#b07a10;"><?php echo $counts['Pending']; ?></div><div class="stat-label">Pending</div></div>
  <div class="stat-card"><div class="stat-value" style="color:#1a7a55;"><?php echo $counts['Completed']; ?></div><div class="stat-label">Completed</div></div>
  <div class="stat-card"><div class="stat-value" style="color:#c44a4a;"><?php echo $counts['Cancelled']; ?></div><div class="stat-label">Cancelled</div></div>
</div>

<div class="table-card">
  <div class="table-head">
    <h2>Report Results</h2>
    <span class="muted" style="font-size:0.84rem;"><?php echo e(fmt_date($from)); ?> to <?php echo e(fmt_date($to)); ?></span>
  </div>
  <div class="table-wrap">
    <table class="data-table" style="min-width:900px;">
      <thead><tr><th>ID</th><th>Date</th><th>Time</th><th>Patient</th><th>Doctor</th><th>Department</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="td-strong"><?php echo e($r['appointment_uid']); ?></td>
            <td><?php echo e(fmt_date($r['appointment_date'])); ?></td>
            <td><?php echo e(fmt_time($r['appointment_time'])); ?></td>
            <td><?php echo e($r['patient_name']); ?><div class="td-muted" style="font-size:0.74rem;"><?php echo e($r['patient_phone'] ?: ''); ?></div></td>
            <td><?php echo e($r['doctor_name']); ?></td>
            <td><?php echo e($r['department_name']); ?></td>
            <td><?php echo status_badge($r['status']); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?><tr><td colspan="7" class="table-empty">No appointments found for the selected filters.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
