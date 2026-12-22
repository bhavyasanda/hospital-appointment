<?php
$page_title = 'About Us - CarePoint Hospital';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a><span class="sep">/</span><span>About</span></div>
    <p class="eyebrow"><span class="dot"></span>About CarePoint</p>
    <h1>Caring for your health, every step of the way</h1>
    <p>CarePoint Hospital is committed to providing compassionate, high-quality healthcare. Our online appointment booking system makes it easy for patients to connect with the right doctors without the wait.</p>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <div class="contact-layout">
      <div>
        <div class="card card-pad mb-24">
          <p class="eyebrow" style="margin-bottom:10px;"><span class="dot"></span>Our Mission</p>
          <h2 style="font-family:'Fraunces',Georgia,serif;font-size:1.7rem;color:var(--blue-900);margin-bottom:12px;">Patient-centered care you can trust</h2>
          <p class="muted" style="line-height:1.85; margin-bottom:14px;">We believe that accessing quality healthcare should be simple and stress-free. Our hospital brings together experienced specialists, modern facilities, and a patient-first approach to deliver the care you deserve.</p>
          <p class="muted" style="line-height:1.85;">With our web-based appointment booking system, patients can easily find doctors, check availability, and book appointments online &mdash; saving time and improving the overall care experience.</p>
        </div>
        <div class="card card-pad">
          <p class="eyebrow" style="margin-bottom:10px;"><span class="dot"></span>Our Vision</p>
          <h2 style="font-family:'Fraunces',Georgia,serif;font-size:1.7rem;color:var(--blue-900);margin-bottom:12px;">Making healthcare accessible for everyone</h2>
          <p class="muted" style="line-height:1.85;">We aim to bridge the gap between patients and healthcare providers through technology, ensuring that everyone can access timely medical care with confidence and convenience.</p>
        </div>
      </div>
      <div>
        <div class="card card-pad mb-24">
          <h3 style="font-size:1.1rem;color:var(--blue-900);margin-bottom:18px;font-weight:700;">Why patients choose CarePoint</h3>
          <div class="check-list" style="gap:16px;">
            <div class="benefit" style="padding:0;">
              <div class="benefit-icon"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div>
              <div><h3>Experienced Specialists</h3><p>Qualified doctors across multiple departments.</p></div>
            </div>
            <div class="benefit" style="padding:0;">
              <div class="benefit-icon"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
              <div><h3>Fast Online Booking</h3><p>Book appointments anytime without phone calls.</p></div>
            </div>
            <div class="benefit" style="padding:0;">
              <div class="benefit-icon"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V7l-8-4-8 4v5c0 6 8 10 8 10z"/></svg></div>
              <div><h3>Secure &amp; Confidential</h3><p>Your data is protected with secure systems.</p></div>
            </div>
            <div class="benefit" style="padding:0;">
              <div class="benefit-icon"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg></div>
              <div><h3>Patient Support</h3><p>Friendly support to help you every step of the way.</p></div>
            </div>
          </div>
        </div>
        <div class="card card-pad" style="background: linear-gradient(135deg, var(--blue-800), var(--blue-600)); color:#fff; border:none;">
          <h3 style="font-family:'Fraunces',Georgia,serif;font-size:1.5rem;margin-bottom:10px;">Need to see a doctor?</h3>
          <p style="color:#d7e8fb; margin-bottom:20px; line-height:1.7;">Book your appointment online in just a few clicks.</p>
          <a class="btn btn-white" href="<?= BASE_URL ?>/book_appointment.php">Book Appointment</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
