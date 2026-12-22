<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    $role = current_user()['role'];
    redirect($role === 'admin' ? '/admin/dashboard.php' : ($role === 'doctor' ? '/doctor/dashboard.php' : '/patient/dashboard.php'));
}

$errors = [];
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (strlen($name) < 2) $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    $phoneClean = preg_replace('/[^\d+]/', '', $phone);
    if (strlen($phoneClean) < 7) $errors[] = 'Please enter a valid phone number.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        try {
            $pdo = db();
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([strtolower($email)]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email already exists. Please log in.';
            } else {
                $pdo->beginTransaction();
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare("INSERT INTO users (role, name, email, phone, password) VALUES ('patient', ?, ?, ?, ?)");
                $ins->execute([$name, strtolower($email), $phone, $hash]);
                $userId = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO patients (user_id) VALUES (?)")->execute([$userId]);
                $pdo->commit();

                session_regenerate_id(true);
                $ps = $pdo->prepare("SELECT id FROM patients WHERE user_id = ? LIMIT 1");
                $ps->execute([$userId]);
                $_SESSION['user'] = [
                    'id' => $userId,
                    'role' => 'patient',
                    'name' => $name,
                    'email' => strtolower($email),
                    'phone' => $phone,
                    'patient_id' => (int)$ps->fetchColumn()
                ];

                set_flash('success', 'Registration successful. Welcome to CarePoint Hospital!');
                $redirect = $_GET['redirect'] ?? '/patient/dashboard.php';
                if (strpos($redirect, '/') !== 0 || strpos($redirect, '//') === 0) $redirect = '/patient/dashboard.php';
                redirect($redirect);
            }
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again. Make sure the database is set up.';
        }
    }
}

$page_title = 'Patient Registration - CarePoint Hospital';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card wide">
    <div class="auth-head">
      <div class="auth-icon">
        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
      </div>
      <h1>Create an account</h1>
      <p>Register as a patient to book and manage your appointments online.</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" style="margin-bottom:20px;">
        <span class="alert-icon">&#9432;</span>
        <span class="alert-text"><?php echo e(implode(' ', $errors)); ?></span>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/register.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" novalidate>
      <div class="field-row">
        <label class="field">
          <span>Full name <b class="req">*</b></span>
          <input type="text" name="name" required placeholder="e.g. John Doe" value="<?php echo e($name); ?>" autocomplete="name">
        </label>
        <label class="field">
          <span>Email address <b class="req">*</b></span>
          <input type="email" name="email" required placeholder="you@example.com" value="<?php echo e($email); ?>" autocomplete="email">
        </label>
      </div>
      <div class="field-row">
        <label class="field">
          <span>Phone number <b class="req">*</b></span>
          <input type="tel" name="phone" required placeholder="+1 555 000 0000" value="<?php echo e($phone); ?>" autocomplete="tel">
        </label>
        <div class="field"></div>
      </div>
      <div class="field-row">
        <label class="field">
          <span>Password <b class="req">*</b></span>
          <input type="password" name="password" required placeholder="At least 6 characters" autocomplete="new-password">
          <small class="field-hint">Minimum 6 characters.</small>
        </label>
        <label class="field">
          <span>Confirm password <b class="req">*</b></span>
          <input type="password" name="confirm_password" required placeholder="Re-enter password" autocomplete="new-password">
        </label>
      </div>
      <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">Create Account</button>
    </form>

    <p class="auth-alt">Already have an account? <a href="<?= BASE_URL ?>/login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>">Log in</a></p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
