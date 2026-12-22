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
$newStatus = sanitize($_POST['status'] ?? '');
$redirectTo = $_POST['redirect'] ?? '/';
if (strpos($redirectTo, '/') !== 0) $redirectTo = '/';

$allowedStatuses = ['Pending','Confirmed','Completed','Cancelled'];
if ($apptId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
    set_flash('error', 'Invalid request.');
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

    $allowed = false;
    if ($user['role'] === 'admin') $allowed = true;
    if ($user['role'] === 'doctor') {
        $d = $pdo->prepare("SELECT id FROM doctors WHERE user_id=? LIMIT 1");
        $d->execute([$user['id']]);
        $doctorId = (int)$d->fetchColumn();
        if ($doctorId && $doctorId === (int)$appt['doctor_id']) $allowed = true;
    }

    if (!$allowed) {
        $pdo->rollBack();
        set_flash('error', 'You do not have permission to update this appointment.');
        redirect($redirectTo);
    }

    $pdo->prepare("UPDATE appointments SET status=? WHERE id=?")->execute([$newStatus, $apptId]);
    $pdo->commit();
    set_flash('success', 'Appointment status updated to ' . $newStatus . '.');
    redirect($redirectTo);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Could not update appointment status.');
    redirect($redirectTo);
}
