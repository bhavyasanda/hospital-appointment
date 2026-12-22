<?php
$page_title = 'CarePoint Hospital - Book Your Doctor Online';
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$departments = $pdo->query("SELECT * FROM departments ORDER BY name LIMIT 6")->fetchAll();
$doctors = $pdo->query("SELECT d.id, u.name, d.specialization, d.image, d.experience_years, d.qualification, dep.name AS department_name,
    (SELECT GROUP_CONCAT(day_of_week ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') SEPARATOR ', ') FROM doctor_availability da WHERE da.doctor_id=d.id AND da.is_active=1) AS days,
    (SELECT MIN(start_time) FROM doctor_availability da WHERE da.doctor_id=d.id AND da.is_active=1) AS start_time,
    (SELECT MAX(end_time) FROM doctor_availability da WHERE da.doctor_id=d.id AND da.is_active=1) AS end_time
    FROM doctors d
    JOIN users u ON u.id=d.user_id
    JOIN departments dep ON dep.id=d.department_id
    WHERE d.status='active'
    ORDER BY d.id LIMIT 3")->fetchAll();

$doctorCount = (int)$pdo->query("SELECT COUNT(*) FROM doctors WHERE status='active'")->fetchColumn();
$deptCount = (int)$pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$patientCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='patient'")->fetchColumn();

function dept_icon(string $icon): string {
    $icons = [
        'stethoscope' => '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4.8 2.3A.3.3 0 105 2a.3.3 0 00-.2.3v1.3a5 5 0 0010 0V2.3a.3.3 0 10-.6 0v1.3a4.4 4.4 0 01-8.8 0V2.3z" transform="translate(2 2)"/><path d="M8 15v1a4 4 0 008 0v-3"/><circle cx="18" cy="10" r="2"/></svg>',
        'heart' => '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.8 8.6a4.5 4.5 0 00-7.8-3L12 6.6l-1-1a4.5 4.5 0 00-7.8 3c0 1.4.6 2.7 1.6 3.6l7.2 7.2 7.2-7.2c1-.9 1.6-2.2 1.6-3.6z"/></svg>',
        'baby' => '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.5-6 8-6s8 2 8 6"/><path d="M9 8h.01M15 8h.01M10 11c.7.6 1.3.9 2 .9s1.3-.3 2-.9"/></svg>',
        'bone' => '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 10c.7-.7.7-1.9 0-2.6l-.4-.4a1.8 1.8 0 00-2.6 0 1.8 1.8 0 00-2.6 0l-4.4 4.4a1.8 1.8 0 000 2.6 1.8 1.8 0 000 2.6l.4.4c.7.7 1.9.7 2.6 0a1.8 1.8 0 002.6 0l4.4-4.4a1.8 1.8 0 000-2.6z"/></svg>',
        'skin' => '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3c-4.5 0-7 3.8-7 7.2 0 4.7 3.5 8.8 7 10.8 3.5-2 7-6.1 7-10.8C19 6.8 16.5 3 12 3z"/><path d="M9 12c.5-1 1.5-1.5 3-1.5s2.5.5 3 1.5"/></svg>',
        'brain' => '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9.5 2a3.5 3.5 0 00-3.2 5A3.5 3.5 0 004 13.5 3.5 3.5 0 007.5 18H9V6.5M14.5 2a3.5 3.5 0 013.2 5 3.5 3.5 0 012.3 6.5A3.5 3.5 0 0116.5 18H15V6.5M9 6.5A2.5 2.5 0 0112 4a2.5 2.5 0 013 2.5V18a2 2 0 01-2 2h-2a2 2 0 01-2-2V6.5z"/></svg>',
    ];
    return $icons[$icon] ?? $icons['stethoscope'];
}
?>

<section class="hero container">
  <div class="hero-copy">
    <p class="eyebrow"><span class="dot"></span>Trusted care, made simple</p>
    <h1>Hospital Appointment <span class="ink">Booking System</span></h1>
    <p class="hero-lead">Book Your Doctor Online and Skip the Queue. Choose a specialist, pick a convenient time slot, and manage your visits &mdash; all in one secure place.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= BASE_URL ?>/book_appointment.php">Book Appointment</a>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/doctors.php">Find a Doctor</a>
    </div>
    <div class="trust-row">
      <div class="trust-item"><strong><?php echo $doctorCount; ?>+</strong><span>Expert Doctors</span></div>
      <div class="trust-divider"></div>
      <div class="trust-item"><strong><?php echo $deptCount; ?>+</strong><span>Departments</span></div>
      <div class="trust-divider"></div>
      <div class="trust-item"><strong>24/7</strong><span>Online Booking</span></div>
    </div>
  </div>
  <div class="hero-panel" aria-hidden="true">
    <div class="panel-card">
      <div class="panel-head">
        <span class="panel-title">Easy Appointment Booking</span>
        <span class="panel-badge">Online</span>
      </div>
      <ul class="schedule-mock">
        <li><span class="time-pill">Step 1</span><span class="sched-info"><b>Choose a Department</b><small>Find the right specialty</small></span><span class="status-dot ok"></span></li>
        <li><span class="time-pill">Step 2</span><span class="sched-info"><b>Select Your Doctor</b><small>Browse expert profiles</small></span><span class="status-dot ok"></span></li>
        <li><span class="time-pill">Step 3</span><span class="sched-info"><b>Pick Date &amp; Time</b><small>See real-time availability</small></span><span class="status-dot pending"></span></li>
        <li><span class="time-pill">Step 4</span><span class="sched-info"><b>Get Confirmation</b><small>Instant appointment ID</small></span><span class="status-dot ok"></span></li>
      </ul>
      <div class="panel-foot">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
        <span>Average booking time: under 2 minutes</span>
      </div>
    </div>
  </div>
</section>

<section class="features container" aria-label="Highlights">
  <div class="feature">
    <div class="feature-icon">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    </div>
    <h3>Qualified Doctors</h3>
    <p>Experienced specialists across multiple departments, dedicated to your care.</p>
  </div>
  <div class="feature">
    <div class="feature-icon">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
    </div>
    <h3>Easy Scheduling</h3>
    <p>View real-time availability and book a slot that fits your schedule.</p>
  </div>
  <div class="feature">
    <div class="feature-icon">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V7l-8-4-8 4v5c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
    </div>
    <h3>Secure &amp; Reliable</h3>
    <p>Your information is protected with secure login and safe data handling.</p>
  </div>
</section>
<section class="section section-alt" id="services">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="dot"></span>Our Services</p>
      <h2>Quality healthcare for you and your family</h2>
      <p class="section-lead">We offer a wide range of medical services to keep you healthy at every stage of life.</p>
    </div>
    <div class="services-grid">
      <div class="service-card">
        <div class="service-icon">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
        </div>
        <h3>General Checkup</h3>
        <p>Comprehensive health assessments and preventive care to keep you feeling your best.</p>
        <a class="service-link" href="<?= BASE_URL ?>/book_appointment.php">Book now <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div class="service-card">
        <div class="service-icon">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.8 8.6a4.5 4.5 0 00-7.8-3L12 6.6l-1-1a4.5 4.5 0 00-7.8 3c0 1.4.6 2.7 1.6 3.6l7.2 7.2 7.2-7.2c1-.9 1.6-2.2 1.6-3.6z"/></svg>
        </div>
        <h3>Cardiology</h3>
        <p>Expert heart care including diagnosis, treatment, and ongoing cardiovascular support.</p>
        <a class="service-link" href="<?= BASE_URL ?>/book_appointment.php">Book now <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div class="service-card">
        <div class="service-icon">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="7" r="3"/><path d="M5 21v-2a4 4 0 014-4h6a4 4 0 014 4v2"/><path d="M9 11l3 3 3-3"/></svg>
        </div>
        <h3>Pediatric Care</h3>
        <p>Gentle, specialized care for children from infancy through adolescence.</p>
        <a class="service-link" href="<?= BASE_URL ?>/book_appointment.php">Book now <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div class="service-card">
        <div class="service-icon">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
        </div>
        <h3>Orthopedics</h3>
        <p>Treatment for bone, joint, and muscle conditions to help you move comfortably.</p>
        <a class="service-link" href="<?= BASE_URL ?>/book_appointment.php">Book now <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div class="service-card">
        <div class="service-icon">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.5"/></svg>
        </div>
        <h3>Dermatology</h3>
        <p>Personalized care for skin, hair, and nail health from experienced dermatologists.</p>
        <a class="service-link" href="<?= BASE_URL ?>/book_appointment.php">Book now <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div class="service-card">
        <div class="service-icon">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2a7 7 0 017 7c0 2.5-1.2 4.5-3 5.7V17a2 2 0 01-2 2h-4a2 2 0 01-2-2v-2.3C6.2 13.5 5 11.5 5 9a7 7 0 017-7z"/><path d="M9 21h6"/></svg>
        </div>
        <h3>Neurology</h3>
        <p>Advanced diagnosis and care for conditions affecting the brain and nervous system.</p>
        <a class="service-link" href="<?= BASE_URL ?>/book_appointment.php">Book now <span aria-hidden="true">&rarr;</span></a>
      </div>
    </div>
  </div>
</section>

<section class="section" id="departments-preview">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="dot"></span>Departments</p>
      <h2>Specialized departments under one roof</h2>
      <p class="section-lead">Find the right department for your health needs and book an appointment with ease.</p>
    </div>
    <div class="services-grid">
      <?php foreach ($departments as $dep): ?>
        <div class="service-card">
          <div class="service-icon"><?php echo dept_icon($dep['icon'] ?? 'stethoscope'); ?></div>
          <h3><?php echo e($dep['name']); ?></h3>
          <p><?php echo e($dep['description'] ?: 'Quality care from our experienced specialists.'); ?></p>
          <a class="service-link" href="<?= BASE_URL ?>/doctors.php?department=<?php echo (int)$dep['id']; ?>">View doctors <span aria-hidden="true">&rarr;</span></a>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="center mt-32">
      <a class="btn btn-outline" href="<?= BASE_URL ?>/departments.php">View All Departments</a>
    </div>
  </div>
</section>
<section class="section section-alt" id="doctors-preview">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="dot"></span>Our Doctors</p>
      <h2>Meet our experienced specialists</h2>
      <p class="section-lead">Our team of qualified doctors is here to provide you with the best medical care.</p>
    </div>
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
            <div class="doctor-meta">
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
            <a class="btn btn-primary btn-sm btn-block" href="<?= BASE_URL ?>/book_appointment.php?doctor_id=<?php echo (int)$doc['id']; ?>">Book Appointment</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="center mt-32">
      <a class="btn btn-outline" href="<?= BASE_URL ?>/doctors.php">View All Doctors</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow"><span class="dot"></span>Why Choose Us</p>
      <h2>Healthcare made simple and accessible</h2>
      <p class="section-lead">Our online appointment system saves you time and makes managing your healthcare effortless.</p>
    </div>
    <div class="benefits-grid">
      <div class="benefit">
        <div class="benefit-icon">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
        </div>
        <div>
          <h3>Save Time, Skip the Queue</h3>
          <p>Book your appointment online in minutes and avoid long waiting times at the hospital.</p>
        </div>
      </div>
      <div class="benefit">
        <div class="benefit-icon">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M9 16l2 2 4-4"/></svg>
        </div>
        <div>
          <h3>Real-Time Availability</h3>
          <p>See available time slots instantly and choose the one that works best for you.</p>
        </div>
      </div>
      <div class="benefit">
        <div class="benefit-icon">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V7l-8-4-8 4v5c0 6 8 10 8 10z"/></svg>
        </div>
        <div>
          <h3>Secure Patient Records</h3>
          <p>Your personal and medical information is kept safe with secure login and data protection.</p>
        </div>
      </div>
      <div class="benefit">
        <div class="benefit-icon">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>
        </div>
        <div>
          <h3>Easy Appointment Management</h3>
          <p>View your upcoming visits, check appointment history, and cancel when needed — all from your dashboard.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="cta-banner">
  <div class="container">
    <div class="cta-box">
      <div class="cta-copy">
        <h2>Ready to book your visit?</h2>
        <p>Take the first step toward better health. Schedule an appointment with one of our specialists today.</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn-white" href="<?= BASE_URL ?>/book_appointment.php">Book an Appointment</a>
        <a class="btn btn-outline-white" href="<?= BASE_URL ?>/contact.php">Contact Us</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
