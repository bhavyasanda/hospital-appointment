  </main>
  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-brand">
        <div class="brand brand-footer">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <path d="M12 5v14M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="5"/>
            </svg>
          </span>
          <span class="brand-name">CarePoint <small>Hospital</small></span>
        </div>
        <p>Compassionate, quality healthcare made accessible. Book appointments online and skip the queue.</p>
        <div class="footer-social">
          <span class="social-pill" aria-label="Phone">+1 (555) 010-CARE</span>
        </div>
      </div>
      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/index.php">Home</a></li>
          <li><a href="<?= BASE_URL ?>/about.php">About Us</a></li>
          <li><a href="<?= BASE_URL ?>/doctors.php">Our Doctors</a></li>
          <li><a href="<?= BASE_URL ?>/departments.php">Departments</a></li>
          <li><a href="<?= BASE_URL ?>/book_appointment.php">Book Appointment</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>For Patients</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/register.php">Patient Registration</a></li>
          <li><a href="<?= BASE_URL ?>/login.php">Patient Login</a></li>
          <li><a href="<?= BASE_URL ?>/patient/dashboard.php">My Dashboard</a></li>
          <li><a href="<?= BASE_URL ?>/contact.php">Contact Support</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contact</h4>
        <ul class="footer-contact">
          <li><span class="fc-label">Address</span>123 Wellness Avenue, Care City</li>
          <li><span class="fc-label">Phone</span>+1 (555) 010-CARE</li>
          <li><span class="fc-label">Email</span>info@carepoint.hospital</li>
          <li><span class="fc-label">Hours</span>Mon - Sat: 08:00 AM - 08:00 PM</li>
        </ul>
      </div>
    </div>
    <div class="container footer-bottom">
      <p>&copy; <?php echo date('Y'); ?> CarePoint Hospital. All rights reserved.</p>
      <p class="footer-note">Web-Based Hospital Appointment Booking System</p>
    </div>
  </footer>

  <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
  <?php if (!empty($extra_scripts)): foreach ($extra_scripts as $s): ?>
    <script src="<?php echo e($s); ?>"></script>
  <?php endforeach; endif; ?>
</body>
</html>
