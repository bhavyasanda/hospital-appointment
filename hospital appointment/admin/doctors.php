<?php
$active = 'doctors';
$page_title = 'Manage Doctors - CarePoint Admin';
require_once __DIR__ . '/_layout_top.php';

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editDoctor = null;
if ($editId > 0) {
    $s = $pdo->prepare("SELECT d.*, u.name, u.email, u.phone AS user_phone FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.id=?");
    $s->execute([$editId]);
    $editDoctor = $s->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create' || $action === 'update') {
            $doctorId = (int)($_POST['doctor_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim(strtolower($_POST['email'] ?? ''));
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            $departmentId = (int)($_POST['department_id'] ?? 0);
            $specialization = trim($_POST['specialization'] ?? '');
            $qualification = trim($_POST['qualification'] ?? '');
            $experience = max(0, (int)($_POST['experience_years'] ?? 0));
            $fee = (float)($_POST['consultation_fee'] ?? 0);
            $bio = trim($_POST['bio'] ?? '');
            $image = trim($_POST['image'] ?? 'default-doctor.svg');
            $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $departmentId <= 0 || $specialization === '') {
                set_flash('error', 'Please fill in all required fields (name, valid email, department, specialization).');
                redirect('/admin/doctors.php' . ($doctorId ? '?edit='.$doctorId : ''));
            }

            if ($action === 'create') {
                if (strlen($password) < 6) { set_flash('error', 'Password must be at least 6 characters.'); redirect('/admin/doctors.php'); }
                $exists = $pdo->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
                $exists->execute([$email]);
                if ($exists->fetch()) { set_flash('error', 'A user with this email already exists.'); redirect('/admin/doctors.php'); }
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO users (role,name,email,phone,password) VALUES ('doctor',?,?,?,?)")
                    ->execute([$name,$email,$phone,password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO doctors (user_id,department_id,specialization,qualification,experience_years,consultation_fee,bio,image,phone,status) VALUES (?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$userId,$departmentId,$specialization,$qualification,$experience,$fee,$bio,$image,$phone,$status]);
                $pdo->commit();
                set_flash('success', 'Doctor added successfully.');
                redirect('/admin/doctors.php');
            } else {
                $s = $pdo->prepare("SELECT user_id FROM doctors WHERE id=?");
                $s->execute([$doctorId]);
                $uid = (int)$s->fetchColumn();
                if (!$uid) { set_flash('error', 'Doctor not found.'); redirect('/admin/doctors.php'); }
                $exists = $pdo->prepare("SELECT id FROM users WHERE email=? AND id<>? LIMIT 1");
                $exists->execute([$email,$uid]);
                if ($exists->fetch()) { set_flash('error', 'Another user already uses this email.'); redirect('/admin/doctors.php?edit='.$doctorId); }
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?")->execute([$name,$email,$phone,$uid]);
                if ($password !== '') {
                    if (strlen($password) < 6) { $pdo->rollBack(); set_flash('error', 'Password must be at least 6 characters.'); redirect('/admin/doctors.php?edit='.$doctorId); }
                    $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($password, PASSWORD_DEFAULT), $uid]);
                }
                $pdo->prepare("UPDATE doctors SET department_id=?, specialization=?, qualification=?, experience_years=?, consultation_fee=?, bio=?, image=?, phone=?, status=? WHERE id=?")
                    ->execute([$departmentId,$specialization,$qualification,$experience,$fee,$bio,$image,$phone,$status,$doctorId]);
                $pdo->commit();
                set_flash('success', 'Doctor updated successfully.');
                redirect('/admin/doctors.php');
            }
        } elseif ($action === 'delete') {
            $doctorId = (int)($_POST['doctor_id'] ?? 0);
            $s = $pdo->prepare("SELECT user_id FROM doctors WHERE id=?");
            $s->execute([$doctorId]);
            $uid = (int)$s->fetchColumn();
            if ($uid) {
                // deleting user cascades to doctor (FK ON DELETE CASCADE)
                $pdo->prepare("DELETE FROM users WHERE id=? AND role='doctor'")->execute([$uid]);
                set_flash('success', 'Doctor deleted.');
            } else {
                set_flash('error', 'Doctor not found.');
            }
            redirect('/admin/doctors.php');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            set_flash('error', 'Cannot delete/update due to related records (appointments). You can set the doctor as inactive instead.');
        } else {
            set_flash('error', 'Action failed. Please try again.');
        }
        redirect('/admin/doctors.php' . (!empty($doctorId) ? '?edit='.$doctorId : ''));
    }
}

$doctors = $pdo->query("SELECT d.*, u.name, u.email, u.phone AS user_phone, dep.name AS department_name
    FROM doctors d JOIN users u ON u.id=d.user_id JOIN departments dep ON dep.id=d.department_id
    ORDER BY d.id DESC")->fetchAll();
?>
<div class="dash-page-head">
  <div>
    <h1>Manage Doctors</h1>
    <p>Add, edit, or remove doctor profiles and login accounts.</p>
  </div>
</div>

<div class="card form-card mb-24">
  <h2 style="font-family:'Fraunces',Georgia,serif;font-size:1.4rem;color:var(--blue-900);margin-bottom:6px;"><?php echo $editDoctor ? 'Edit Doctor' : 'Add New Doctor'; ?></h2>
  <p class="muted" style="margin-bottom:22px;font-size:0.9rem;"><?php echo $editDoctor ? 'Update doctor details and account information.' : 'Create a doctor account and profile.'; ?></p>
  <form method="post" action="<?= BASE_URL ?>/admin/doctors.php<?php echo $editDoctor ? '?edit='.(int)$editDoctor['id'] : ''; ?>">
    <input type="hidden" name="action" value="<?php echo $editDoctor ? 'update' : 'create'; ?>">
    <?php if ($editDoctor): ?><input type="hidden" name="doctor_id" value="<?php echo (int)$editDoctor['id']; ?>"><?php endif; ?>
    <div class="field-row">
      <label class="field"><span>Full name <b class="req">*</b></span><input type="text" name="name" required value="<?php echo e($editDoctor['name'] ?? ''); ?>"></label>
      <label class="field"><span>Email <b class="req">*</b></span><input type="email" name="email" required value="<?php echo e($editDoctor['email'] ?? ''); ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Phone</span><input type="tel" name="phone" value="<?php echo e($editDoctor['user_phone'] ?? ''); ?>"></label>
      <label class="field"><span>Password <?php echo $editDoctor ? '(leave blank to keep)' : '<b class="req">*</b>'; ?></span><input type="password" name="password" <?php echo $editDoctor ? '' : 'required'; ?> placeholder="<?php echo $editDoctor ? 'Leave blank to keep current' : 'Min 6 characters'; ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Department <b class="req">*</b></span>
        <select name="department_id" required>
          <option value="">Select department</option>
          <?php foreach ($departments as $dep): ?>
            <option value="<?php echo (int)$dep['id']; ?>" <?php echo (($editDoctor['department_id'] ?? 0) == $dep['id']) ? 'selected' : ''; ?>><?php echo e($dep['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>Specialization <b class="req">*</b></span><input type="text" name="specialization" required value="<?php echo e($editDoctor['specialization'] ?? ''); ?>" placeholder="e.g. Cardiologist"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Qualification</span><input type="text" name="qualification" value="<?php echo e($editDoctor['qualification'] ?? ''); ?>" placeholder="e.g. MBBS, MD"></label>
      <label class="field"><span>Experience (years)</span><input type="number" name="experience_years" min="0" value="<?php echo e((string)($editDoctor['experience_years'] ?? 0)); ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Consultation Fee</span><input type="number" step="0.01" min="0" name="consultation_fee" value="<?php echo e((string)($editDoctor['consultation_fee'] ?? '0.00')); ?>"></label>
      <label class="field"><span>Status</span>
        <select name="status">
          <option value="active" <?php echo (($editDoctor['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
          <option value="inactive" <?php echo (($editDoctor['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
        </select>
      </label>
    </div>
    <div class="field-row">
      <label class="field"><span>Profile image filename</span><input type="text" name="image" value="<?php echo e($editDoctor['image'] ?? 'default-doctor.svg'); ?>" placeholder="default-doctor.svg"></label>
      <label class="field"><span>Bio</span><input type="text" name="bio" value="<?php echo e($editDoctor['bio'] ?? ''); ?>" placeholder="Short doctor bio"></label>
    </div>
    <div class="form-actions" style="margin-top:10px;">
      <?php if ($editDoctor): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/doctors.php">Cancel edit</a><?php else: ?><span></span><?php endif; ?>
      <button type="submit" class="btn btn-primary"><?php echo $editDoctor ? 'Update Doctor' : 'Add Doctor'; ?></button>
    </div>
  </form>
</div>

<div class="table-card">
  <div class="table-head">
    <h2>All Doctors</h2>
    <span class="muted" style="font-size:0.84rem;"><?php echo count($doctors); ?> doctor(s)</span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Name</th><th>Department</th><th>Specialization</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($doctors as $d): ?>
          <tr>
            <td class="td-strong"><?php echo e($d['name']); ?></td>
            <td><?php echo e($d['department_name']); ?></td>
            <td><?php echo e($d['specialization']); ?></td>
            <td class="td-muted"><?php echo e($d['email']); ?></td>
            <td><span class="badge <?php echo $d['status']==='active'?'badge-active':'badge-inactive'; ?>"><?php echo e(ucfirst($d['status'])); ?></span></td>
            <td>
              <div class="action-row">
                <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/admin/doctors.php?edit=<?php echo (int)$d['id']; ?>">Edit</a>
                <form method="post" action="<?= BASE_URL ?>/admin/doctors.php" class="inline-form" onsubmit="return confirm('Delete this doctor? This will also remove their login account.');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="doctor_id" value="<?php echo (int)$d['id']; ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($doctors)): ?><tr><td colspan="6" class="table-empty">No doctors found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
