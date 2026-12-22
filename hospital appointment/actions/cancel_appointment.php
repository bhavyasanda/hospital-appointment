<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
$user = current_user();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

$apptId = (int)($_POST['appointment_id'] ?? 0);
$redirectTo = $_POST['redirect'] ?? '/patient/appointments.php';
if (strpos($redirectTo, '/') !== 0) $redirectTo = '/patient/appointments.php';

if ($apptId <= 0) {
    set_flash('error', 'Invalid appointment.');
    redirect($redirectTo);
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT a.*, p.user_id AS patient_user_id FROM appointments a JOIN patients p ON p.id=a.patient_id WHERE a.id=? LIMIT 1 FOR UPDATE");
    $stmt->execute([$apptId]);
    $appt = $stmt->fetch();
    if (!$appt) {
        $pdo->rollBack();
        set_flash('error', 'Appointment not found.');
        redirect($redirectTo);
    }

    // Permission: patient owns it, or admin, or doctor owns it
    $allowed = false;
    if ($user['role'] === 'admin') $allowed = true;
    if ($user['role'] === 'patient' && (int)$appt['patient_user_id'] === (int)$user['id']) $allowed = true;
    if ($user['role'] === 'doctor') {
        $d = $pdo->prepare("SELECT id FROM doctors WHERE user_id=? LIMIT 1");
        $d->execute([$user['id']]);
        $doctorId = (int)$d->fetchColumn();
        if ($doctorId && $doctorId === (int)$appt['doctor_id']) $allowed = true;
    }

    if (!$allowed) {
        $pdo->rollBack();
        set_flash('error', 'You do not have permission to cancel this appointment.');
        redirect($redirectTo);
    }

    if ($appt['status'] === 'Cancelled') {
        $pdo->rollBack();
        set_flash('error', 'This appointment is already cancelled.');
        redirect($redirectTo);
    }
    if ($appt['status'] === 'Completed') {
        $pdo->rollBack();
        set_flash('error', 'Completed appointments cannot be cancelled.');
        redirect($redirectTo);
    }

    $pdo->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?")->execute([$apptId]);
    $pdo->commit();
    set_flash('success', 'Appointment cancelled successfully.');
    redirect($redirectTo);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not cancel the appointment. Please try again.');
    redirect($redirectTo);
}
