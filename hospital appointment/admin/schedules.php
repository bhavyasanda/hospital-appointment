<?php
$active = 'schedules';
$page_title = 'Doctor Schedules - CarePoint Admin';
require_once __DIR__ . '/_layout_top.php';

$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$doctors = $pdo->query("SELECT d.id, u.name, dep.name AS department_name FROM doctors d JOIN users u ON u.id=d.user_id JOIN departments dep ON dep.id=d.department_id ORDER BY u.name")->fetchAll();
$selectedDoctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : (int)($doctors[0]['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedDoctorId = (int)($_POST['doctor_id'] ?? 0);
    try {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM doctor_availability WHERE doctor_id=?")->execute([$selectedDoctorId]);
        $ins = $pdo->prepare("INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time, slot_duration, is_active) VALUES (?,?,?,?,?,1)");
        foreach ($days as $day) {
            if (!isset($_POST['day'][$day]['enabled'])) continue;
            $start = sanitize($_POST['day'][$day]['start'] ?? '');
            $end = sanitize($_POST['day'][$day]['end'] ?? '');
            $dur = max(5, min(120, (int)($_POST['day'][$day]['duration'] ?? 30)));
            if (!is_valid_time($start) || !is_valid_time($end)) continue;
            if (strtotime($end) <= strtotime($start)) continue;
            $ins->execute([$selectedDoctorId, $day, $start . (strlen($start)===5?':00':''), $end . (strlen($end)===5?':00':''), $dur]);
        }
        $pdo->commit();
        set_flash('success', 'Doctor schedule updated.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Could not update schedule.');
    }
    redirect('/admin/schedules.php?doctor_id=' . $selectedDoctorId);
}

$avail = [];
if ($selectedDoctorId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM doctor_availability WHERE doctor_id=?");
    $stmt->execute([$selectedDoctorId]);
    foreach ($stmt->fetchAll() as $r) { $avail[$r['day_of_week']] = $r; }
}
?>
<div class="dash-page-head">
  <div>
    <h1>Doctor Schedules</h1>
    <p>Manage doctor availability and appointment slot timings.</p>
  </div>
</div>

<div class="card form-card">
  <form method="get" action="<?= BASE_URL ?>/admin/schedules.php" style="margin-bottom:22px;">
    <label class="field" style="max-width:420px;">
      <span>Select doctor</span>
      <select name="doctor_id" onchange="this.form.submit()">
        <?php foreach ($doctors as $d): ?>
          <option value="<?php echo (int)$d['id']; ?>" <?php echo $selectedDoctorId===(int)$d['id']?'selected':''; ?>><?php echo e($d['name'] . ' (' . $d['department_name'] . ')'); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </form>

  <?php if ($selectedDoctorId > 0): ?>
  <form method="post" action="<?= BASE_URL ?>/admin/schedules.php?doctor_id=<?php echo (int)$selectedDoctorId; ?>">
    <input type="hidden" name="doctor_id" value="<?php echo (int)$selectedDoctorId; ?>">
    <div class="table-wrap">
      <table class="data-table" style="min-width:720px;">
        <thead><tr><th style="width:140px;">Day</th><th style="width:90px;">Available</th><th>Start Time</th><th>End Time</th><th>Slot Duration (min)</th></tr></thead>
        <tbody>
          <?php foreach ($days as $day): $a = $avail[$day] ?? null; $enabled = $a ? true : false; ?>
            <tr>
              <td class="td-strong"><?php echo e($day); ?></td>
              <td><label style="display:inline-flex;align-items:center;gap:8px;font-size:0.86rem;"><input type="checkbox" name="day[<?php echo $day; ?>][enabled]" value="1" <?php echo $enabled ? 'checked' : ''; ?> style="width:18px;height:18px;"><span class="muted">On</span></label></td>
              <td><input type="time" name="day[<?php echo $day; ?>][start]" value="<?php echo e($a ? substr($a['start_time'],0,5) : '09:00'); ?>" style="padding:10px 12px;border:1px solid #cfdceb;border-radius:8px;width:100%;max-width:180px;"></td>
              <td><input type="time" name="day[<?php echo $day; ?>][end]" value="<?php echo e($a ? substr($a['end_time'],0,5) : '17:00'); ?>" style="padding:10px 12px;border:1px solid #cfdceb;border-radius:8px;width:100%;max-width:180px;"></td>
              <td>
                <select name="day[<?php echo $day; ?>][duration]" style="padding:10px 12px;border:1px solid #cfdceb;border-radius:8px;width:100%;max-width:140px;">
                  <?php foreach ([15,20,30,45,60] as $d): ?>
                    <option value="<?php echo $d; ?>" <?php echo ((int)($a['slot_duration'] ?? 30) === $d) ? 'selected' : ''; ?>><?php echo $d; ?> min</option>
                  <?php endforeach; ?>
                </select>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="form-actions">
      <p class="form-note">Uncheck a day to mark the doctor unavailable on that day.</p>
      <button type="submit" class="btn btn-primary">Save Schedule</button>
    </div>
  </form>
  <?php else: ?>
    <div class="empty-state"><p>No doctors found. Add a doctor first.</p></div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
