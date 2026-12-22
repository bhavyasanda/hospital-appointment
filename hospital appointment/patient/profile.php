<?php
$active = 'profile';
$page_title = 'My Profile - CarePoint Hospital';
require_once __DIR__ . '/_layout_top.php';

$stmt = $pdo->prepare("SELECT u.name, u.email, u.phone, p.date_of_birth, p.gender, p.address, p.blood_group 
    FROM users u LEFT JOIN patients p ON p.user_id=u.id WHERE u.id=? LIMIT 1");
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dob = trim($_POST['date_of_birth'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $blood = trim($_POST['blood_group'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $errors = [];

    if (strlen($name) < 2) $errors[] = 'Name is required.';
    $phoneClean = preg_replace('/[^\d+]/', '', $phone);
    if ($phone !== '' && strlen($phoneClean) < 7) $errors[] = 'Enter a valid phone number.';
    if ($dob !== '' && !is_valid_date($dob)) $errors[] = 'Enter a valid date of birth.';
    if ($gender !== '' && !in_array($gender, ['Male','Female','Other'], true)) $errors[] = 'Invalid gender.';
    if ($password !== '') {
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $user['id']]);
            if ($password !== '') {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            // ensure patient row
            $chk = $pdo->prepare("SELECT id FROM patients WHERE user_id=?");
            $chk->execute([$user['id']]);
            if ($chk->fetchColumn()) {
                $pdo->prepare("UPDATE patients SET date_of_birth=?, gender=?, address=?, blood_group=? WHERE user_id=?")
                    ->execute([$dob ?: null, $gender ?: null, $address ?: null, $blood ?: null, $user['id']]);
            } else {
                $pdo->prepare("INSERT INTO patients (user_id, date_of_birth, gender, address, blood_group) VALUES (?,?,?,?,?)")
                    ->execute([$user['id'], $dob ?: null, $gender ?: null, $address ?: null, $blood ?: null]);
            }
            $pdo->commit();
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['phone'] = $phone;
            set_flash('success', 'Profile updated successfully.');
            redirect('/patient/profile.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('error', 'Could not update profile. Please try again.');
            redirect('/patient/profile.php');
        }
    } else {
        set_flash('error', implode(' ', $errors));
        redirect('/patient/profile.php');
    }
}
?>
<div class="dash-page-head">
  <div>
    <h1>My Profile</h1>
    <p>Update your personal information and account details.</p>
  </div>
</div>

<div class="card form-card" style="max-width: 860px;">
  <form method="post" action="<?= BASE_URL ?>/patient/profile.php" novalidate>
    <div class="form-block">
      <h3 class="block-title"><span class="step-num">1</span> Personal Information</h3>
      <div class="field-row">
        <label class="field">
          <span>Full name <b class="req">*</b></span>
          <input type="text" name="name" required value="<?php echo e($profile['name'] ?? ''); ?>">
        </label>
        <label class="field">
          <span>Email address</span>
          <input type="email" value="<?php echo e($profile['email'] ?? ''); ?>" disabled>
          <small class="field-hint">Email cannot be changed.</small>
        </label>
      </div>
      <div class="field-row">
        <label class="field">
          <span>Phone number</span>
          <input type="tel" name="phone" value="<?php echo e($profile['phone'] ?? ''); ?>">
        </label>
        <label class="field">
          <span>Date of birth</span>
          <input type="date" name="date_of_birth" value="<?php echo e($profile['date_of_birth'] ?? ''); ?>">
        </label>
      </div>
      <div class="field-row">
        <label class="field">
          <span>Gender</span>
          <select name="gender">
            <option value="">Select gender</option>
            <?php foreach (['Male','Female','Other'] as $g): ?>
              <option value="<?php echo $g; ?>" <?php echo (($profile['gender'] ?? '') === $g) ? 'selected' : ''; ?>><?php echo $g; ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span>Blood group</span>
          <select name="blood_group">
            <option value="">Select blood group</option>
            <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
              <option value="<?php echo $bg; ?>" <?php echo (($profile['blood_group'] ?? '') === $bg) ? 'selected' : ''; ?>><?php echo $bg; ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <label class="field">
        <span>Address</span>
        <input type="text" name="address" value="<?php echo e($profile['address'] ?? ''); ?>" placeholder="Your address">
      </label>
    </div>

    <div class="form-block">
      <h3 class="block-title"><span class="step-num">2</span> Change Password (optional)</h3>
      <div class="field-row">
        <label class="field">
          <span>New password</span>
          <input type="password" name="password" autocomplete="new-password" placeholder="Leave blank to keep current password">
        </label>
        <label class="field">
          <span>Confirm new password</span>
          <input type="password" name="confirm_password" autocomplete="new-password" placeholder="Re-enter new password">
        </label>
      </div>
    </div>

    <div class="form-actions">
      <span class="form-note">Your information is kept secure.</span>
      <button type="submit" class="btn btn-primary">Save Changes</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
