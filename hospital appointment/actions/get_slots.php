<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$date = sanitize($_GET['date'] ?? '');

if ($doctorId <= 0 || !is_valid_date($date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid doctor or date.', 'slots' => []]);
    exit;
}

$today = (new DateTime('today'))->format('Y-m-d');
if ($date < $today) {
    http_response_code(400);
    echo json_encode(['error' => 'Cannot book a past date.', 'slots' => []]);
    exit;
}

try {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT d.id, u.name, d.specialization FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.id=? AND d.status='active'");
    $stmt->execute([$doctorId]);
    $doctor = $stmt->fetch();
    if (!$doctor) {
        http_response_code(404);
        echo json_encode(['error' => 'Doctor not found.', 'slots' => []]);
        exit;
    }

    $dayName = day_name($date);
    $availStmt = $pdo->prepare("SELECT start_time, end_time, slot_duration FROM doctor_availability WHERE doctor_id=? AND day_of_week=? AND is_active=1 LIMIT 1");
    $availStmt->execute([$doctorId, $dayName]);
    $avail = $availStmt->fetch();
    if (!$avail) {
        echo json_encode(['slots' => [], 'message' => 'Doctor is not available on ' . $dayName . '. Please choose another date.']);
        exit;
    }

    // Booked slots (non-cancelled)
    $bookedStmt = $pdo->prepare("SELECT appointment_time FROM appointments WHERE doctor_id=? AND appointment_date=? AND status <> 'Cancelled'");
    $bookedStmt->execute([$doctorId, $date]);
    $booked = array_map(function ($r) { return substr($r['appointment_time'], 0, 5); }, $bookedStmt->fetchAll());
    $bookedSet = array_flip($booked);

    $slots = [];
    $start = strtotime($date . ' ' . $avail['start_time']);
    $end = strtotime($date . ' ' . $avail['end_time']);
    $step = max(5, (int)$avail['slot_duration']) * 60;
    $now = time();

    for ($t = $start; $t + $step <= $end; $t += $step) {
        $timeStr = date('H:i', $t);
        $isPast = ($date === $today && $t <= $now);
        $isBooked = isset($bookedSet[$timeStr]);
        $slots[] = [
            'time' => $timeStr,
            'available' => !$isBooked && !$isPast
        ];
    }

    echo json_encode([
        'doctor' => $doctor,
        'date' => $date,
        'day' => $dayName,
        'slots' => $slots
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load slots.', 'slots' => []]);
}
