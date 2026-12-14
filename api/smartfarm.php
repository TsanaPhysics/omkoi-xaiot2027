<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Bangkok');

session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/../includes/database/connection.php';

function jsonResponse(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        jsonResponse(['ok' => false, 'error' => 'Invalid JSON payload'], 400);
    }

    return $decoded;
}

function isValidCsrfToken(array $body): bool
{
    $sessionToken = $_SESSION['sf_csrf_token'] ?? null;
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? '');
    if (!is_string($provided) || $provided === '') {
        return false;
    }

    return hash_equals($sessionToken, $provided);
}

function formatDeviceRow(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'device_code' => (string) $row['device_code'],
        'device_name' => (string) $row['device_name'],
        'zone_name' => (string) $row['zone_name'],
        'status' => (string) $row['status'],
        'last_seen_at' => $row['last_seen_at'] !== null ? (string) $row['last_seen_at'] : null,
        'created_at' => (string) $row['created_at'],
    ];
}

function formatReadingRow(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'device_id' => (int) $row['device_id'],
        'temperature_c' => (float) $row['temperature_c'],
        'air_humidity_pct' => (float) $row['air_humidity_pct'],
        'soil_moisture_pct' => (float) $row['soil_moisture_pct'],
        'light_klux' => (float) $row['light_klux'],
        'recorded_at' => (string) $row['recorded_at'],
    ];
}

function formatSwitchRow(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'device_id' => (int) $row['device_id'],
        'channel_no' => (int) $row['channel_no'],
        'switch_name' => (string) $row['switch_name'],
        'load_type' => (string) $row['load_type'],
        'control_mode' => (string) $row['control_mode'],
        'is_on' => (int) $row['is_on'],
        'auto_sensor' => (string) $row['auto_sensor'],
        'auto_min' => (float) $row['auto_min'],
        'auto_max' => (float) $row['auto_max'],
        'timer_start' => $row['timer_start'] !== null ? substr((string) $row['timer_start'], 0, 5) : null,
        'timer_end' => $row['timer_end'] !== null ? substr((string) $row['timer_end'], 0, 5) : null,
        'updated_at' => (string) $row['updated_at'],
    ];
}

function formatLogRow(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'device_id' => (int) $row['device_id'],
        'channel_no' => (int) $row['channel_no'],
        'switch_name' => isset($row['switch_name']) ? (string) $row['switch_name'] : 'Channel ' . (int) $row['channel_no'],
        'action_source' => (string) $row['action_source'],
        'new_state' => (int) $row['new_state'],
        'note' => $row['note'] !== null ? (string) $row['note'] : null,
        'created_at' => (string) $row['created_at'],
    ];
}

function findDeviceByCode(PDO $pdo, string $deviceCode): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM sf_devices WHERE device_code = :code LIMIT 1');
    $stmt->execute(['code' => $deviceCode]);
    $row = $stmt->fetch();
    return $row !== false ? $row : null;
}

function fetchSwitches(PDO $pdo, int $deviceId): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM sf_switches WHERE device_id = :device_id ORDER BY channel_no ASC'
    );
    $stmt->execute(['device_id' => $deviceId]);
    return array_map('formatSwitchRow', $stmt->fetchAll());
}

function fetchLogs(PDO $pdo, int $deviceId, int $limit = 15): array
{
    $stmt = $pdo->prepare(
        'SELECT l.*, s.switch_name
         FROM sf_control_logs l
         LEFT JOIN sf_switches s
           ON s.device_id = l.device_id AND s.channel_no = l.channel_no
         WHERE l.device_id = :device_id
         ORDER BY l.created_at DESC, l.id DESC
         LIMIT :limit_rows'
    );
    $stmt->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
    $stmt->bindValue(':limit_rows', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return array_map('formatLogRow', $stmt->fetchAll());
}

function normalizeTimeInput(mixed $value): ?string
{
    if ($value === null) {
        return null;
    }
    if (!is_string($value)) {
        return null;
    }
    $trimmed = trim($value);
    if ($trimmed === '') {
        return null;
    }
    if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $trimmed, $matches) !== 1) {
        return null;
    }
    $seconds = $matches[3] ?? '00';
    return $matches[1] . ':' . $matches[2] . ':' . $seconds;
}

function ensureSmartFarmSchema(PDO $pdo): void
{
    try {
        $pdo->query('SELECT 1 FROM sf_devices LIMIT 1');
        return;
    } catch (PDOException) {
        // Tables not yet initialized; bootstrap idempotently.
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS sf_devices (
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
        ) ENGINE=InnoDB"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS sf_sensor_readings (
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
        ) ENGINE=InnoDB"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS sf_switches (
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
        ) ENGINE=InnoDB"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS sf_control_logs (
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
        ) ENGINE=InnoDB"
    );

    $pdo->exec(
        "INSERT IGNORE INTO sf_devices (device_code, device_name, zone_name, api_key, status, last_seen_at)
         VALUES (
           'OMKOI-GH01',
           'โรงเรือนเกษตรประณีต 1 (ร.ร.อมก๋อยวิทยาคม)',
           'แปลงสาธิต Smart Farm โรงเรียนอมก๋อยวิทยาคม',
           'OMKOI-SF-2027-KEY',
           'online',
           NOW()
         )"
    );

    $pdo->exec(
        "INSERT IGNORE INTO sf_switches (device_id, channel_no, switch_name, load_type, control_mode, is_on, auto_sensor, auto_min, auto_max, timer_start, timer_end)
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
         WHERE d.device_code = 'OMKOI-GH01'"
    );

    $pdo->exec(
        "INSERT INTO sf_sensor_readings (device_id, temperature_c, air_humidity_pct, soil_moisture_pct, light_klux, recorded_at)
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
           )"
    );
}

$action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = getDatabaseConnection();
    ensureSmartFarmSchema($pdo);
} catch (Throwable $exception) {
    error_log('SmartFarm API DB connection failed: ' . $exception->getMessage());
    jsonResponse(['ok' => false, 'error' => 'Database connection unavailable'], 503);
}

try {
    if ($action === 'state' && $method === 'GET') {
        $deviceCode = isset($_GET['device']) && is_string($_GET['device']) && trim($_GET['device']) !== ''
            ? trim($_GET['device'])
            : 'OMKOI-GH01';

        $device = findDeviceByCode($pdo, $deviceCode);
        if ($device === null) {
            jsonResponse(['ok' => false, 'error' => 'Device not found'], 404);
        }

        $deviceId = (int) $device['id'];
        $historyStmt = $pdo->prepare(
            'SELECT * FROM sf_sensor_readings
             WHERE device_id = :device_id
             ORDER BY recorded_at DESC, id DESC
             LIMIT 24'
        );
        $historyStmt->execute(['device_id' => $deviceId]);
        $historyDesc = $historyStmt->fetchAll();
        $history = array_map('formatReadingRow', array_reverse($historyDesc));
        $latest = $history !== [] ? $history[count($history) - 1] : null;

        jsonResponse([
            'ok' => true,
            'device' => formatDeviceRow($device),
            'latest' => $latest,
            'history' => $history,
            'switches' => fetchSwitches($pdo, $deviceId),
            'logs' => fetchLogs($pdo, $deviceId, 15),
        ]);
    }

    if ($action === 'export_csv' && $method === 'GET') {
        $deviceCode = isset($_GET['device']) && is_string($_GET['device']) && trim($_GET['device']) !== ''
            ? trim($_GET['device'])
            : 'OMKOI-GH01';

        $device = findDeviceByCode($pdo, $deviceCode);
        if ($device === null) {
            jsonResponse(['ok' => false, 'error' => 'Device not found'], 404);
        }

        $stmt = $pdo->prepare(
            'SELECT recorded_at, temperature_c, air_humidity_pct, soil_moisture_pct, light_klux
             FROM sf_sensor_readings
             WHERE device_id = :device_id
             ORDER BY recorded_at DESC, id DESC
             LIMIT 500'
        );
        $stmt->execute(['device_id' => (int) $device['id']]);
        $rows = $stmt->fetchAll();

        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', $deviceCode) ?: 'smartfarm';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="smartfarm-' . $safeCode . '.csv"');
        header('Cache-Control: no-store');

        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            fputcsv($out, ['recorded_at', 'device_code', 'temperature_c', 'air_humidity_pct', 'soil_moisture_pct', 'light_klux']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['recorded_at'],
                    $device['device_code'],
                    $row['temperature_c'],
                    $row['air_humidity_pct'],
                    $row['soil_moisture_pct'],
                    $row['light_klux'],
                ]);
            }
            fclose($out);
        }
        exit;
    }

    if ($action === 'toggle' && $method === 'POST') {
        $body = readJsonBody();
        if (!isValidCsrfToken($body)) {
            jsonResponse(['ok' => false, 'error' => 'Invalid or expired CSRF token'], 403);
        }

        $deviceCode = isset($body['device_code']) && is_string($body['device_code']) && trim($body['device_code']) !== ''
            ? trim($body['device_code'])
            : 'OMKOI-GH01';
        $channelNo = filter_var($body['channel_no'] ?? null, FILTER_VALIDATE_INT);
        $isOnRaw = $body['is_on'] ?? null;

        if ($channelNo === false || $channelNo < 1 || $channelNo > 4) {
            jsonResponse(['ok' => false, 'error' => 'channel_no must be between 1 and 4'], 422);
        }
        if (!is_bool($isOnRaw) && $isOnRaw !== 0 && $isOnRaw !== 1 && $isOnRaw !== '0' && $isOnRaw !== '1') {
            jsonResponse(['ok' => false, 'error' => 'is_on must be boolean or 0/1'], 422);
        }
        $newState = ((int) (bool) $isOnRaw);

        $device = findDeviceByCode($pdo, $deviceCode);
        if ($device === null) {
            jsonResponse(['ok' => false, 'error' => 'Device not found'], 404);
        }
        $deviceId = (int) $device['id'];

        $updateStmt = $pdo->prepare(
            "UPDATE sf_switches
             SET is_on = :is_on, control_mode = 'manual'
             WHERE device_id = :device_id AND channel_no = :channel_no"
        );
        $updateStmt->execute([
            'is_on' => $newState,
            'device_id' => $deviceId,
            'channel_no' => $channelNo,
        ]);

        if ($updateStmt->rowCount() === 0) {
            $checkStmt = $pdo->prepare('SELECT id FROM sf_switches WHERE device_id = :device_id AND channel_no = :channel_no');
            $checkStmt->execute(['device_id' => $deviceId, 'channel_no' => $channelNo]);
            if ($checkStmt->fetch() === false) {
                jsonResponse(['ok' => false, 'error' => 'Switch channel not found'], 404);
            }
        }

        $note = $newState === 1 ? 'สั่งเปิดด้วยตนเองผ่านหน้าเว็บ' : 'สั่งปิดด้วยตนเองผ่านหน้าเว็บ';
        $logStmt = $pdo->prepare(
            "INSERT INTO sf_control_logs (device_id, channel_no, action_source, new_state, note)
             VALUES (:device_id, :channel_no, 'web_manual', :new_state, :note)"
        );
        $logStmt->execute([
            'device_id' => $deviceId,
            'channel_no' => $channelNo,
            'new_state' => $newState,
            'note' => $note,
        ]);

        $switchStmt = $pdo->prepare('SELECT * FROM sf_switches WHERE device_id = :device_id AND channel_no = :channel_no LIMIT 1');
        $switchStmt->execute(['device_id' => $deviceId, 'channel_no' => $channelNo]);
        $switchRow = $switchStmt->fetch();

        jsonResponse([
            'ok' => true,
            'switch' => $switchRow !== false ? formatSwitchRow($switchRow) : null,
            'logs' => fetchLogs($pdo, $deviceId, 15),
        ]);
    }

    if ($action === 'save_rule' && $method === 'POST') {
        $body = readJsonBody();
        if (!isValidCsrfToken($body)) {
            jsonResponse(['ok' => false, 'error' => 'Invalid or expired CSRF token'], 403);
        }

        $deviceCode = isset($body['device_code']) && is_string($body['device_code']) && trim($body['device_code']) !== ''
            ? trim($body['device_code'])
            : 'OMKOI-GH01';
        $channelNo = filter_var($body['channel_no'] ?? null, FILTER_VALIDATE_INT);
        $controlMode = isset($body['control_mode']) && is_string($body['control_mode']) ? trim($body['control_mode']) : '';
        $autoSensor = isset($body['auto_sensor']) && is_string($body['auto_sensor']) ? trim($body['auto_sensor']) : 'soil';

        if ($channelNo === false || $channelNo < 1 || $channelNo > 4) {
            jsonResponse(['ok' => false, 'error' => 'channel_no must be between 1 and 4'], 422);
        }
        if (!in_array($controlMode, ['manual', 'auto', 'timer'], true)) {
            jsonResponse(['ok' => false, 'error' => 'Invalid control_mode'], 422);
        }
        if (!in_array($autoSensor, ['soil', 'temp', 'humidity', 'light'], true)) {
            jsonResponse(['ok' => false, 'error' => 'Invalid auto_sensor'], 422);
        }
        if (!isset($body['auto_min'], $body['auto_max']) || !is_numeric($body['auto_min']) || !is_numeric($body['auto_max'])) {
            jsonResponse(['ok' => false, 'error' => 'auto_min and auto_max must be numeric'], 422);
        }

        $autoMin = round((float) $body['auto_min'], 2);
        $autoMax = round((float) $body['auto_max'], 2);
        if ($autoMin >= $autoMax) {
            jsonResponse(['ok' => false, 'error' => 'ค่าต่ำสุด (Min) ต้องน้อยกว่าค่าสูงสุด (Max)'], 422);
        }

        $timerStart = normalizeTimeInput($body['timer_start'] ?? null);
        $timerEnd = normalizeTimeInput($body['timer_end'] ?? null);
        if ($controlMode === 'timer' && ($timerStart === null || $timerEnd === null)) {
            jsonResponse(['ok' => false, 'error' => 'กรุณาระบุเวลาเริ่มต้นและเวลาสิ้นสุดสำหรับโหมดตั้งเวลา'], 422);
        }

        $device = findDeviceByCode($pdo, $deviceCode);
        if ($device === null) {
            jsonResponse(['ok' => false, 'error' => 'Device not found'], 404);
        }
        $deviceId = (int) $device['id'];

        $existingStmt = $pdo->prepare('SELECT * FROM sf_switches WHERE device_id = :device_id AND channel_no = :channel_no LIMIT 1');
        $existingStmt->execute(['device_id' => $deviceId, 'channel_no' => $channelNo]);
        $existing = $existingStmt->fetch();
        if ($existing === false) {
            jsonResponse(['ok' => false, 'error' => 'Switch channel not found'], 404);
        }

        $switchName = isset($body['switch_name']) && is_string($body['switch_name']) && trim($body['switch_name']) !== ''
            ? mb_substr(trim($body['switch_name']), 0, 120, 'UTF-8')
            : (string) $existing['switch_name'];

        $updateStmt = $pdo->prepare(
            'UPDATE sf_switches
             SET switch_name = :switch_name,
                 control_mode = :control_mode,
                 auto_sensor = :auto_sensor,
                 auto_min = :auto_min,
                 auto_max = :auto_max,
                 timer_start = :timer_start,
                 timer_end = :timer_end
             WHERE device_id = :device_id AND channel_no = :channel_no'
        );
        $updateStmt->execute([
            'switch_name' => $switchName,
            'control_mode' => $controlMode,
            'auto_sensor' => $autoSensor,
            'auto_min' => $autoMin,
            'auto_max' => $autoMax,
            'timer_start' => $timerStart,
            'timer_end' => $timerEnd,
            'device_id' => $deviceId,
            'channel_no' => $channelNo,
        ]);

        $freshStmt = $pdo->prepare('SELECT * FROM sf_switches WHERE device_id = :device_id AND channel_no = :channel_no LIMIT 1');
        $freshStmt->execute(['device_id' => $deviceId, 'channel_no' => $channelNo]);
        $updated = $freshStmt->fetch();

        jsonResponse([
            'ok' => true,
            'switch' => $updated !== false ? formatSwitchRow($updated) : null,
        ]);
    }

    if ($action === 'ingest' && $method === 'POST') {
        $body = readJsonBody();
        $deviceCode = isset($body['device_code']) && is_string($body['device_code']) && trim($body['device_code']) !== ''
            ? trim($body['device_code'])
            : 'OMKOI-GH01';

        $device = findDeviceByCode($pdo, $deviceCode);
        if ($device === null) {
            jsonResponse(['ok' => false, 'error' => 'Device not found'], 404);
        }

        $providedKey = isset($body['api_key']) && is_string($body['api_key']) ? trim($body['api_key']) : '';
        $hasValidApiKey = $providedKey !== '' && hash_equals((string) $device['api_key'], $providedKey);
        $hasValidCsrf = isValidCsrfToken($body);

        if (!$hasValidApiKey && !$hasValidCsrf) {
            jsonResponse(['ok' => false, 'error' => 'Unauthorized: valid api_key or csrf_token required'], 403);
        }

        foreach (['temperature_c', 'air_humidity_pct', 'soil_moisture_pct', 'light_klux'] as $metricKey) {
            if (!isset($body[$metricKey]) || !is_numeric($body[$metricKey])) {
                jsonResponse(['ok' => false, 'error' => "Missing or non-numeric field: {$metricKey}"], 422);
            }
        }

        $temp = round((float) $body['temperature_c'], 2);
        $humidity = round((float) $body['air_humidity_pct'], 2);
        $soil = round((float) $body['soil_moisture_pct'], 2);
        $light = round((float) $body['light_klux'], 2);

        if ($temp < -10 || $temp > 80 || $humidity < 0 || $humidity > 100 || $soil < 0 || $soil > 100 || $light < 0 || $light > 200) {
            jsonResponse(['ok' => false, 'error' => 'Sensor values out of acceptable range'], 422);
        }

        $deviceId = (int) $device['id'];

        $insertStmt = $pdo->prepare(
            'INSERT INTO sf_sensor_readings (device_id, temperature_c, air_humidity_pct, soil_moisture_pct, light_klux)
             VALUES (:device_id, :temp, :humidity, :soil, :light)'
        );
        $insertStmt->execute([
            'device_id' => $deviceId,
            'temp' => $temp,
            'humidity' => $humidity,
            'soil' => $soil,
            'light' => $light,
        ]);
        $readingId = (int) $pdo->lastInsertId();

        $pdo->prepare("UPDATE sf_devices SET status = 'online', last_seen_at = NOW() WHERE id = :id")
            ->execute(['id' => $deviceId]);

        $sensorValues = [
            'soil' => $soil,
            'temp' => $temp,
            'humidity' => $humidity,
            'light' => $light,
        ];
        $sensorLabels = [
            'soil' => 'ความชื้นดิน',
            'temp' => 'อุณหภูมิ',
            'humidity' => 'ความชื้นอากาศ',
            'light' => 'แสง',
        ];

        $nowTime = date('H:i:s');
        $swStmt = $pdo->prepare('SELECT * FROM sf_switches WHERE device_id = :device_id ORDER BY channel_no ASC');
        $swStmt->execute(['device_id' => $deviceId]);
        $switchRows = $swStmt->fetchAll();

        $updateSwitchStmt = $pdo->prepare('UPDATE sf_switches SET is_on = :is_on WHERE id = :id');
        $insertLogStmt = $pdo->prepare(
            'INSERT INTO sf_control_logs (device_id, channel_no, action_source, new_state, note)
             VALUES (:device_id, :channel_no, :action_source, :new_state, :note)'
        );

        foreach ($switchRows as $sw) {
            $mode = (string) $sw['control_mode'];
            $currentState = (int) $sw['is_on'];
            $desiredState = $currentState;
            $actionSource = null;
            $note = null;

            if ($mode === 'auto') {
                $sensor = (string) $sw['auto_sensor'];
                $val = $sensorValues[$sensor] ?? $soil;
                $minVal = (float) $sw['auto_min'];
                $maxVal = (float) $sw['auto_max'];
                $label = $sensorLabels[$sensor] ?? $sensor;

                if ($sensor === 'soil' || $sensor === 'humidity') {
                    if ($val < $minVal) {
                        $desiredState = 1;
                        $note = "อัตโนมัติ: {$label} ({$val}) ต่ำกว่าเกณฑ์ {$minVal}";
                    } elseif ($val >= $maxVal) {
                        $desiredState = 0;
                        $note = "อัตโนมัติ: {$label} ({$val}) ถึงเกณฑ์หยุด {$maxVal}";
                    }
                } else {
                    if ($val > $maxVal) {
                        $desiredState = 1;
                        $note = "อัตโนมัติ: {$label} ({$val}) สูงกว่าเกณฑ์ {$maxVal}";
                    } elseif ($val <= $minVal) {
                        $desiredState = 0;
                        $note = "อัตโนมัติ: {$label} ({$val}) ลดลงถึงเกณฑ์หยุด {$minVal}";
                    }
                }
                $actionSource = 'auto_rule';
            } elseif ($mode === 'timer' && $sw['timer_start'] !== null && $sw['timer_end'] !== null) {
                $start = (string) $sw['timer_start'];
                $end = (string) $sw['timer_end'];
                $inWindow = $start <= $end
                    ? ($nowTime >= $start && $nowTime <= $end)
                    : ($nowTime >= $start || $nowTime <= $end);
                $desiredState = $inWindow ? 1 : 0;
                $actionSource = 'timer';
                $note = $inWindow
                    ? 'ตั้งเวลา: อยู่ในช่วง ' . substr($start, 0, 5) . '–' . substr($end, 0, 5)
                    : 'ตั้งเวลา: อยู่นอกช่วง ' . substr($start, 0, 5) . '–' . substr($end, 0, 5);
            }

            if ($desiredState !== $currentState && $actionSource !== null) {
                $updateSwitchStmt->execute([
                    'is_on' => $desiredState,
                    'id' => (int) $sw['id'],
                ]);
                $insertLogStmt->execute([
                    'device_id' => $deviceId,
                    'channel_no' => (int) $sw['channel_no'],
                    'action_source' => $actionSource,
                    'new_state' => $desiredState,
                    'note' => $note,
                ]);
            }
        }

        $readingStmt = $pdo->prepare('SELECT * FROM sf_sensor_readings WHERE id = :id LIMIT 1');
        $readingStmt->execute(['id' => $readingId]);
        $readingRow = $readingStmt->fetch();

        $freshSwitches = fetchSwitches($pdo, $deviceId);
        $relays = [];
        foreach ($freshSwitches as $sw) {
            $relays[(string) $sw['channel_no']] = $sw['is_on'];
        }

        jsonResponse([
            'ok' => true,
            'reading' => $readingRow !== false ? formatReadingRow($readingRow) : null,
            'relays' => $relays,
            'switches' => $freshSwitches,
            'logs' => fetchLogs($pdo, $deviceId, 15),
        ]);
    }

    jsonResponse(['ok' => false, 'error' => 'Unknown action or HTTP method'], 400);
} catch (Throwable $exception) {
    error_log('SmartFarm API error: ' . $exception->getMessage());
    jsonResponse(['ok' => false, 'error' => 'Internal server error'], 500);
}
