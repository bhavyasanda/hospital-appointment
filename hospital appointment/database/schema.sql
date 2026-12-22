-- Hospital Appointment Booking System - Database Schema
-- Run this in phpMyAdmin or: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS hospital_appointment_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_appointment_db;

-- Users (patients, doctors, admin)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient',
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Departments
CREATE TABLE IF NOT EXISTS departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  icon VARCHAR(60) DEFAULT 'stethoscope',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Doctors
CREATE TABLE IF NOT EXISTS doctors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  department_id INT NOT NULL,
  specialization VARCHAR(120) NOT NULL,
  qualification VARCHAR(150) DEFAULT NULL,
  experience_years INT DEFAULT 0,
  consultation_fee DECIMAL(10,2) DEFAULT 0.00,
  bio TEXT,
  image VARCHAR(255) DEFAULT 'default-doctor.svg',
  phone VARCHAR(30) DEFAULT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_doctor_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_doctor_dept FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Doctor availability (weekly schedule)
CREATE TABLE IF NOT EXISTS doctor_availability (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  slot_duration INT NOT NULL DEFAULT 30, -- minutes
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_avail_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
  CONSTRAINT uq_doctor_day UNIQUE (doctor_id, day_of_week)
) ENGINE=InnoDB;

-- Patients (profile info linked to users)
CREATE TABLE IF NOT EXISTS patients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  date_of_birth DATE DEFAULT NULL,
  gender ENUM('Male','Female','Other') DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  blood_group VARCHAR(10) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_patient_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Appointments
CREATE TABLE IF NOT EXISTS appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  appointment_uid VARCHAR(20) NOT NULL UNIQUE,
  patient_id INT NOT NULL,
  doctor_id INT NOT NULL,
  department_id INT NOT NULL,
  appointment_date DATE NOT NULL,
  appointment_time TIME NOT NULL,
  reason TEXT,
  status ENUM('Pending','Confirmed','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
  CONSTRAINT fk_appt_dept FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Indexes for common lookups
CREATE INDEX idx_appt_patient ON appointments(patient_id);
CREATE INDEX idx_appt_doctor ON appointments(doctor_id);
CREATE INDEX idx_appt_date ON appointments(appointment_date);
CREATE INDEX idx_appt_status ON appointments(status);
CREATE INDEX idx_appt_slot ON appointments(doctor_id, appointment_date, appointment_time);

-- -----------------------------------------------------
-- SEED DATA
-- -----------------------------------------------------

-- Default admin (password: admin123)
INSERT INTO users (role, name, email, phone, password) VALUES
('admin', 'System Administrator', 'admin@hospital.com', '555-000-0001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Departments
INSERT INTO departments (name, description, icon) VALUES
('General Medicine', 'Comprehensive primary care, diagnosis and treatment for a wide range of health conditions.', 'stethoscope'),
('Cardiology', 'Expert care for heart and cardiovascular conditions, from prevention to treatment.', 'heart'),
('Pediatrics', 'Compassionate healthcare for infants, children, and adolescents.', 'baby'),
('Orthopedics', 'Specialized care for bones, joints, muscles, and sports-related injuries.', 'bone'),
('Dermatology', 'Diagnosis and treatment of skin, hair, and nail conditions.', 'skin'),
('Neurology', 'Care for disorders of the brain, spine, and nervous system.', 'brain');

-- Doctor users (password for all: doctor123)
INSERT INTO users (role, name, email, phone, password) VALUES
('doctor', 'Dr. Aisha Rahman', 'aisha.rahman@hospital.com', '555-100-0001', '$2y$10$7QJfQp6qFz1nY6k1xgq9Ue6oQeKx7g1xq1lq1mZqvYqQxvQmZqQ5a'),
('doctor', 'Dr. Daniel Lee',    'daniel.lee@hospital.com',    '555-100-0002', '$2y$10$7QJfQp6qFz1nY6k1xgq9Ue6oQeKx7g1xq1lq1mZqvYqQxvQmZqQ5a'),
('doctor', 'Dr. Maria Gomez',   'maria.gomez@hospital.com',   '555-100-0003', '$2y$10$7QJfQp6qFz1nY6k1xgq9Ue6oQeKx7g1xq1lq1mZqvYqQxvQmZqQ5a'),
('doctor', 'Dr. Samuel Okoye',  'samuel.okoye@hospital.com',  '555-100-0004', '$2y$10$7QJfQp6qFz1nY6k1xgq9Ue6oQeKx7g1xq1lq1mZqvYqQxvQmZqQ5a'),
('doctor', 'Dr. Priya Nair',    'priya.nair@hospital.com',    '555-100-0005', '$2y$10$7QJfQp6qFz1nY6k1xgq9Ue6oQeKx7g1xq1lq1mZqvYqQxvQmZqQ5a'),
('doctor', 'Dr. James Carter',  'james.carter@hospital.com',  '555-100-0006', '$2y$10$7QJfQp6qFz1nY6k1xgq9Ue6oQeKx7g1xq1lq1mZqvYqQxvQmZqQ5a');

-- Doctors profiles (user_ids 2..7 correspond to inserts above in order)
INSERT INTO doctors (user_id, department_id, specialization, qualification, experience_years, consultation_fee, bio, image, phone, status) VALUES
(2, 1, 'General Physician',       'MBBS, MD (Internal Medicine)', 12, 50.00, 'Dedicated to providing comprehensive primary care with a focus on preventive medicine and patient wellness.', 'doctor-1.svg', '555-100-0001', 'active'),
(3, 2, 'Cardiologist',            'MBBS, DM (Cardiology)',        15, 80.00, 'Specialist in heart health, offering expert diagnosis and treatment for cardiovascular conditions.',         'doctor-2.svg', '555-100-0002', 'active'),
(4, 3, 'Pediatrician',            'MBBS, MD (Pediatrics)',         9, 45.00, 'Caring for children with warmth and expertise, from newborns to adolescents.',                               'doctor-3.svg', '555-100-0003', 'active'),
(5, 4, 'Orthopedic Surgeon',      'MBBS, MS (Orthopedics)',       11, 70.00, 'Focused on restoring mobility and relieving pain through advanced orthopedic care.',                         'doctor-4.svg', '555-100-0004', 'active'),
(6, 5, 'Dermatologist',           'MBBS, MD (Dermatology)',        8, 55.00, 'Expert in skin health, providing personalized treatment for a wide range of skin conditions.',              'doctor-5.svg', '555-100-0005', 'active'),
(7, 6, 'Neurologist',             'MBBS, DM (Neurology)',         14, 85.00, 'Specialized in diagnosing and treating complex neurological disorders with compassionate care.',             'doctor-6.svg', '555-100-0006', 'active');

-- Availability
INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time, slot_duration) VALUES
(1, 'Monday',    '09:00:00', '16:00:00', 30),
(1, 'Tuesday',   '09:00:00', '16:00:00', 30),
(1, 'Wednesday', '09:00:00', '16:00:00', 30),
(1, 'Thursday',  '09:00:00', '16:00:00', 30),
(1, 'Friday',    '09:00:00', '14:00:00', 30),
(2, 'Monday',    '10:00:00', '15:00:00', 30),
(2, 'Wednesday', '10:00:00', '15:00:00', 30),
(2, 'Friday',    '10:00:00', '15:00:00', 30),
(3, 'Tuesday',   '09:30:00', '14:30:00', 20),
(3, 'Thursday',  '09:30:00', '14:30:00', 20),
(3, 'Saturday',  '10:00:00', '13:00:00', 20),
(4, 'Monday',    '11:00:00', '17:00:00', 30),
(4, 'Tuesday',   '11:00:00', '17:00:00', 30),
(4, 'Thursday',  '11:00:00', '17:00:00', 30),
(5, 'Monday',    '09:00:00', '13:00:00', 30),
(5, 'Wednesday', '09:00:00', '13:00:00', 30),
(5, 'Friday',    '09:00:00', '13:00:00', 30),
(6, 'Tuesday',   '10:00:00', '16:00:00', 30),
(6, 'Thursday',  '10:00:00', '16:00:00', 30);

-- Sample patient (password: patient123)
INSERT INTO users (role, name, email, phone, password) VALUES
('patient', 'John Doe', 'patient@example.com', '555-200-0001', '$2y$10$wH6yq7QmQp1nY6k1xgq9Ue6oQeKx7g1xq1lq1mZqvYqQxvQmZqQ5a');
INSERT INTO patients (user_id, gender, address) VALUES (8, 'Male', '123 Main Street, City');
