<?php
$active = 'profile';
$page_title = 'My Profile - Doctor - CarePoint';
require_once __DIR__ . '/_layout_top.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $experience = max(0, (int)($_POST['experience_years'] ?? 0));
    $fee = (float)($_POST['consultation_fee'] ?? 0);
    $bio = trim($_POST['bio'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $errors = [];
    if (strlen($name) < 2) $errors[] = 'Name is required.';
    if ($password !== '') {
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    }
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $user['id']]);
            if ($password !== '') $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            $pdo->prepare("UPDATE doctors SET qualification=?, experience_years=?, consultation_fee=?, bio=?, phone=? WHERE id=?")
                ->execute([$qualification, $experience, $fee, $bio, $phone, $doctorId]);
            $pdo->commit();
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['phone'] = $phone;
            set_flash('success', 'Profile updated successfully.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('error', 'Could not update profile.');
        }
    } else {
        set_flash('error', implode(' ', $errors));
    }
    redirect('/doctor/profile.php');
}
?>
<div class="dash-page-head">
  <div>
    <h1>My Profile</h1>
    <p>Update your professional details and account information.</p>
  </div>
</div>

<div class="card form-card" style="max-width:860px;">
  <form method="post" action="<?= BASE_URL ?>/doctor/profile.php">
    <div class="form-block">
      <h3 class="block-title"><span class="step-num">1</span> Professional Information</h3>
      <div class="field-row">
        <label class="field"><span>Full name <b class="req">*</b></span><input type="text" name="name" required value="<?php echo e($doctor['name']); ?>"></label>
        <label class="field"><span>Email</span><input type="email" value="<?php echo e($doctor['email']); ?>" disabled><small class="field-hint">Email is managed by admin.</small></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Phone</span><input type="tel" name="phone" value="<?php echo e($doctor['phone'] ?? ''); ?>"></label>
        <label class="field"><span>Department</span><input type="text" value="<?php echo e($doctor['department_name']); ?>" disabled></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Specialization</span><input type="text" value="<?php echo e($doctor['specialization']); ?>" disabled><small class="field-hint">Contact admin to change specialization.</small></label>
        <label class="field"><span>Qualification</span><input type="text" name="qualification" value="<?php echo e($doctor['qualification'] ?? ''); ?>"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Experience (years)</span><input type="number" min="0" name="experience_years" value="<?php echo e((string)($doctor['experience_years'] ?? 0)); ?>"></label>
        <label class="field"><span>Consultation Fee</span><input type="number" min="0" step="0.01" name="consultation_fee" value="<?php echo e((string)($doctor['consultation_fee'] ?? '0.00')); ?>"></label>
      </div>
      <label class="field"><span>Bio</span><textarea name="bio" rows="4"><?php echo e($doctor['bio'] ?? ''); ?></textarea></label>
    </div>
    <div class="form-block">
      <h3 class="block-title"><span class="step-num">2</span> Change Password (optional)</h3>
      <div class="field-row">
        <label class="field"><span>New password</span><input type="password" name="password" autocomplete="new-password" placeholder="Leave blank to keep current"></label>
        <label class="field"><span>Confirm new password</span><input type="password" name="confirm_password" autocomplete="new-password"></label>
      </div>
    </div>
    <div class="form-actions">
      <span class="form-note">Keep your profile up to date for patients.</span>
      <button type="submit" class="btn btn-primary">Save Changes</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
