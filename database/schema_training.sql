-- Training Portal Schema (tr_* tables) inside existing omkoi_xaiot2027 database
-- Compatible with MySQL 8+ / MariaDB 10.4+ (XAMPP)

CREATE DATABASE IF NOT EXISTS omkoi_xaiot2027
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE omkoi_xaiot2027;

CREATE TABLE IF NOT EXISTS tr_users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(60) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  role ENUM('admin', 'speaker', 'staff') NOT NULL DEFAULT 'speaker',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tr_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_participants (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  student_code VARCHAR(20) NOT NULL,
  pin_code VARCHAR(10) NOT NULL,
  prefix VARCHAR(30) NOT NULL DEFAULT '',
  full_name VARCHAR(150) NOT NULL,
  class_level VARCHAR(40) NOT NULL DEFAULT 'ม.ปลาย',
  group_no TINYINT UNSIGNED NOT NULL DEFAULT 1,
  registration_source ENUM('imported', 'onsite') NOT NULL DEFAULT 'imported',
  status ENUM('registered', 'checked_in', 'completed') NOT NULL DEFAULT 'registered',
  checked_in_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tr_student_code (student_code),
  KEY idx_tr_part_group (group_no),
  KEY idx_tr_part_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_attendance (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  participant_id INT UNSIGNED NOT NULL,
  station_no TINYINT UNSIGNED NOT NULL COMMENT '0=ลงทะเบียน, 1-4=ฐานปฏิบัติการ',
  checked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  checked_by INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tr_att_part_station (participant_id, station_no),
  CONSTRAINT fk_tr_att_participant FOREIGN KEY (participant_id) REFERENCES tr_participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_quiz_questions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  station_no TINYINT UNSIGNED NOT NULL DEFAULT 1,
  station_label VARCHAR(160) NOT NULL,
  prompt TEXT NOT NULL,
  option_a VARCHAR(500) NOT NULL,
  option_b VARCHAR(500) NOT NULL,
  option_c VARCHAR(500) NOT NULL,
  option_d VARCHAR(500) NOT NULL,
  correct_option CHAR(1) NOT NULL,
  explanation TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tr_q_active_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_quiz_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  participant_id INT UNSIGNED NOT NULL,
  quiz_type ENUM('pretest', 'posttest') NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  total_questions TINYINT UNSIGNED NOT NULL,
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tr_attempt_part_type (participant_id, quiz_type),
  KEY idx_tr_attempt_type (quiz_type),
  CONSTRAINT fk_tr_attempt_participant FOREIGN KEY (participant_id) REFERENCES tr_participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_quiz_answers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  attempt_id BIGINT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  selected_option CHAR(1) NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_tr_ans_attempt (attempt_id),
  KEY idx_tr_ans_question (question_id),
  CONSTRAINT fk_tr_ans_attempt FOREIGN KEY (attempt_id) REFERENCES tr_quiz_attempts(id) ON DELETE CASCADE,
  CONSTRAINT fk_tr_ans_question FOREIGN KEY (question_id) REFERENCES tr_quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_evaluations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  anonymous_token CHAR(64) NULL DEFAULT NULL COMMENT 'One-way SHA256 hash to prevent duplicate & unlock cert anonymously',
  group_no TINYINT UNSIGNED NULL DEFAULT NULL,
  organization TINYINT UNSIGNED NOT NULL,
  learning TINYINT UNSIGNED NOT NULL,
  hands_on TINYINT UNSIGNED NOT NULL,
  overall TINYINT UNSIGNED NOT NULL,
  feedback VARCHAR(1000) NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tr_eval_anon_token (anonymous_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_certificates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  participant_id INT UNSIGNED NOT NULL,
  cert_no VARCHAR(50) NOT NULL,
  verify_token VARCHAR(64) NOT NULL,
  status ENUM('approved', 'revoked') NOT NULL DEFAULT 'approved',
  issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  issued_by INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tr_cert_participant (participant_id),
  UNIQUE KEY uniq_tr_cert_no (cert_no),
  UNIQUE KEY uniq_tr_cert_verify (verify_token),
  CONSTRAINT fk_tr_cert_participant FOREIGN KEY (participant_id) REFERENCES tr_participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_materials (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  station_no TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=ภาพรวม, 1-4=ฐานปฏิบัติการ',
  title VARCHAR(200) NOT NULL,
  description VARCHAR(500) NULL DEFAULT NULL,
  category ENUM('pdf', 'video', 'slide', 'code') NOT NULL DEFAULT 'pdf',
  file_path VARCHAR(500) NOT NULL,
  download_count INT UNSIGNED NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 1,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tr_mat_pub_sort (is_published, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_gallery (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(180) NOT NULL,
  caption VARCHAR(400) NULL DEFAULT NULL,
  file_path VARCHAR(500) NOT NULL,
  station_no TINYINT UNSIGNED NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 1,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tr_gal_pub_sort (is_published, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tr_settings (
  setting_key VARCHAR(64) NOT NULL,
  setting_value TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
