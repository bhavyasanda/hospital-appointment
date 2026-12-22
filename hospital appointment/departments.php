<?php
$page_title = 'Departments - CarePoint Hospital';
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$departments = $pdo->query("SELECT dep.*, (SELECT COUNT(*) FROM doctors d WHERE d.department_id=dep.id AND d.status='active') AS doctor_count FROM departments dep ORDER BY dep.name")->fetchAll();

function dep_icon_big(string $icon): string {
    $icons = [
        'stethoscope' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4v5a4 4 0 008 0V4"/><path d="M8 13v2a5 5 0 0010 0v-3"/><circle cx="18" cy="9" r="2"/><path d="M4 4h2M10 4h2"/></svg>',
        'heart' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.8 8.6a4.5 4.5 0 00-7.8-3L12 6.6l-1-1a4.5 4.5 0 00-7.8 3c0 1.4.6 2.7 1.6 3.6l7.2 7.2 7.2-7.2c1-.9 1.6-2.2 1.6-3.6z"/></svg>',
        'baby' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-6 8-6s8 2 8 6"/></svg>',
        'bone' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 10c.7-.7.7-1.9 0-2.6l-.4-.4a1.8 1.8 0 00-2.6 0 1.8 1.8 0 00-2.6 0l-4.4 4.4a1.8 1.8 0 000 2.6 1.8 1.8 0 000 2.6l.4.4c.7.7 1.9.7 2.6 0a1.8 1.8 0 002.6 0l4.4-4.4a1.8 1.8 0 000-2.6z"/></svg>',
        'skin' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3c-4.5 0-7 3.8-7 7.2 0 4.7 3.5 8.8 7 10.8 3.5-2 7-6.1 7-10.8C19 6.8 16.5 3 12 3z"/></svg>',
        'brain' => '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9.5 2a3.5 3.5 0 00-3.2 5A3.5 3.5 0 004 13.5 3.5 3.5 0 007.5 18H9V6.5M14.5 2a3.5 3.5 0 013.2 5 3.5 3.5 0 012.3 6.5A3.5 3.5 0 0116.5 18H15V6.5M9 6.5A2.5 2.5 0 0112 4a2.5 2.5 0 013 2.5V18a2 2 0 01-2 2h-2a2 2 0 01-2-2V6.5z"/></svg>',
    ];
    return $icons[$icon] ?? $icons['stethoscope'];
}
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a><span class="sep">/</span><span>Departments</span></div>
    <p class="eyebrow"><span class="dot"></span>Departments</p>
    <h1>Our medical departments</h1>
    <p>Explore our specialized departments and find the right care for your needs.</p>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <div class="services-grid">
      <?php foreach ($departments as $dep): ?>
        <div class="service-card">
          <div class="service-icon"><?php echo dep_icon_big($dep['icon'] ?? 'stethoscope'); ?></div>
          <h3><?php echo e($dep['name']); ?></h3>
          <p><?php echo e($dep['description'] ?: 'Quality care from our experienced specialists.'); ?></p>
          <p class="muted" style="font-size:0.8rem; margin-top:12px;"><?php echo (int)$dep['doctor_count']; ?> doctor<?php echo ((int)$dep['doctor_count'] === 1) ? '' : 's'; ?> available</p>
          <div style="display:flex; gap:14px; margin-top:16px; flex-wrap:wrap;">
            <a class="service-link" href="<?= BASE_URL ?>/doctors.php?department=<?php echo (int)$dep['id']; ?>">View doctors <span aria-hidden="true">&rarr;</span></a>
            <a class="service-link" href="<?= BASE_URL ?>/book_appointment.php?department_id=<?php echo (int)$dep['id']; ?>">Book appointment <span aria-hidden="true">&rarr;</span></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="cta-banner" style="padding-top:0;">
  <div class="container">
    <div class="cta-box">
      <div class="cta-copy">
        <h2>Not sure which department to choose?</h2>
        <p>Start with our General Medicine department and our doctors will guide you to the right specialist.</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn-white" href="<?= BASE_URL ?>/book_appointment.php">Book an Appointment</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
