<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_login('patient');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/book_appointment.php');
}

$user = current_user();
$pdo = db();

// Resolve patient
$pstmt = $pdo->prepare("SELECT p.id, u.name, u.email, u.phone FROM patients p JOIN users u ON u.id=p.user_id WHERE p.user_id=? LIMIT 1");
$pstmt->execute([$user['id']]);
$patient = $pstmt->fetch();
if (!$patient) {
    $pdo->prepare("INSERT INTO patients (user_id) VALUES (?)")->execute([$user['id']]);
    $pstmt->execute([$user['id']]);
    $patient = $pstmt->fetch();
}
$patientId = (int)$patient['id'];

$doctorId = (int)($_POST['doctor_id'] ?? 0);
$departmentId = (int)($_POST['department_id'] ?? 0);
$date = sanitize($_POST['appointment_date'] ?? '');
$time = sanitize($_POST['appointment_time'] ?? '');
$reason = sanitize($_POST['reason'] ?? '');
$patientName = sanitize($_POST['patient_name'] ?? '');
$patientPhone = sanitize($_POST['patient_phone'] ?? '');
$patientEmail = sanitize($_POST['patient_email'] ?? '');

$errors = [];
if ($doctorId <= 0) $errors[] = 'Please select a doctor.';
if (!is_valid_date($date)) $errors[] = 'Please select a valid date.';
if (!is_valid_time($time)) $errors[] = 'Please select a valid time slot.';
if ($patientName !== '' && strlen($patientName) < 2) $errors[] = 'Please enter a valid name.';
if ($patientPhone !== '' && strlen(preg_replace('/[^\d+]/', '', $patientPhone)) < 7) $errors[] = 'Please enter a valid phone number.';
if ($patientEmail !== '' && !filter_var($patientEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';

$today = (new DateTime('today'))->format('Y-m-d');
if (is_valid_date($date) && $date < $today) $errors[] = 'Appointment date cannot be in the past.';

if (!empty($errors)) {
    set_flash('error', implode(' ', $errors));
    redirect('/book_appointment.php?department_id=' . $departmentId . '&doctor_id=' . $doctorId . '&date=' . urlencode($date));
}

try {
    // Update patient contact info if provided
    if ($patientName !== '' || $patientPhone !== '' || $patientEmail !== '') {
        $updU = $pdo->prepare("UPDATE users SET name = COALESCE(NULLIF(?, ''), name), phone = COALESCE(NULLIF(?, ''), phone), email = COALESCE(NULLIF(?, ''), email) WHERE id = ?");
        $updU->execute([$patientName, $patientPhone, $patientEmail !== '' ? strtolower($patientEmail) : '', $user['id']]);
        // refresh session name
        if ($patientName !== '') $_SESSION['user']['name'] = $patientName;
        if ($patientPhone !== '') $_SESSION['user']['phone'] = $patientPhone;
        if ($patientEmail !== '') $_SESSION['user']['email'] = strtolower($patientEmail);
    }

    $pdo->beginTransaction();

    // Lock doctor row and validate
    $dstmt = $pdo->prepare("SELECT d.id, d.department_id, d.status, u.name AS doctor_name FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.id = ? FOR UPDATE");
    $dstmt->execute([$doctorId]);
    $doctor = $dstmt->fetch();
    if (!$doctor || $doctor['status'] !== 'active') {
        $pdo->rollBack();
        set_flash('error', 'Selected doctor is not available.');
        redirect('/book_appointment.php');
    }

    // Use doctor's department (trusted)
    $departmentId = (int)$doctor['department_id'];

    // Check availability for the day
    $dayName = day_name($date);
    $availStmt = $pdo->prepare("SELECT start_time, end_time, slot_duration FROM doctor_availability WHERE doctor_id=? AND day_of_week=? AND is_active=1 LIMIT 1");
    $availStmt->execute([$doctorId, $dayName]);
    $avail = $availStmt->fetch();
    if (!$avail) {
        $pdo->rollBack();
        set_flash('error', 'The doctor is not available on ' . $dayName . '. Please choose another date.');
        redirect('/book_appointment.php?department_id=' . $departmentId . '&doctor_id=' . $doctorId . '&date=' . urlencode($date));
    }

    // Validate time falls on a valid slot
    $start = strtotime($date . ' ' . $avail['start_time']);
    $end = strtotime($date . ' ' . $avail['end_time']);
    $step = max(5, (int)$avail['slot_duration']) * 60;
    $requested = strtotime($date . ' ' . $time);
    $isValidSlot = false;
    for ($t = $start; $t + $step <= $end; $t += $step) {
        if ($t === $requested) { $isValidSlot = true; break; }
    }
    if (!$isValidSlot) {
        $pdo->rollBack();
        set_flash('error', 'Selected time is not within the doctor\'s available slots.');
        redirect('/book_appointment.php?department_id=' . $departmentId . '&doctor_id=' . $doctorId . '&date=' . urlencode($date));
    }

    // Prevent booking in the past (same-day past time)
    if ($date === $today && $requested <= time()) {
        $pdo->rollBack();
        set_flash('error', 'Selected time has already passed. Please choose another slot.');
        redirect('/book_appointment.php?department_id=' . $departmentId . '&doctor_id=' . $doctorId . '&date=' . urlencode($date));
    }

    // Double-booking prevention: check existing active appointment
    $conflict = $pdo->prepare("SELECT id FROM appointments WHERE doctor_id=? AND appointment_date=? AND appointment_time=? AND status <> 'Cancelled' LIMIT 1 FOR UPDATE");
    $conflict->execute([$doctorId, $date, date('H:i:s', $requested)]);
    if ($conflict->fetch()) {
        $pdo->rollBack();
        set_flash('error', 'This time slot was just booked by someone else. Please choose another slot.');
        redirect('/book_appointment.php?department_id=' . $departmentId . '&doctor_id=' . $doctorId . '&date=' . urlencode($date));
    }

    // Also prevent same patient double-booking same slot
    $patientConflict = $pdo->prepare("SELECT id FROM appointments WHERE patient_id=? AND appointment_date=? AND appointment_time=? AND status <> 'Cancelled' LIMIT 1");
    $patientConflict->execute([$patientId, $date, date('H:i:s', $requested)]);
    if ($patientConflict->fetch()) {
        $pdo->rollBack();
        set_flash('error', 'You already have an appointment at this time.');
        redirect('/patient/appointments.php');
    }

    $appointmentUid = generate_appointment_id();
    // ensure unique
    $checkUid = $pdo->prepare("SELECT id FROM appointments WHERE appointment_uid=?");
    for ($i = 0; $i < 5; $i++) {
        $checkUid->execute([$appointmentUid]);
        if (!$checkUid->fetch()) break;
        $appointmentUid = generate_appointment_id();
    }

    $ins = $pdo->prepare("INSERT INTO appointments (appointment_uid, patient_id, doctor_id, department_id, appointment_date, appointment_time, reason, status) VALUES (?,?,?,?,?,?,?, 'Pending')");
    $ins->execute([$appointmentUid, $patientId, $doctorId, $departmentId, $date, date('H:i:s', $requested), $reason]);
    $apptId = (int)$pdo->lastInsertId();

    $pdo->commit();

    $_SESSION['last_appointment_id'] = $apptId;
    $_SESSION['last_appointment_uid'] = $appointmentUid;
    set_flash('success', 'Appointment booked successfully! Your appointment ID is ' . $appointmentUid . '.');
    redirect('/appointment_success.php?id=' . $apptId);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Handle unique constraint race condition
    if (is_object($e) && $e instanceof PDOException && $e->getCode() === '23000') {
        set_flash('error', 'This time slot was just booked. Please choose another slot.');
        redirect('/book_appointment.php?department_id=' . $departmentId . '&doctor_id=' . $doctorId . '&date=' . urlencode($date));
    }
    set_flash('error', 'Could not book the appointment. Please try again.');
    redirect('/book_appointment.php?department_id=' . $departmentId . '&doctor_id=' . $doctorId . '&date=' . urlencode($date));
}
