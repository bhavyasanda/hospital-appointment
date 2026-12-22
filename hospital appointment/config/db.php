<?php
// Database configuration - update these for your local MySQL setup (XAMPP/WAMP)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hospital_appointment_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // default XAMPP password is empty
define('DB_CHARSET', 'utf8mb4');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensure_seed_data($pdo);
    }
    return $pdo;
}

/**
 * Ensure default demo accounts exist with working passwords.
 * Default logins:
 *   Admin:   admin@hospital.com   / admin123
 *   Doctor:  aisha.rahman@hospital.com / doctor123 (and other seeded doctors)
 *   Patient: patient@example.com  / patient123
 */
function ensure_seed_data(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    try {
        $pdo->query("SELECT 1 FROM users LIMIT 1");
    } catch (Throwable $e) {
        return;
    }
    // Run once per session when sessions are available; otherwise run once per request.
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['seed_checked'])) {
        $done = true;
        return;
    }

    try {
        $adminPass   = password_hash('admin123', PASSWORD_DEFAULT);
        $doctorPass  = password_hash('doctor123', PASSWORD_DEFAULT);
        $patientPass = password_hash('patient123', PASSWORD_DEFAULT);

        $upsertUser = function (string $role, string $name, string $email, string $phone, string $hash) use ($pdo) {
            $stmt = $pdo->prepare("SELECT id, role FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $row = $stmt->fetch();
            if ($row) {
                $upd = $pdo->prepare("UPDATE users SET role=?, name=?, phone=?, password=? WHERE id=?");
                $upd->execute([$role, $name, $phone, $hash, $row['id']]);
                return (int)$row['id'];
            }
            $ins = $pdo->prepare("INSERT INTO users (role,name,email,phone,password) VALUES (?,?,?,?,?)");
            $ins->execute([$role, $name, $email, $phone, $hash]);
            return (int)$pdo->lastInsertId();
        };

        $upsertUser('admin', 'System Administrator', 'admin@hospital.com', '555-000-0001', $adminPass);

        $doctors = [
            ['Dr. Aisha Rahman', 'aisha.rahman@hospital.com', '555-100-0001', 1, 'General Physician',  'MBBS, MD (Internal Medicine)', 12, 50.00, 'Dedicated to providing comprehensive primary care with a focus on preventive medicine and patient wellness.', 'doctor-1.svg'],
            ['Dr. Daniel Lee',    'daniel.lee@hospital.com',    '555-100-0002', 2, 'Cardiologist',       'MBBS, DM (Cardiology)',        15, 80.00, 'Specialist in heart health, offering expert diagnosis and treatment for cardiovascular conditions.',         'doctor-2.svg'],
            ['Dr. Maria Gomez',   'maria.gomez@hospital.com',   '555-100-0003', 3, 'Pediatrician',       'MBBS, MD (Pediatrics)',         9, 45.00, 'Caring for children with warmth and expertise, from newborns to adolescents.',                               'doctor-3.svg'],
            ['Dr. Samuel Okoye',  'samuel.okoye@hospital.com',  '555-100-0004', 4, 'Orthopedic Surgeon', 'MBBS, MS (Orthopedics)',       11, 70.00, 'Focused on restoring mobility and relieving pain through advanced orthopedic care.',                         'doctor-4.svg'],
            ['Dr. Priya Nair',    'priya.nair@hospital.com',    '555-100-0005', 5, 'Dermatologist',      'MBBS, MD (Dermatology)',        8, 55.00, 'Expert in skin health, providing personalized treatment for a wide range of skin conditions.',              'doctor-5.svg'],
            ['Dr. James Carter',  'james.carter@hospital.com',  '555-100-0006', 6, 'Neurologist',        'MBBS, DM (Neurology)',         14, 85.00, 'Specialized in diagnosing and treating complex neurological disorders with compassionate care.',             'doctor-6.svg'],
        ];

        $hasDoc = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ? LIMIT 1");
        $insDoc = $pdo->prepare("INSERT INTO doctors (user_id,department_id,specialization,qualification,experience_years,consultation_fee,bio,image,phone,status) VALUES (?,?,?,?,?,?,?,?,?,'active')");
        $updDoc = $pdo->prepare("UPDATE doctors SET department_id=?, specialization=?, qualification=?, experience_years=?, consultation_fee=?, bio=?, image=?, phone=?, status='active' WHERE user_id=?");

        foreach ($doctors as $d) {
            $uid = $upsertUser('doctor', $d[0], $d[1], $d[2], $doctorPass);
            $hasDoc->execute([$uid]);
            $docId = $hasDoc->fetchColumn();
            $depExists = $pdo->prepare("SELECT id FROM departments WHERE id=?");
            $depExists->execute([$d[3]]);
            $depOk = $depExists->fetchColumn();
            if ($docId) {
                if ($depOk) $updDoc->execute([$d[3], $d[4], $d[5], $d[6], $d[7], $d[8], $d[9], $d[2], $uid]);
            } else {
                if ($depOk) $insDoc->execute([$uid, $d[3], $d[4], $d[5], $d[6], $d[7], $d[8], $d[9], $d[2]]);
            }
        }

        $patientId = $upsertUser('patient', 'John Doe', 'patient@example.com', '555-200-0001', $patientPass);
        $hasPat = $pdo->prepare("SELECT id FROM patients WHERE user_id = ? LIMIT 1");
        $hasPat->execute([$patientId]);
        if (!$hasPat->fetchColumn()) {
            $pdo->prepare("INSERT INTO patients (user_id, gender, address) VALUES (?, 'Male', '123 Main Street, City')")->execute([$patientId]);
        }

        $_SESSION['seed_checked'] = true;
    } catch (Throwable $e) {
        // Silent: don't block page load if seeding fails.
    }
}
