CREATE DATABASE IF NOT EXISTS omkoi_xaiot2027
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE omkoi_xaiot2027;

CREATE TABLE IF NOT EXISTS activity_evaluations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  organization TINYINT UNSIGNED NOT NULL DEFAULT 5,
  learning TINYINT UNSIGNED NOT NULL DEFAULT 5,
  hands_on TINYINT UNSIGNED NOT NULL DEFAULT 5,
  overall TINYINT UNSIGNED NOT NULL DEFAULT 5,
  feedback VARCHAR(1000) NULL,
  participant_name VARCHAR(150) NULL,
  participant_role VARCHAR(80) NULL,
  overall_rating TINYINT UNSIGNED NULL,
  content_rating TINYINT UNSIGNED NULL,
  hands_on_rating TINYINT UNSIGNED NULL,
  instructor_rating TINYINT UNSIGNED NULL,
  confidence_rating TINYINT UNSIGNED NULL,
  comment VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT chk_evaluation_organization CHECK (organization BETWEEN 1 AND 5),
  CONSTRAINT chk_evaluation_learning CHECK (learning BETWEEN 1 AND 5),
  CONSTRAINT chk_evaluation_hands_on CHECK (hands_on BETWEEN 1 AND 5),
  CONSTRAINT chk_evaluation_overall CHECK (overall BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS eval_questions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  question_text VARCHAR(255) NOT NULL,
  category VARCHAR(80) NOT NULL DEFAULT 'ความพึงพอใจโดยรวม',
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS eval_answers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  evaluation_id BIGINT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_eval_answers_eval (evaluation_id),
  KEY idx_eval_answers_question (question_id),
  CONSTRAINT chk_eval_answer_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_eval_answers_eval FOREIGN KEY (evaluation_id) REFERENCES activity_evaluations(id) ON DELETE CASCADE,
  CONSTRAINT fk_eval_answers_question FOREIGN KEY (question_id) REFERENCES eval_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO eval_questions (question_text, category, sort_order, is_active)
SELECT q.question_text, q.category, q.sort_order, 1
FROM (
  SELECT 'ความพึงพอใจโดยรวมต่อโครงการอบรมเชิงปฏิบัติการ' AS question_text, 'ความพึงพอใจโดยรวม' AS category, 1 AS sort_order
  UNION ALL
  SELECT 'ความชัดเจนและความน่าสนใจของเนื้อหาและสื่อการสอนทั้ง 4 ฐาน', 'เนื้อหาและสื่อการสอน', 2
  UNION ALL
  SELECT 'ความเหมาะสมของอุปกรณ์และกิจกรรมฝึกปฏิบัติจริง', 'อุปกรณ์และภาคปฏิบัติ', 3
  UNION ALL
  SELECT 'การถ่ายทอดความรู้และการดูแลของทีมวิทยากร LEQS', 'ทีมวิทยากร', 4
  UNION ALL
  SELECT 'ความมั่นใจในการนำความรู้ GLOBE xAIoT ไปประยุกต์ใช้จริง', 'การนำไปประยุกต์ใช้', 5
) q
WHERE NOT EXISTS (SELECT 1 FROM eval_questions);

CREATE TABLE IF NOT EXISTS workshop_quiz_results (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  quiz_type ENUM('pretest', 'posttest') NOT NULL,
  participant_name VARCHAR(150) NOT NULL,
  student_group TINYINT UNSIGNED NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  total_questions TINYINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT chk_quiz_student_group CHECK (student_group BETWEEN 1 AND 2)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS workshop_diagnostics (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  inspector_name VARCHAR(120) NOT NULL,
  subsystem ENUM('pump_box', 'sub_box', 'esp32_board', 'ball_valves', 'handysense_cloud') NOT NULL,
  test_status ENUM('ok', 'warning', 'fault', 'untested') NOT NULL,
  symptoms TEXT NOT NULL,
  action_notes TEXT NULL,
  safety_verified TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_devices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_code VARCHAR(40) NOT NULL,
  device_name VARCHAR(150) NOT NULL,
  zone_name VARCHAR(150) NOT NULL,
  api_key VARCHAR(120) NOT NULL,
  status ENUM('online', 'offline', 'maintenance') NOT NULL DEFAULT 'online',
  last_seen_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_sf_device_code (device_code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_sensor_readings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  temperature_c DECIMAL(5,2) NOT NULL,
  air_humidity_pct DECIMAL(5,2) NOT NULL,
  soil_moisture_pct DECIMAL(5,2) NOT NULL,
  light_klux DECIMAL(6,2) NOT NULL,
  recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sf_readings_dev_time (device_id, recorded_at),
  CONSTRAINT fk_sf_readings_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_switches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  channel_no TINYINT UNSIGNED NOT NULL,
  switch_name VARCHAR(120) NOT NULL,
  load_type VARCHAR(120) NOT NULL,
  control_mode ENUM('manual', 'auto', 'timer') NOT NULL DEFAULT 'manual',
  is_on TINYINT(1) NOT NULL DEFAULT 0,
  auto_sensor ENUM('soil', 'temp', 'humidity', 'light') NOT NULL DEFAULT 'soil',
  auto_min DECIMAL(6,2) NOT NULL DEFAULT 40.00,
  auto_max DECIMAL(6,2) NOT NULL DEFAULT 70.00,
  timer_start TIME NULL,
  timer_end TIME NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_dev_ch (device_id, channel_no),
  CONSTRAINT chk_sf_channel_no CHECK (channel_no BETWEEN 1 AND 4),
  CONSTRAINT fk_sf_switches_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_control_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  channel_no TINYINT UNSIGNED NOT NULL,
  action_source ENUM('web_manual', 'auto_rule', 'timer', 'esp32_sync') NOT NULL,
  new_state TINYINT(1) NOT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sf_logs_dev_time (device_id, created_at),
  CONSTRAINT fk_sf_logs_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO sf_devices (device_code, device_name, zone_name, api_key, status, last_seen_at)
VALUES (
  'OMKOI-GH01',
  'โรงเรือนเกษตรประณีต 1 (ร.ร.อมก๋อยวิทยาคม)',
  'แปลงสาธิต Smart Farm โรงเรียนอมก๋อยวิทยาคม',
  'OMKOI-SF-2027-KEY',
  'online',
  NOW()
);

INSERT IGNORE INTO sf_switches (device_id, channel_no, switch_name, load_type, control_mode, is_on, auto_sensor, auto_min, auto_max, timer_start, timer_end)
SELECT d.id, s.channel_no, s.switch_name, s.load_type, s.control_mode, s.is_on, s.auto_sensor, s.auto_min, s.auto_max, s.timer_start, s.timer_end
FROM sf_devices d
JOIN (
  SELECT 1 AS channel_no, 'ปั๊มน้ำหลัก' AS switch_name, 'Mitsubishi S-T12 Contactor' AS load_type, 'auto' AS control_mode, 0 AS is_on, 'soil' AS auto_sensor, 40.00 AS auto_min, 70.00 AS auto_max, NULL AS timer_start, NULL AS timer_end
  UNION ALL
  SELECT 2, 'วาล์วไฟฟ้าโซน 1', 'Motorized Ball Valve BV2012-32', 'auto', 0, 'soil', 45.00, 75.00, NULL, NULL
  UNION ALL
  SELECT 3, 'วาล์วไฟฟ้าโซน 2', 'Motorized Ball Valve BV2012-32', 'timer', 0, 'soil', 45.00, 75.00, '07:00:00', '07:15:00'
  UNION ALL
  SELECT 4, 'พัดลม / พ่นหมอก', 'Relay Ch4', 'auto', 0, 'temp', 28.00, 33.00, NULL, NULL
) s
WHERE d.device_code = 'OMKOI-GH01';

INSERT INTO sf_sensor_readings (device_id, temperature_c, air_humidity_pct, soil_moisture_pct, light_klux, recorded_at)
SELECT d.id, r.t, r.h, r.s, r.l, NOW() - INTERVAL r.mins MINUTE
FROM sf_devices d
JOIN (
  SELECT 110 AS mins, 20.60 AS t, 81.50 AS h, 64.20 AS s, 6.80 AS l
  UNION ALL SELECT 100, 21.10, 79.80, 63.60, 9.40
  UNION ALL SELECT 90,  21.90, 77.40, 62.80, 12.60
  UNION ALL SELECT 80,  22.80, 75.10, 61.90, 16.20
  UNION ALL SELECT 70,  23.70, 72.60, 60.80, 21.50
  UNION ALL SELECT 60,  24.60, 70.20, 59.40, 26.80
  UNION ALL SELECT 50,  25.50, 68.00, 58.10, 31.40
  UNION ALL SELECT 40,  26.30, 66.20, 56.90, 35.20
  UNION ALL SELECT 30,  26.90, 64.80, 55.80, 38.60
  UNION ALL SELECT 20,  27.20, 64.10, 55.20, 36.90
  UNION ALL SELECT 10,  26.80, 65.40, 56.40, 32.50
  UNION ALL SELECT 0,   26.20, 66.80, 57.60, 28.40
) r
WHERE d.device_code = 'OMKOI-GH01'
  AND NOT EXISTS (
    SELECT 1 FROM sf_sensor_readings sr WHERE sr.device_id = d.id
  );
