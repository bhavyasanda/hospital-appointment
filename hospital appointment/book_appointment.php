<?php
$page_title = 'Book Appointment - CarePoint Hospital';
require_once __DIR__ . '/includes/header.php';

require_login('patient');
$user = current_user();
$pdo = db();

// Ensure patient record exists
$patientStmt = $pdo->prepare("SELECT p.*, u.name, u.email, u.phone FROM patients p JOIN users u ON u.id=p.user_id WHERE p.user_id = ? LIMIT 1");
$patientStmt->execute([$user['id']]);
$patient = $patientStmt->fetch();
if (!$patient) {
    $pdo->prepare("INSERT INTO patients (user_id) VALUES (?)")->execute([$user['id']]);
    $patientStmt->execute([$user['id']]);
    $patient = $patientStmt->fetch();
    $_SESSION['user']['patient_id'] = (int)$patient['id'];
} else {
    $_SESSION['user']['patient_id'] = (int)$patient['id'];
}

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$selectedDept = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;
$selectedDoctor = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$selectedDate = isset($_GET['date']) ? sanitize($_GET['date']) : '';

// If doctor preselected, infer department
if ($selectedDoctor > 0 && $selectedDept <= 0) {
    $s = $pdo->prepare("SELECT department_id FROM doctors WHERE id=?");
    $s->execute([$selectedDoctor]);
    $selectedDept = (int)$s->fetchColumn();
}

$extra_scripts = ['/assets/js/booking.js'];
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a><span class="sep">/</span><span>Book Appointment</span></div>
    <p class="eyebrow"><span class="dot"></span>Book Online</p>
    <h1>Schedule your appointment</h1>
    <p>Choose your department and doctor, pick an available time slot, and confirm your booking in minutes.</p>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <div class="booking-layout">
      <form class="card form-card" id="bookingForm" method="post" action="<?= BASE_URL ?>/actions/book_appointment.php" novalidate>
        <div class="form-block">
          <h3 class="block-title"><span class="step-num">1</span> Appointment details</h3>
          <div class="field-row">
            <label class="field">
              <span>Department <b class="req">*</b></span>
              <select id="departmentSelect" name="department_id" required>
                <option value="">Select a department</option>
                <?php foreach ($departments as $dep): ?>
                  <option value="<?php echo (int)$dep['id']; ?>" <?php echo $selectedDept === (int)$dep['id'] ? 'selected' : ''; ?>><?php echo e($dep['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="field">
              <span>Doctor <b class="req">*</b></span>
              <select id="doctorSelect" name="doctor_id" required data-selected="<?php echo (int)$selectedDoctor; ?>">
                <option value="">Select a doctor</option>
              </select>
            </label>
          </div>
          <div class="field-row">
            <label class="field">
              <span>Preferred date <b class="req">*</b></span>
              <input type="date" id="dateInput" name="appointment_date" required value="<?php echo e($selectedDate); ?>">
            </label>
            <div class="field">
              <span>Available time slot <b class="req">*</b></span>
              <div id="slotsContainer" class="slots-container" aria-live="polite">
                <p class="slots-hint">Select a doctor and date to see available times.</p>
              </div>
              <input type="hidden" id="timeInput" name="appointment_time" value="">
            </div>
          </div>
          <div id="doctorNote" class="doctor-note" aria-live="polite"></div>
        </div>

        <div class="form-block">
          <h3 class="block-title"><span class="step-num">2</span> Patient details</h3>
          <div class="field-row">
            <label class="field">
              <span>Full name <b class="req">*</b></span>
              <input type="text" id="patientName" name="patient_name" required value="<?php echo e($patient['name'] ?? $user['name']); ?>" placeholder="Your full name">
            </label>
            <label class="field">
              <span>Phone number <b class="req">*</b></span>
              <input type="tel" id="patientPhone" name="patient_phone" required value="<?php echo e($patient['phone'] ?? ''); ?>" placeholder="+1 555 000 0000">
            </label>
          </div>
          <div class="field-row">
            <label class="field">
              <span>Email address</span>
              <input type="email" id="patientEmail" name="patient_email" value="<?php echo e($patient['email'] ?? $user['email']); ?>" placeholder="you@example.com">
            </label>
            <label class="field">
              <span>Reason for visit (optional)</span>
              <input type="text" id="patientReason" name="reason" placeholder="e.g. Routine checkup, fever, consultation" maxlength="255">
            </label>
          </div>
        </div>

        <div id="formMessage" class="form-message" role="alert" aria-live="polite"></div>

        <div class="form-actions">
          <p class="form-note"><span class="req">*</span> Required fields. You will receive a unique appointment ID after confirmation.</p>
          <button type="submit" class="btn btn-primary" id="submitBtn">
            <span class="btn-label">Confirm Appointment</span>
          </button>
        </div>
      </form>

      <aside class="booking-aside">
        <div class="card aside-card">
          <h3>Before you book</h3>
          <ul class="check-list">
            <li><span class="check">&#10003;</span><span>Select the correct department and doctor for your concern.</span></li>
            <li><span class="check">&#10003;</span><span>Choose a date and an available time slot shown in real time.</span></li>
            <li><span class="check">&#10003;</span><span>You will get a unique appointment ID for reference.</span></li>
            <li><span class="check">&#10003;</span><span>You can view or cancel your appointment from your dashboard.</span></li>
          </ul>
        </div>
        <div class="card aside-card aside-contact">
          <h3>Need help?</h3>
          <p>If you need assistance with booking, our front desk is here to help.</p>
          <div class="contact-line">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 014.15 12.81 19.79 19.79 0 011.11 4.14 2 2 0 013.09 2h3a2 2 0 012 1.72c.13 1 .37 1.98.72 2.92a2 2 0 01-.45 2.11L7.09 10a16 16 0 006.91 6.91l1.27-1.27a2 2 0 012.11-.45c.94.35 1.92.59 2.92.72A2 2 0 0122 17.92z"/></svg>
            <span>+1 (555) 010-CARE</span>
          </div>
          <div class="contact-line">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            <span>Mon - Sat, 08:00 AM - 08:00 PM</span>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
