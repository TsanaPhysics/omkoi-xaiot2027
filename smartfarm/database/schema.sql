CREATE DATABASE IF NOT EXISTS omkoi_xaiot2027
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE omkoi_xaiot2027;

CREATE TABLE IF NOT EXISTS sf_admin_users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(64) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(120) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_sf_admin_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_devices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_code VARCHAR(40) NOT NULL,
  device_name VARCHAR(150) NOT NULL,
  zone_name VARCHAR(150) NOT NULL,
  location_note VARCHAR(255) NULL,
  api_key VARCHAR(120) NOT NULL,
  status ENUM('online', 'offline', 'maintenance') NOT NULL DEFAULT 'online',
  comm_protocol ENUM('wifi_http', 'lorawan', 'rs485_gateway') NOT NULL DEFAULT 'wifi_http',
  lorawan_dev_eui VARCHAR(32) NULL,
  interlock_enabled TINYINT(1) NOT NULL DEFAULT 1,
  valve_delay_sec SMALLINT UNSIGNED NOT NULL DEFAULT 25,
  max_runtime_min SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  offline_timeout_min SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  crop_profile_key VARCHAR(40) NOT NULL DEFAULT 'lettuce_highland',
  last_seen_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_sf_device_code (device_code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_sensors (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  sensor_key VARCHAR(60) NOT NULL,
  sensor_name VARCHAR(120) NOT NULL,
  sensor_type ENUM('temp', 'humidity', 'soil', 'soil_deep', 'light', 'ph', 'ec', 'leaf_wetness', 'rssi', 'custom') NOT NULL DEFAULT 'custom',
  unit VARCHAR(32) NOT NULL DEFAULT '',
  pin_label VARCHAR(64) NOT NULL DEFAULT '',
  min_threshold DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  max_threshold DECIMAL(8,2) NOT NULL DEFAULT 100.00,
  valid_min DECIMAL(8,2) NULL,
  valid_max DECIMAL(8,2) NULL,
  fault_status ENUM('ok', 'fault') NOT NULL DEFAULT 'ok',
  cal_gain DECIMAL(8,4) NOT NULL DEFAULT 1.0000,
  cal_offset DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
  last_calibrated_at TIMESTAMP NULL,
  calibrated_by VARCHAR(80) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_dev_sensor (device_id, sensor_key),
  CONSTRAINT fk_sf_sensors_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_switches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  channel_no TINYINT UNSIGNED NOT NULL,
  switch_name VARCHAR(120) NOT NULL,
  load_type VARCHAR(120) NOT NULL,
  gpio_pin VARCHAR(32) NOT NULL DEFAULT '',
  switch_role ENUM('pump', 'valve', 'fan', 'mist', 'other') NOT NULL DEFAULT 'other',
  control_mode ENUM('manual', 'auto', 'timer') NOT NULL DEFAULT 'manual',
  is_on TINYINT(1) NOT NULL DEFAULT 0,
  activated_at TIMESTAMP NULL,
  vpd_guard_enabled TINYINT(1) NOT NULL DEFAULT 0,
  auto_sensor_key VARCHAR(60) NOT NULL DEFAULT 'soil_moisture_pct',
  auto_min DECIMAL(8,2) NOT NULL DEFAULT 40.00,
  auto_max DECIMAL(8,2) NOT NULL DEFAULT 70.00,
  timer_start TIME NULL,
  timer_end TIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_dev_ch (device_id, channel_no),
  CONSTRAINT fk_sf_switches_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_sensor_readings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  temperature_c DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  air_humidity_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  soil_moisture_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  light_klux DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  vpd_kpa DECIMAL(5,2) NULL,
  values_json TEXT NULL,
  source ENUM('esp32', 'web_sim', 'seed') NOT NULL DEFAULT 'esp32',
  recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sf_readings_dev_time (device_id, recorded_at),
  CONSTRAINT fk_sf_readings_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_control_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  channel_no TINYINT UNSIGNED NOT NULL,
  action_source ENUM('web_manual', 'auto_rule', 'timer', 'esp32_sync', 'admin_crud', 'failsafe_interlock', 'failsafe_runtime', 'sensor_fault', 'vpd_guard') NOT NULL,
  new_state TINYINT(1) NOT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sf_logs_dev_time (device_id, created_at),
  CONSTRAINT fk_sf_logs_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_calibration_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sensor_id INT UNSIGNED NOT NULL,
  old_gain DECIMAL(8,4) NOT NULL,
  old_offset DECIMAL(8,4) NOT NULL,
  new_gain DECIMAL(8,4) NOT NULL,
  new_offset DECIMAL(8,4) NOT NULL,
  calibrated_by VARCHAR(80) NOT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sf_cal_sensor_time (sensor_id, created_at),
  CONSTRAINT fk_sf_cal_sensor FOREIGN KEY (sensor_id) REFERENCES sf_sensors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_alert_settings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  telegram_enabled TINYINT(1) NOT NULL DEFAULT 0,
  telegram_bot_token VARCHAR(255) NULL,
  telegram_chat_id VARCHAR(120) NULL,
  line_oa_enabled TINYINT(1) NOT NULL DEFAULT 0,
  line_channel_token VARCHAR(255) NULL,
  line_target_id VARCHAR(120) NULL,
  webhook_enabled TINYINT(1) NOT NULL DEFAULT 0,
  webhook_url VARCHAR(255) NULL,
  alert_cooldown_min SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_sf_alert_dev (device_id),
  CONSTRAINT fk_sf_alert_settings_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_alerts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  severity ENUM('info', 'warning', 'critical') NOT NULL DEFAULT 'warning',
  alert_type VARCHAR(40) NOT NULL,
  message TEXT NOT NULL,
  delivery_status VARCHAR(120) NOT NULL DEFAULT 'in-app only',
  is_acknowledged TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sf_alerts_dev_time (device_id, created_at),
  CONSTRAINT fk_sf_alerts_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sf_snapshots (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  caption VARCHAR(255) NOT NULL DEFAULT '',
  temp_c DECIMAL(5,2) NULL,
  soil_pct DECIMAL(5,2) NULL,
  vpd_kpa DECIMAL(5,3) NULL,
  captured_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sf_snapshots_dev_time (device_id, captured_at),
  CONSTRAINT fk_sf_snapshots_device FOREIGN KEY (device_id) REFERENCES sf_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO sf_admin_users (username, password_hash, display_name)
VALUES (
  'admin',
  '$2y$10$n0Ewbq2Phds6OZoPReyLL.iToCVFj3REl1ZUJaq.XthD79tDY3Rwq',
  'ผู้ดูแลระบบ Smart Farm ร.ร.อมก๋อยวิทยาคม'
);

INSERT IGNORE INTO sf_devices (device_code, device_name, zone_name, location_note, api_key, status, interlock_enabled, valve_delay_sec, max_runtime_min, offline_timeout_min, crop_profile_key, last_seen_at)
VALUES (
  'OMKOI-GH01',
  'โรงเรือนเกษตรประณีต 1 (ร.ร.อมก๋อยวิทยาคม)',
  'แปลงสาธิต Smart Farm โรงเรียนอมก๋อยวิทยาคม',
  'ติดกับศูนย์นวัตกรรมและเทคโนโลยีเพื่อการศึกษา อ.อมก๋อย จ.เชียงใหม่',
  'OMKOI-SF-2027-KEY',
  'online',
  1,
  25,
  15,
  5,
  'lettuce_highland',
  NOW()
);

INSERT IGNORE INTO sf_sensors (device_id, sensor_key, sensor_name, sensor_type, unit, pin_label, min_threshold, max_threshold, valid_min, valid_max, fault_status, cal_gain, cal_offset, is_active, sort_order)
SELECT d.id, s.sensor_key, s.sensor_name, s.sensor_type, s.unit, s.pin_label, s.min_threshold, s.max_threshold, s.valid_min, s.valid_max, 'ok', s.cal_gain, s.cal_offset, s.is_active, s.sort_order
FROM sf_devices d
JOIN (
  SELECT 'temperature_c' AS sensor_key, 'อุณหภูมิอากาศ' AS sensor_name, 'temp' AS sensor_type, '°C' AS unit, 'GPIO4 (DHT22)' AS pin_label, 16.00 AS min_threshold, 26.00 AS max_threshold, -5.00 AS valid_min, 60.00 AS valid_max, 1.0000 AS cal_gain, 0.0000 AS cal_offset, 1 AS is_active, 1 AS sort_order
  UNION ALL
  SELECT 'air_humidity_pct', 'ความชื้นสัมพัทธ์อากาศ', 'humidity', '%RH', 'GPIO4 (DHT22)', 55.00, 80.00, 1.00, 100.00, 1.0000, 0.0000, 1, 2
  UNION ALL
  SELECT 'soil_moisture_pct', 'ความชื้นดิน', 'soil', '%', 'GPIO34 (ADC)', 50.00, 75.00, 1.00, 100.00, 1.0000, 0.0000, 1, 3
  UNION ALL
  SELECT 'light_klux', 'ความเข้มแสง', 'light', 'kLux', 'I2C 0x23 (BH1750)', 8.00, 38.00, 0.00, 150.00, 1.0000, 0.0000, 1, 4
  UNION ALL
  SELECT 'soil_ph', 'ความเป็นกรด-ด่างดิน', 'ph', 'pH', 'RS485 Modbus', 5.80, 6.80, 3.00, 10.00, 1.0000, 0.0000, 1, 5
) s
WHERE d.device_code = 'OMKOI-GH01';

INSERT IGNORE INTO sf_switches (device_id, channel_no, switch_name, load_type, gpio_pin, switch_role, control_mode, is_on, vpd_guard_enabled, auto_sensor_key, auto_min, auto_max, timer_start, timer_end, is_active)
SELECT d.id, s.channel_no, s.switch_name, s.load_type, s.gpio_pin, s.switch_role, s.control_mode, s.is_on, s.vpd_guard_enabled, s.auto_sensor_key, s.auto_min, s.auto_max, s.timer_start, s.timer_end, 1
FROM sf_devices d
JOIN (
  SELECT 1 AS channel_no, 'ปั๊มน้ำหลัก' AS switch_name, 'Mitsubishi S-T12 Contactor' AS load_type, 'GPIO26' AS gpio_pin, 'pump' AS switch_role, 'auto' AS control_mode, 0 AS is_on, 0 AS vpd_guard_enabled, 'soil_moisture_pct' AS auto_sensor_key, 50.00 AS auto_min, 75.00 AS auto_max, NULL AS timer_start, NULL AS timer_end
  UNION ALL
  SELECT 2, 'วาล์วไฟฟ้าโซน 1', 'Motorized Ball Valve BV2012-32', 'GPIO27', 'valve', 'auto', 0, 0, 'soil_moisture_pct', 50.00, 75.00, NULL, NULL
  UNION ALL
  SELECT 3, 'วาล์วไฟฟ้าโซน 2', 'Motorized Ball Valve BV2012-32', 'GPIO14', 'valve', 'timer', 0, 0, 'soil_moisture_pct', 50.00, 75.00, '07:00:00', '07:15:00'
  UNION ALL
  SELECT 4, 'พัดลม / พ่นหมอก', 'Relay Ch4 (HKE 5V)', 'GPIO12', 'fan', 'auto', 0, 1, 'temperature_c', 22.00, 26.00, NULL, NULL
) s
WHERE d.device_code = 'OMKOI-GH01';

INSERT INTO sf_sensor_readings (device_id, temperature_c, air_humidity_pct, soil_moisture_pct, light_klux, vpd_kpa, values_json, source, recorded_at)
SELECT
  d.id,
  r.t,
  r.h,
  r.s,
  r.l,
  r.vpd,
  CONCAT('{"temperature_c":', r.t, ',"air_humidity_pct":', r.h, ',"soil_moisture_pct":', r.s, ',"light_klux":', r.l, ',"soil_ph":', r.ph, '}'),
  'seed',
  NOW() - INTERVAL r.mins MINUTE
FROM sf_devices d
JOIN (
  SELECT 110 AS mins, 20.60 AS t, 81.50 AS h, 64.20 AS s, 6.80 AS l,  0.45 AS vpd, 6.30 AS ph
  UNION ALL SELECT 100, 21.10, 79.80, 63.60,  9.40, 0.51, 6.30
  UNION ALL SELECT 90,  21.90, 77.40, 62.80, 12.60, 0.59, 6.32
  UNION ALL SELECT 80,  22.80, 75.10, 61.90, 16.20, 0.69, 6.31
  UNION ALL SELECT 70,  23.70, 72.60, 60.80, 21.50, 0.80, 6.29
  UNION ALL SELECT 60,  24.60, 70.20, 59.40, 26.80, 0.92, 6.28
  UNION ALL SELECT 50,  25.50, 68.00, 58.10, 31.40, 1.04, 6.28
  UNION ALL SELECT 40,  26.30, 66.20, 56.90, 35.20, 1.15, 6.27
  UNION ALL SELECT 30,  26.90, 64.80, 55.80, 38.60, 1.25, 6.26
  UNION ALL SELECT 20,  27.20, 64.10, 55.20, 36.90, 1.29, 6.27
  UNION ALL SELECT 10,  26.80, 65.40, 56.40, 32.50, 1.22, 6.29
  UNION ALL SELECT 0,   26.20, 66.80, 57.60, 28.40, 1.13, 6.30
) r
WHERE d.device_code = 'OMKOI-GH01'
  AND NOT EXISTS (
    SELECT 1 FROM sf_sensor_readings sr WHERE sr.device_id = d.id
  );

INSERT IGNORE INTO sf_devices (device_code, device_name, zone_name, location_note, api_key, status, comm_protocol, lorawan_dev_eui, interlock_enabled, valve_delay_sec, max_runtime_min, offline_timeout_min, crop_profile_key, last_seen_at)
VALUES (
  'OMKOI-CF01',
  'สวนกาแฟอะราบิกา 1 (วนเกษตร LoRaWAN)',
  'แปลงกาแฟอะราบิกาใต้ร่มเงา อ.อมก๋อย',
  'แปลงกาแฟอะราบิกาวนเกษตรพื้นที่สูง อ.อมก๋อย จ.เชียงใหม่',
  'OMKOI-CF-2027-KEY',
  'online',
  'lorawan',
  '70B3D57ED006CF01',
  1,
  25,
  15,
  15,
  'arabica_coffee_agroforestry',
  NOW()
);

INSERT IGNORE INTO sf_sensors (device_id, sensor_key, sensor_name, sensor_type, unit, pin_label, min_threshold, max_threshold, valid_min, valid_max, fault_status, cal_gain, cal_offset, is_active, sort_order)
SELECT d.id, s.sensor_key, s.sensor_name, s.sensor_type, s.unit, s.pin_label, s.min_threshold, s.max_threshold, s.valid_min, s.valid_max, 'ok', 1.0000, 0.0000, 1, s.sort_order
FROM sf_devices d
JOIN (
  SELECT 'temperature_c' AS sensor_key, 'อุณหภูมิใต้ร่มเงา' AS sensor_name, 'temp' AS sensor_type, '°C' AS unit, 'SHT45 I2C' AS pin_label, 15.00 AS min_threshold, 24.00 AS max_threshold, -5.00 AS valid_min, 55.00 AS valid_max, 1 AS sort_order
  UNION ALL
  SELECT 'air_humidity_pct', 'ความชื้นสัมพัทธ์ใต้ร่มเงา', 'humidity', '%RH', 'SHT45 I2C', 60.00, 80.00, 1.00, 100.00, 2
  UNION ALL
  SELECT 'soil_moisture_pct', 'ความชื้นดินรากกาแฟ 15 ซม.', 'soil', '%', 'RS485 Ch1', 45.00, 70.00, 1.00, 100.00, 3
  UNION ALL
  SELECT 'soil_moisture_deep_pct', 'ความชื้นดินชั้นลึก 35 ซม.', 'soil_deep', '%', 'RS485 Ch2', 40.00, 75.00, 1.00, 100.00, 4
  UNION ALL
  SELECT 'light_klux', 'ความเข้มแสงใต้ร่มเงา', 'light', 'kLux', 'BH1750 I2C', 10.00, 35.00, 0.00, 150.00, 5
  UNION ALL
  SELECT 'leaf_wetness_pct', 'ความเปียกใบ (เตือนราสนิม)', 'leaf_wetness', '%', 'ADC GPIO35', 0.00, 60.00, 0.00, 100.00, 6
) s
WHERE d.device_code = 'OMKOI-CF01';

INSERT IGNORE INTO sf_switches (device_id, channel_no, switch_name, load_type, gpio_pin, switch_role, control_mode, is_on, vpd_guard_enabled, auto_sensor_key, auto_min, auto_max, timer_start, timer_end, is_active)
SELECT d.id, s.channel_no, s.switch_name, s.load_type, s.gpio_pin, s.switch_role, 'auto', 0, 0, 'soil_moisture_pct', 45.00, 70.00, NULL, NULL, 1
FROM sf_devices d
JOIN (
  SELECT 1 AS channel_no, 'วาล์วน้ำหยดแปลงกาแฟ โซน A' AS switch_name, 'Motorized Ball Valve BV2012-32' AS load_type, 'GPIO26' AS gpio_pin, 'valve' AS switch_role
  UNION ALL
  SELECT 2, 'ปั๊มส่งน้ำแปลงกาแฟ', 'DC/AC Solar Pump Relay', 'GPIO27', 'pump'
) s
WHERE d.device_code = 'OMKOI-CF01';

INSERT INTO sf_sensor_readings (device_id, temperature_c, air_humidity_pct, soil_moisture_pct, light_klux, vpd_kpa, values_json, source, recorded_at)
SELECT
  d.id,
  r.t,
  r.h,
  r.s15,
  r.l,
  r.vpd,
  CONCAT('{"temperature_c":', r.t, ',"air_humidity_pct":', r.h, ',"soil_moisture_pct":', r.s15, ',"soil_moisture_deep_pct":', r.s35, ',"light_klux":', r.l, ',"leaf_wetness_pct":', r.lw, '}'),
  'seed',
  NOW() - INTERVAL r.mins MINUTE
FROM sf_devices d
JOIN (
  SELECT 165 AS mins, 16.40 AS t, 84.50 AS h, 62.50 AS s15, 67.20 AS s35,  4.20 AS l, 0.29 AS vpd, 58.00 AS lw
  UNION ALL SELECT 150, 17.10, 82.00, 62.10, 67.00,  7.50, 0.35, 54.00
  UNION ALL SELECT 135, 18.00, 79.40, 61.60, 66.80, 11.40, 0.42, 48.00
  UNION ALL SELECT 120, 19.20, 76.20, 61.00, 66.40, 15.80, 0.53, 41.00
  UNION ALL SELECT 105, 20.40, 73.10, 60.20, 66.00, 19.60, 0.64, 34.00
  UNION ALL SELECT 90,  21.50, 70.40, 59.50, 65.50, 23.40, 0.76, 28.00
  UNION ALL SELECT 75,  22.30, 68.50, 58.80, 65.10, 26.20, 0.85, 24.00
  UNION ALL SELECT 60,  22.90, 67.20, 58.10, 64.70, 27.80, 0.92, 22.00
  UNION ALL SELECT 45,  22.60, 68.40, 57.60, 64.40, 24.50, 0.87, 25.00
  UNION ALL SELECT 30,  21.80, 70.80, 57.20, 64.10, 20.10, 0.76, 30.00
  UNION ALL SELECT 15,  20.90, 73.50, 56.90, 63.90, 15.60, 0.66, 36.00
  UNION ALL SELECT 0,   20.20, 75.40, 56.60, 63.70, 12.80, 0.58, 42.00
) r
WHERE d.device_code = 'OMKOI-CF01'
  AND NOT EXISTS (
    SELECT 1 FROM sf_sensor_readings sr WHERE sr.device_id = d.id
  );
