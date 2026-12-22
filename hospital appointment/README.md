# CarePoint - Web-Based Hospital Appointment Booking System

A complete, responsive hospital appointment booking website built with **HTML, CSS, JavaScript, PHP, and MySQL**.  
It includes separate **Patient, Doctor, and Admin** modules with secure login, real-time slot availability, and appointment management.

## Features

- Professional white & blue responsive UI (mobile/tablet/desktop)
- Patient registration, login, logout (secure password hashing)
- Doctor listing with department/specialization search & filters
- Appointment booking with:
  - department -> doctor -> date -> available slot flow
  - unique appointment ID generation (e.g. `APT-XXXXXXXX`)
  - double-booking prevention (slot conflict checks + DB transaction)
- Patient dashboard: profile, upcoming appointments, history, cancel, status
- Doctor dashboard: view bookings, patient details, update appointment status, manage weekly schedule
- Admin dashboard: manage doctors/departments, view patients, manage appointments, reports
- MySQL database schema with relationships and seed data
- Form validation + user-friendly success/error messages

## Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP (PDO)
- **Database:** MySQL

## Project Structure

```text
/config
  db.php                 # DB connection + safe demo seeding
/includes
  header.php             # Public header/nav
  footer.php             # Public footer
  functions.php          # Helpers (auth, flash, validation, formatting)
/assets
  /css/style.css         # Main responsive styles
  /js/main.js            # Nav/UI behavior
  /js/booking.js         # Booking page dynamic slots/validation
  /images/               # Doctor avatar SVGs
/actions
  book_appointment.php   # Booking handler (validates + prevents double booking)
  get_doctors.php        # AJAX: doctors by department
  get_slots.php          # AJAX: available slots for doctor/date
  cancel_appointment.php # Cancel appointment (authorized)
  update_appointment_status.php # Doctor/Admin status updates
/patient                 # Patient dashboard pages
/doctor                  # Doctor dashboard pages
/admin                   # Admin dashboard pages
/database
  schema.sql             # Database schema + seed data
index.php                # Home page
about.php
doctors.php
departments.php
book_appointment.php
appointment_success.php
contact.php
login.php
register.php
logout.php
```

## Setup (XAMPP/WAMP - Recommended)

1. **Copy the project** into your web server directory:
   - XAMPP: `C:\xampp\htdocs\hospital-appointment`
   - WAMP: `C:\wamp64\www\hospital-appointment`

2. **Start Apache and MySQL** from XAMPP/WAMP.

3. **Create/import the database**:
   - Open phpMyAdmin
   - Import `database/schema.sql`  
   (This creates `hospital_appointment_db`, tables, and demo data.)

4. **Configure DB credentials** (if needed):
   - Edit `config/db.php`
   - Default XAMPP settings:
     - host: `127.0.0.1`
     - db: `hospital_appointment_db`
     - user: `root`
     - pass: *(empty)*

5. **Open the site** in your browser:
   - `http://localhost/hospital-appointment/`

## Demo Login Accounts

> The app also auto-refreshes demo account passwords on first DB connection (for easy local setup).

- **Admin**
  - Email: `admin@hospital.com`
  - Password: `admin123`

- **Doctor**
  - Email: `aisha.rahman@hospital.com`
  - Password: `doctor123`

- **Patient**
  - Email: `patient@example.com`
  - Password: `patient123`

## Booking Flow (How it works)

1. Patient registers/logs in
2. Selects department and doctor
3. Chooses a date (slots load via AJAX from doctor schedule)
4. Picks an available time slot
5. Confirms booking
6. System generates a unique appointment ID and saves the record
7. Slot is blocked for other bookings (double-booking prevention)

## Notes for Academic Demo

- Use the Admin account to add/edit doctors, departments, and schedules.
- Use a Doctor account to confirm/complete appointments and manage availability.
- Use a Patient account to book, view, and cancel appointments.

## Security Notes

- Passwords are stored using PHP `password_hash()` / verified with `password_verify()`
- PDO prepared statements used for database queries
- Role-based session checks for patient/doctor/admin pages
- Basic server-side + client-side form validation included

## Troubleshooting

- **Login/DB error:** Make sure MySQL is running and `database/schema.sql` was imported.
- **Blank page / PHP error:** Enable PHP errors in your local environment or check Apache error logs.
- **Styles not loading:** Ensure the project is served via Apache (not opened as a plain file) so `/assets/...` paths resolve correctly.
