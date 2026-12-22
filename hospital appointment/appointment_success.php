<?php
$page_title = 'Appointment Confirmed - CarePoint Hospital';
require_once __DIR__ . '/includes/header.php';
require_login('patient');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user = current_user();
$pdo = db();

// Resolve patient id
$pstmt = $pdo->prepare("SELECT id FROM patients WHERE user_id=? LIMIT 1");
$pstmt->execute([$user['id']]);
$patientId = (int)$pstmt->fetchColumn();

$stmt = $pdo->prepare("SELECT a.*, udoc.name AS doctor_name, d.specialization, dep.name AS department_name, up.name AS patient_name, up.email AS patient_email, up.phone AS patient_phone
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users udoc ON udoc.id = d.user_id
    JOIN departments dep ON dep.id = a.department_id
    JOIN patients p ON p.id = a.patient_id
    JOIN users up ON up.id = p.user_id
    WHERE a.id = ? AND a.patient_id = ? LIMIT 1");
$stmt->execute([$id, $patientId]);
$appt = $stmt->fetch();

if (!$appt) {
    set_flash('error', 'Appointment not found.');
    redirect('/patient/appointments.php');
}
?>
<section class="page-section">
  <div class="container" style="padding-top:24px;">
    <div class="confirm-card">
      <div class="confirm-icon">
        <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
      </div>
      <h1>Appointment Confirmed</h1>
      <p class="lead">Your appointment has been booked successfully. Please save your appointment ID for reference.</p>

      <div class="confirm-ref">
        <span>Appointment ID</span>
        <strong><?php echo e($appt['appointment_uid']); ?></strong>
      </div>

      <div class="confirm-details">
        <div class="confirm-row"><span>Patient Name</span><strong><?php echo e($appt['patient_name']); ?></strong></div>
        <div class="confirm-row"><span>Doctor</span><strong><?php echo e($appt['doctor_name']); ?></strong></div>
        <div class="confirm-row"><span>Department</span><strong><?php echo e($appt['department_name']); ?></strong></div>
        <div class="confirm-row"><span>Specialization</span><strong><?php echo e($appt['specialization']); ?></strong></div>
        <div class="confirm-row"><span>Date</span><strong><?php echo e(fmt_date($appt['appointment_date'])); ?></strong></div>
        <div class="confirm-row"><span>Time</span><strong><?php echo e(fmt_time($appt['appointment_time'])); ?></strong></div>
        <div class="confirm-row"><span>Status</span><strong><?php echo status_badge($appt['status']); ?></strong></div>
        <?php if (!empty($appt['reason'])): ?>
        <div class="confirm-row"><span>Reason</span><strong><?php echo e($appt['reason']); ?></strong></div>
        <?php endif; ?>
      </div>

      <div class="confirm-actions">
        <a class="btn btn-primary" href="<?= BASE_URL ?>/patient/appointments.php">View My Appointments</a>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/book_appointment.php">Book Another</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
