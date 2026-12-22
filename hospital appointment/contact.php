<?php
$page_title = 'Contact Us - CarePoint Hospital';
require_once __DIR__ . '/includes/header.php';

$sent = false;
$errors = [];
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($name === '' || strlen($name) < 2) $errors[] = 'Please enter your full name.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($subject === '') $errors[] = 'Please enter a subject.';
    if ($message === '' || strlen($message) < 10) $errors[] = 'Please enter a message (at least 10 characters).';
    if (empty($errors)) {
        // For demo purposes we store message in session as a simple log and show success.
        // In production, this would send an email or store in DB.
        $log = $_SESSION['contact_messages'] ?? [];
        $log[] = ['name'=>$name,'email'=>$email,'phone'=>$phone,'subject'=>$subject,'message'=>$message,'date'=>date('Y-m-d H:i:s')];
        $_SESSION['contact_messages'] = $log;
        set_flash('success', 'Thank you! Your message has been received. We will get back to you soon.');
        redirect('/contact.php');
    }
}
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a><span class="sep">/</span><span>Contact</span></div>
    <p class="eyebrow"><span class="dot"></span>Contact Us</p>
    <h1>We're here to help</h1>
    <p>Have a question or need assistance with booking? Reach out to us and our team will be happy to help.</p>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <div class="contact-layout">
      <div class="card contact-info-card">
        <h2>Get in touch</h2>
        <p>Contact our front desk for appointment assistance, general inquiries, or support.</p>

        <div class="contact-item">
          <div class="contact-item-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 10c0 7-9 12-9 12S3 17 3 10a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
          </div>
          <div>
            <h4>Address</h4>
            <p>123 Wellness Avenue, Care City, HC 10001</p>
          </div>
        </div>
        <div class="contact-item">
          <div class="contact-item-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 014.15 12.81 19.79 19.79 0 011.11 4.14 2 2 0 013.09 2h3a2 2 0 012 1.72c.13 1 .37 1.98.72 2.92a2 2 0 01-.45 2.11L7.09 10a16 16 0 006.91 6.91l1.27-1.27a2 2 0 012.11-.45c.94.35 1.92.59 2.92.72A2 2 0 0122 17.92z"/></svg>
          </div>
          <div>
            <h4>Phone</h4>
            <p>+1 (555) 010-CARE<br>+1 (555) 010-2273</p>
          </div>
        </div>
        <div class="contact-item">
          <div class="contact-item-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16v16H4z" fill="none" opacity="0"/><path d="M22 6l-10 7L2 6"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg>
          </div>
          <div>
            <h4>Email</h4>
            <p>info@carepoint.hospital<br>appointments@carepoint.hospital</p>
          </div>
        </div>
        <div class="contact-item">
          <div class="contact-item-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
          </div>
          <div>
            <h4>Working Hours</h4>
            <p>Monday - Saturday: 08:00 AM - 08:00 PM<br>Sunday: Emergency only</p>
          </div>
        </div>
      </div>

      <div class="card form-card">
        <h2 style="font-family:'Fraunces',Georgia,serif;font-size:1.6rem;color:var(--blue-900);margin-bottom:6px;">Send us a message</h2>
        <p class="muted" style="margin-bottom:24px;font-size:0.92rem;">Fill out the form and we'll respond as soon as possible.</p>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error" style="margin-bottom:18px;">
            <span class="alert-icon">&#9432;</span>
            <span class="alert-text"><?php echo e(implode(' ', $errors)); ?></span>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/contact.php" novalidate>
          <div class="field-row">
            <label class="field">
              <span>Full name <b class="req">*</b></span>
              <input type="text" name="name" required value="<?php echo e($name); ?>" placeholder="Your name">
            </label>
            <label class="field">
              <span>Email address <b class="req">*</b></span>
              <input type="email" name="email" required value="<?php echo e($email); ?>" placeholder="you@example.com">
            </label>
          </div>
          <div class="field-row">
            <label class="field">
              <span>Phone (optional)</span>
              <input type="tel" name="phone" value="<?php echo e($phone); ?>" placeholder="+1 555 000 0000">
            </label>
            <label class="field">
              <span>Subject <b class="req">*</b></span>
              <input type="text" name="subject" required value="<?php echo e($subject); ?>" placeholder="How can we help?">
            </label>
          </div>
          <label class="field" style="margin-bottom:0;">
            <span>Message <b class="req">*</b></span>
            <textarea name="message" required placeholder="Write your message here..."><?php echo e($message); ?></textarea>
          </label>
          <div class="form-actions" style="border-top:none; padding-top:20px;">
            <span></span>
            <button type="submit" class="btn btn-primary">Send Message</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
