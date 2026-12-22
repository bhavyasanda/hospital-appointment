<?php
$active = 'schedule';
$page_title = 'My Schedule - CarePoint Hospital';
require_once __DIR__ . '/_layout_top.php';

$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        $del = $pdo->prepare("DELETE FROM doctor_availability WHERE doctor_id=?");
        $del->execute([$doctorId]);
        $ins = $pdo->prepare("INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time, slot_duration, is_active) VALUES (?,?,?,?,?,1)");
        foreach ($days as $day) {
            if (!isset($_POST['day'][$day]['enabled'])) continue;
            $start = sanitize($_POST['day'][$day]['start'] ?? '');
            $end = sanitize($_POST['day'][$day]['end'] ?? '');
            $dur = max(5, min(120, (int)($_POST['day'][$day]['duration'] ?? 30)));
            if (!is_valid_time($start) || !is_valid_time($end)) continue;
            if (strtotime($end) <= strtotime($start)) continue;
            $ins->execute([$doctorId, $day, $start . (strlen($start)===5?':00':''), $end . (strlen($end)===5?':00':''), $dur]);
        }
        $pdo->commit();
        set_flash('success', 'Schedule updated successfully.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Could not update schedule.');
    }
    redirect('/doctor/schedule.php');
}

$stmt = $pdo->prepare("SELECT * FROM doctor_availability WHERE doctor_id=?");
$stmt->execute([$doctorId]);
$rows = $stmt->fetchAll();
$avail = [];
foreach ($rows as $r) { $avail[$r['day_of_week']] = $r; }
?>
<div class="dash-page-head">
  <div>
    <h1>My Schedule</h1>
    <p>Set your available days and time slots. Patients can only book during these times.</p>
  </div>
</div>

<div class="card form-card">
  <form method="post" action="<?= BASE_URL ?>/doctor/schedule.php">
    <div class="table-wrap">
      <table class="data-table" style="min-width:720px;">
        <thead>
          <tr>
            <th style="width:140px;">Day</th>
            <th style="width:90px;">Available</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Slot Duration (min)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($days as $day): $a = $avail[$day] ?? null; $enabled = $a ? true : false; ?>
            <tr>
              <td class="td-strong"><?php echo e($day); ?></td>
              <td>
                <label style="display:inline-flex;align-items:center;gap:8px;font-size:0.86rem;">
                  <input type="checkbox" name="day[<?php echo $day; ?>][enabled]" value="1" <?php echo $enabled ? 'checked' : ''; ?> style="width:18px;height:18px;">
                  <span class="muted">On</span>
                </label>
              </td>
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
      <p class="form-note">Uncheck a day to mark yourself unavailable. Changes affect future booking availability.</p>
      <button type="submit" class="btn btn-primary">Save Schedule</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
