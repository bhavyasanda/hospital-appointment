<?php
$page_title = 'Our Doctors - CarePoint Hospital';
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$deptId = isset($_GET['department']) ? (int)$_GET['department'] : 0;
$spec = trim($_GET['specialization'] ?? '');
$q = trim($_GET['q'] ?? '');

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
$specializations = $pdo->query("SELECT DISTINCT specialization FROM doctors WHERE status='active' ORDER BY specialization")->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT d.id, u.name, d.specialization, d.image, d.qualification, d.experience_years, d.consultation_fee, d.bio,
        dep.id AS department_id, dep.name AS department_name,
        (SELECT GROUP_CONCAT(day_of_week ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') SEPARATOR ', ') FROM doctor_availability da WHERE da.doctor_id=d.id AND da.is_active=1) AS days,
        (SELECT MIN(start_time) FROM doctor_availability da WHERE da.doctor_id=d.id AND da.is_active=1) AS start_time,
        (SELECT MAX(end_time) FROM doctor_availability da WHERE da.doctor_id=d.id AND da.is_active=1) AS end_time
    FROM doctors d
    JOIN users u ON u.id=d.user_id
    JOIN departments dep ON dep.id=d.department_id
    WHERE d.status='active'";
$params = [];
if ($deptId > 0) { $sql .= " AND d.department_id = ?"; $params[] = $deptId; }
if ($spec !== '') { $sql .= " AND d.specialization = ?"; $params[] = $spec; }
if ($q !== '') { $sql .= " AND (u.name LIKE ? OR d.specialization LIKE ? OR dep.name LIKE ?)"; $like = "%$q%"; $params[] = $like; $params[] = $like; $params[] = $like; }
$sql .= " ORDER BY u.name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll();
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a><span class="sep">/</span><span>Doctors</span></div>
    <p class="eyebrow"><span class="dot"></span>Our Doctors</p>
    <h1>Find the right specialist for you</h1>
    <p>Browse our team of experienced doctors and book an appointment at a time that works for you.</p>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <form class="filter-bar" method="get" action="<?= BASE_URL ?>/doctors.php">
      <label class="field grow">
        <span>Search</span>
        <input type="text" name="q" placeholder="Search by doctor name..." value="<?php echo e($q); ?>">
      </label>
      <label class="field">
        <span>Department</span>
        <select name="department">
          <option value="">All departments</option>
          <?php foreach ($departments as $dep): ?>
            <option value="<?php echo (int)$dep['id']; ?>" <?php echo $deptId === (int)$dep['id'] ? 'selected' : ''; ?>><?php echo e($dep['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">
        <span>Specialization</span>
        <select name="specialization">
          <option value="">All specializations</option>
          <?php foreach ($specializations as $sp): ?>
            <option value="<?php echo e($sp); ?>" <?php echo $spec === $sp ? 'selected' : ''; ?>><?php echo e($sp); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="field" style="flex:0 0 auto; min-width:auto;">
        <span>&nbsp;</span>
        <button type="submit" class="btn btn-primary">Search</button>
      </div>
    </form>

    <?php if (count($doctors) === 0): ?>
      <div class="card empty-state">
        <div class="empty-icon"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></div>
        <h3>No doctors found</h3>
        <p>Try adjusting your filters or search term.</p>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/doctors.php">Clear filters</a>
      </div>
    <?php else: ?>
      <div class="doctors-grid">
        <?php foreach ($doctors as $doc): ?>
          <div class="doctor-card">
            <div class="doctor-photo">
              <img src="<?= BASE_URL ?>/assets/images/<?php echo e($doc['image'] ?: 'default-doctor.svg'); ?>" alt="<?php echo e($doc['name']); ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
              <div class="doc-placeholder" style="display:none;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              </div>
            </div>
            <div class="doctor-body">
              <span class="doctor-dept"><?php echo e($doc['department_name']); ?></span>
              <h3><?php echo e($doc['name']); ?></h3>
              <p class="doctor-spec"><?php echo e($doc['specialization']); ?><?php if ($doc['qualification']): ?> &middot; <?php echo e($doc['qualification']); ?><?php endif; ?></p>
              <?php if ($doc['bio']): ?>
                <p class="muted" style="font-size:0.84rem; line-height:1.7; margin-bottom:12px;"><?php echo e($doc['bio']); ?></p>
              <?php endif; ?>
              <div class="doctor-meta">
                <span>
                  <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2v6l4 2"/><circle cx="12" cy="12" r="9"/></svg>
                  <span><?php echo (int)$doc['experience_years']; ?>+ years experience</span>
                </span>
                <span>
                  <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                  <span><?php echo e($doc['days'] ?: 'Schedule not set'); ?></span>
                </span>
                <span>
                  <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                  <span><?php echo ($doc['start_time'] && $doc['end_time']) ? e(fmt_time($doc['start_time']) . ' - ' . fmt_time($doc['end_time'])) : 'Contact for timings'; ?></span>
                </span>
              </div>
            </div>
            <div class="card-actions">
              <a class="btn btn-primary btn-sm btn-block" href="<?= BASE_URL ?>/book_appointment.php?doctor_id=<?php echo (int)$doc['id']; ?>&department_id=<?php echo (int)$doc['department_id']; ?>">Book Appointment</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
