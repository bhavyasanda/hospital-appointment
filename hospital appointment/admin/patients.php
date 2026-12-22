<?php
$active = 'patients';
$page_title = 'Patients - CarePoint Admin';
require_once __DIR__ . '/_layout_top.php';

$q = trim($_GET['q'] ?? '');
$sql = "SELECT p.id, u.name, u.email, u.phone, u.created_at, p.gender, p.address,
    (SELECT COUNT(*) FROM appointments a WHERE a.patient_id=p.id) AS appt_count
    FROM patients p JOIN users u ON u.id=p.user_id";
$params = [];
if ($q !== '') {
    $sql .= " WHERE u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?";
    $like = "%$q%"; $params = [$like,$like,$like];
}
$sql .= " ORDER BY u.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>Patients</h1>
    <p>View registered patient details and appointment counts.</p>
  </div>
</div>

<form class="filter-bar" method="get" action="<?= BASE_URL ?>/admin/patients.php">
  <label class="field grow">
    <span>Search patients</span>
    <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Search by name, email, or phone...">
  </label>
  <div class="field" style="flex:0 0 auto; min-width:auto;">
    <span>&nbsp;</span>
    <button type="submit" class="btn btn-primary">Search</button>
  </div>
</form>

<div class="table-card">
  <div class="table-head">
    <h2>Registered Patients</h2>
    <span class="muted" style="font-size:0.84rem;"><?php echo count($patients); ?> patient(s)</span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Gender</th><th>Appointments</th><th>Registered</th></tr></thead>
      <tbody>
        <?php foreach ($patients as $p): ?>
          <tr>
            <td class="td-strong"><?php echo e($p['name']); ?></td>
            <td class="td-muted"><?php echo e($p['email']); ?></td>
            <td><?php echo e($p['phone'] ?: '—'); ?></td>
            <td><?php echo e($p['gender'] ?: '—'); ?></td>
            <td><?php echo (int)$p['appt_count']; ?></td>
            <td class="td-muted"><?php echo e(fmt_date(date('Y-m-d', strtotime($p['created_at'])))); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($patients)): ?><tr><td colspan="6" class="table-empty">No patients found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
