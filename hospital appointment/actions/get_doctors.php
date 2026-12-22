<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$deptId = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;
try {
    $sql = "SELECT d.id, u.name, d.specialization, d.department_id, dep.name AS department_name,
                   d.image, d.qualification, d.experience_years, d.consultation_fee
            FROM doctors d
            JOIN users u ON u.id = d.user_id
            JOIN departments dep ON dep.id = d.department_id
            WHERE d.status = 'active'";
    $params = [];
    if ($deptId > 0) { $sql .= " AND d.department_id = ?"; $params[] = $deptId; }
    $sql .= " ORDER BY u.name";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll();

    // Attach availability summary per doctor
    $availStmt = db()->prepare("SELECT day_of_week, start_time, end_time FROM doctor_availability WHERE doctor_id = ? AND is_active = 1 ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
    foreach ($doctors as &$d) {
        $availStmt->execute([$d['id']]);
        $rows = $availStmt->fetchAll();
        $d['available_days'] = array_map(fn($r) => $r['day_of_week'], $rows);
        // show a representative time range (first row)
        $d['start_time'] = $rows[0]['start_time'] ?? null;
        $d['end_time'] = $rows[0]['end_time'] ?? null;
    }
    echo json_encode(['doctors' => $doctors]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load doctors.', 'doctors' => []]);
}
