<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    $role = current_user()['role'];
    redirect($role === 'admin' ? '/admin/dashboard.php' : ($role === 'doctor' ? '/doctor/dashboard.php' : '/patient/dashboard.php'));
}

$error = '';
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$selectedRole = $_POST['role'] ?? ($_GET['role'] ?? 'patient');
if (!in_array($selectedRole, ['patient','doctor','admin'], true)) $selectedRole = 'patient';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email and password.';
    } else {
        try {
            $stmt = db()->prepare("SELECT id, role, name, email, phone, password FROM users WHERE email = ? AND role = ? LIMIT 1");
            $stmt->execute([strtolower($email), $selectedRole]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$user['id'],
                    'role' => $user['role'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone']
                ];
                if ($user['role'] === 'doctor') {
                    $d = db()->prepare("SELECT id FROM doctors WHERE user_id = ? LIMIT 1");
                    $d->execute([$user['id']]);
                    $_SESSION['user']['doctor_id'] = (int)$d->fetchColumn();
                }
                if ($user['role'] === 'patient') {
                    $p = db()->prepare("SELECT id FROM patients WHERE user_id = ? LIMIT 1");
                    $p->execute([$user['id']]);
                    $_SESSION['user']['patient_id'] = (int)$p->fetchColumn();
                }
                set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                $redirect = $_GET['redirect'] ?? '';
                if ($redirect && strpos($redirect, '/') === 0) {
                    redirect($redirect);
                }
                redirect($user['role'] === 'admin' ? '/admin/dashboard.php' : ($user['role'] === 'doctor' ? '/doctor/dashboard.php' : '/patient/dashboard.php'));
            } else {
                $error = 'Invalid email, password, or role. Please try again.';
            }
        } catch (Throwable $e) {
            $error = 'Unable to log in right now. Please make sure the database is set up (import database/schema.sql).';
        }
    }
}

$page_title = 'Login - CarePoint Hospital';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-head">
      <div class="auth-icon">
        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
      </div>
      <h1>Welcome back</h1>
      <p>Log in to book and manage your appointments.</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error" style="margin-bottom:20px;">
        <span class="alert-icon">&#9432;</span>
        <span class="alert-text"><?php echo e($error); ?></span>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" novalidate>
      <div class="field" style="margin-bottom:10px;">
        <span>Login as <b class="req">*</b></span>
      </div>
      <div class="role-select">
        <div class="role-option">
          <input type="radio" name="role" id="rolePatient" value="patient" <?php echo $selectedRole === 'patient' ? 'checked' : ''; ?>>
          <label for="rolePatient">Patient</label>
        </div>
        <div class="role-option">
          <input type="radio" name="role" id="roleDoctor" value="doctor" <?php echo $selectedRole === 'doctor' ? 'checked' : ''; ?>>
          <label for="roleDoctor">Doctor</label>
        </div>
        <div class="role-option">
          <input type="radio" name="role" id="roleAdmin" value="admin" <?php echo $selectedRole === 'admin' ? 'checked' : ''; ?>>
          <label for="roleAdmin">Admin</label>
        </div>
      </div>

      <label class="field">
        <span>Email address <b class="req">*</b></span>
        <input type="email" name="email" required placeholder="you@example.com" value="<?php echo e($email); ?>" autocomplete="email">
      </label>
      <label class="field">
        <span>Password <b class="req">*</b></span>
        <input type="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
      </label>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">Log In</button>
    </form>

    <p class="auth-alt">New patient? <a href="<?= BASE_URL ?>/register.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>">Create an account</a></p>

    <div class="auth-note">
      <strong>Demo logins</strong> (after importing database):<br>
      Admin: <code>admin@hospital.com</code> / <code>admin123</code><br>
      Doctor: <code>aisha.rahman@hospital.com</code> / <code>doctor123</code><br>
      Patient: <code>patient@example.com</code> / <code>patient123</code>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
