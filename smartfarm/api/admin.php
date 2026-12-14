<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/crop_profiles.php';
require_once __DIR__ . '/../includes/alerts.php';

sfStartSession();

function sfAdminJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sfAdminReadJson(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        sfAdminJson(['ok' => false, 'error' => 'Invalid JSON payload'], 400);
    }
    return $decoded;
}

function sfRequireCsrf(array $body): void
{
    if (!verifyCsrf($body)) {
        sfAdminJson(['ok' => false, 'error' => 'เซสชันหมดอายุหรือ CSRF token ไม่ถูกต้อง กรุณารีเฟรชหน้า'], 403);
    }
}

function sfNormalizeTime(mixed $value): ?string
{
    if ($value === null || !is_string($value)) {
        return null;
    }
    $trimmed = trim($value);
    if ($trimmed === '') {
        return null;
    }
    if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $trimmed, $m) !== 1) {
        return null;
    }
    return $m[1] . ':' . $m[2] . ':' . ($m[3] ?? '00');
}

function sfFormatAdminDevice(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'device_code' => (string) $row['device_code'],
        'device_name' => (string) $row['device_name'],
        'zone_name' => (string) $row['zone_name'],
        'location_note' => $row['location_note'] !== null ? (string) $row['location_note'] : '',
        'api_key' => (string) $row['api_key'],
        'status' => (string) $row['status'],
        'comm_protocol' => (string) ($row['comm_protocol'] ?? 'wifi_http'),
        'lorawan_dev_eui' => isset($row['lorawan_dev_eui']) && $row['lorawan_dev_eui'] !== null ? (string) $row['lorawan_dev_eui'] : '',
        'interlock_enabled' => (int) ($row['interlock_enabled'] ?? 1),
        'valve_delay_sec' => (int) ($row['valve_delay_sec'] ?? 25),
        'max_runtime_min' => (int) ($row['max_runtime_min'] ?? 15),
        'offline_timeout_min' => (int) ($row['offline_timeout_min'] ?? 5),
        'crop_profile_key' => (string) ($row['crop_profile_key'] ?? 'lettuce_highland'),
        'last_seen_at' => $row['last_seen_at'] !== null ? (string) $row['last_seen_at'] : null,
        'created_at' => (string) $row['created_at'],
    ];
}

function sfFormatAdminSensor(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'device_id' => (int) $row['device_id'],
        'sensor_key' => (string) $row['sensor_key'],
        'sensor_name' => (string) $row['sensor_name'],
        'sensor_type' => (string) $row['sensor_type'],
        'unit' => (string) $row['unit'],
        'pin_label' => (string) $row['pin_label'],
        'min_threshold' => (float) $row['min_threshold'],
        'max_threshold' => (float) $row['max_threshold'],
        'valid_min' => $row['valid_min'] !== null ? (float) $row['valid_min'] : null,
        'valid_max' => $row['valid_max'] !== null ? (float) $row['valid_max'] : null,
        'fault_status' => (string) ($row['fault_status'] ?? 'ok'),
        'cal_gain' => (float) $row['cal_gain'],
        'cal_offset' => (float) $row['cal_offset'],
        'last_calibrated_at' => $row['last_calibrated_at'] !== null ? (string) $row['last_calibrated_at'] : null,
        'calibrated_by' => $row['calibrated_by'] !== null ? (string) $row['calibrated_by'] : null,
        'is_active' => (int) $row['is_active'],
        'sort_order' => (int) $row['sort_order'],
        'updated_at' => (string) $row['updated_at'],
    ];
}

function sfFormatAdminSwitch(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'device_id' => (int) $row['device_id'],
        'channel_no' => (int) $row['channel_no'],
        'switch_name' => (string) $row['switch_name'],
        'load_type' => (string) $row['load_type'],
        'gpio_pin' => (string) ($row['gpio_pin'] ?? ''),
        'switch_role' => (string) ($row['switch_role'] ?? 'other'),
        'control_mode' => (string) $row['control_mode'],
        'is_on' => (int) $row['is_on'],
        'activated_at' => $row['activated_at'] !== null ? (string) $row['activated_at'] : null,
        'vpd_guard_enabled' => (int) ($row['vpd_guard_enabled'] ?? 0),
        'auto_sensor_key' => (string) ($row['auto_sensor_key'] ?? 'soil_moisture_pct'),
        'auto_min' => (float) $row['auto_min'],
        'auto_max' => (float) $row['auto_max'],
        'timer_start' => $row['timer_start'] !== null ? substr((string) $row['timer_start'], 0, 5) : null,
        'timer_end' => $row['timer_end'] !== null ? substr((string) $row['timer_end'], 0, 5) : null,
        'is_active' => (int) ($row['is_active'] ?? 1),
        'updated_at' => (string) $row['updated_at'],
    ];
}

function sfLogAdminAction(PDO $pdo, int $deviceId, int $channelNo, string $source, int $state, string $note): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO sf_control_logs (device_id, channel_no, action_source, new_state, note)
         VALUES (:device_id, :channel_no, :action_source, :new_state, :note)'
    );
    $stmt->execute([
        'device_id' => $deviceId,
        'channel_no' => $channelNo,
        'action_source' => $source,
        'new_state' => $state,
        'note' => mb_substr($note, 0, 255, 'UTF-8'),
    ]);
}

function sfResolveDeviceId(PDO $pdo, array $input): int
{
    if (isset($input['device_id']) && is_numeric($input['device_id']) && (int) $input['device_id'] > 0) {
        $stmt = $pdo->prepare('SELECT id FROM sf_devices WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $input['device_id']]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }
    }

    $code = '';
    if (isset($input['device_code']) && is_string($input['device_code'])) {
        $code = trim($input['device_code']);
    } elseif (isset($input['device']) && is_string($input['device'])) {
        $code = trim($input['device']);
    }

    if ($code !== '') {
        $stmt = $pdo->prepare('SELECT id FROM sf_devices WHERE device_code = :code LIMIT 1');
        $stmt->execute(['code' => $code]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }
    }

    $fallback = $pdo->query('SELECT id FROM sf_devices ORDER BY id ASC LIMIT 1')->fetchColumn();
    if ($fallback === false) {
        sfAdminJson(['ok' => false, 'error' => 'ไม่พบอุปกรณ์ในระบบ'], 404);
    }
    return (int) $fallback;
}

function sfFetchDeviceSensors(PDO $pdo, int $deviceId): array
{
    $stmt = $pdo->prepare('SELECT * FROM sf_sensors WHERE device_id = :device_id ORDER BY sort_order ASC, id ASC');
    $stmt->execute(['device_id' => $deviceId]);
    return array_map('sfFormatAdminSensor', $stmt->fetchAll());
}

function sfFetchDeviceSwitches(PDO $pdo, int $deviceId): array
{
    $stmt = $pdo->prepare('SELECT * FROM sf_switches WHERE device_id = :device_id ORDER BY channel_no ASC');
    $stmt->execute(['device_id' => $deviceId]);
    return array_map('sfFormatAdminSwitch', $stmt->fetchAll());
}

function sfFetchDeviceAlerts(PDO $pdo, int $deviceId, int $limit = 25): array
{
    $stmt = $pdo->prepare(
        'SELECT id, device_id, severity, alert_type, message, delivery_status, is_acknowledged, created_at
         FROM sf_alerts
         WHERE device_id = :device_id
         ORDER BY is_acknowledged ASC, created_at DESC, id DESC
         LIMIT :limit_rows'
    );
    $stmt->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
    $stmt->bindValue(':limit_rows', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'device_id' => (int) $row['device_id'],
            'severity' => (string) $row['severity'],
            'alert_type' => (string) $row['alert_type'],
            'message' => (string) $row['message'],
            'delivery_status' => (string) $row['delivery_status'],
            'is_acknowledged' => (int) $row['is_acknowledged'],
            'created_at' => (string) $row['created_at'],
        ];
    }, $stmt->fetchAll());
}

function sfFetchDeviceSnapshots(PDO $pdo, int $deviceId, int $limit = 20): array
{
    $stmt = $pdo->prepare(
        'SELECT id, device_id, image_path, caption, temp_c, soil_pct, vpd_kpa, captured_at
         FROM sf_snapshots
         WHERE device_id = :device_id
         ORDER BY captured_at DESC, id DESC
         LIMIT :limit_rows'
    );
    $stmt->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
    $stmt->bindValue(':limit_rows', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'device_id' => (int) $row['device_id'],
            'image_path' => (string) $row['image_path'],
            'caption' => (string) $row['caption'],
            'temp_c' => $row['temp_c'] !== null ? (float) $row['temp_c'] : null,
            'soil_pct' => $row['soil_pct'] !== null ? (float) $row['soil_pct'] : null,
            'vpd_kpa' => $row['vpd_kpa'] !== null ? (float) $row['vpd_kpa'] : null,
            'captured_at' => (string) $row['captured_at'],
        ];
    }, $stmt->fetchAll());
}

function sfFetchAlertSettings(PDO $pdo, int $deviceId): array
{
    $stmt = $pdo->prepare('SELECT * FROM sf_alert_settings WHERE device_id = :device_id LIMIT 1');
    $stmt->execute(['device_id' => $deviceId]);
    $row = $stmt->fetch();

    if ($row === false) {
        return [
            'device_id' => $deviceId,
            'telegram_enabled' => 0,
            'telegram_bot_token' => '',
            'telegram_chat_id' => '',
            'line_oa_enabled' => 0,
            'line_channel_token' => '',
            'line_target_id' => '',
            'webhook_enabled' => 0,
            'webhook_url' => '',
            'alert_cooldown_min' => 15,
        ];
    }

    return [
        'device_id' => (int) $row['device_id'],
        'telegram_enabled' => (int) $row['telegram_enabled'],
        'telegram_bot_token' => (string) ($row['telegram_bot_token'] ?? ''),
        'telegram_chat_id' => (string) ($row['telegram_chat_id'] ?? ''),
        'line_oa_enabled' => (int) $row['line_oa_enabled'],
        'line_channel_token' => (string) ($row['line_channel_token'] ?? ''),
        'line_target_id' => (string) ($row['line_target_id'] ?? ''),
        'webhook_enabled' => (int) $row['webhook_enabled'],
        'webhook_url' => (string) ($row['webhook_url'] ?? ''),
        'alert_cooldown_min' => (int) $row['alert_cooldown_min'],
    ];
}

function sfFetchAdminLogs(PDO $pdo, ?int $deviceId = null, int $limit = 25): array
{
    if ($deviceId !== null) {
        $stmt = $pdo->prepare(
            'SELECT l.*, d.device_code, s.switch_name
             FROM sf_control_logs l
             LEFT JOIN sf_devices d ON d.id = l.device_id
             LEFT JOIN sf_switches s ON s.device_id = l.device_id AND s.channel_no = l.channel_no
             WHERE l.device_id = :device_id
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT :limit_rows'
        );
        $stmt->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
        $stmt->bindValue(':limit_rows', $limit, PDO::PARAM_INT);
    } else {
        $stmt = $pdo->prepare(
            'SELECT l.*, d.device_code, s.switch_name
             FROM sf_control_logs l
             LEFT JOIN sf_devices d ON d.id = l.device_id
             LEFT JOIN sf_switches s ON s.device_id = l.device_id AND s.channel_no = l.channel_no
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT :limit_rows'
        );
        $stmt->bindValue(':limit_rows', $limit, PDO::PARAM_INT);
    }
    $stmt->execute();

    return array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'device_id' => (int) $row['device_id'],
            'device_code' => (string) ($row['device_code'] ?? ''),
            'channel_no' => (int) $row['channel_no'],
            'switch_name' => isset($row['switch_name']) && $row['switch_name'] !== null
                ? (string) $row['switch_name']
                : ((int) $row['channel_no'] === 0 ? 'Admin / System' : 'Channel ' . (int) $row['channel_no']),
            'action_source' => (string) $row['action_source'],
            'new_state' => (int) $row['new_state'],
            'note' => $row['note'] !== null ? (string) $row['note'] : null,
            'created_at' => (string) $row['created_at'],
        ];
    }, $stmt->fetchAll());
}

$action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($action === 'me' && $method === 'GET') {
    sfAdminJson([
        'ok' => true,
        'authenticated' => isAdminLoggedIn(),
        'admin' => getCurrentAdmin(),
        'csrf_token' => getCsrfToken(),
    ]);
}

try {
    $pdo = sfGetPdo();
} catch (Throwable $exception) {
    error_log('Standalone SmartFarm admin API DB error: ' . $exception->getMessage());
    sfAdminJson(['ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้'], 503);
}

try {
    if ($action === 'login' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);
        $username = isset($body['username']) && is_string($body['username']) ? $body['username'] : '';
        $password = isset($body['password']) && is_string($body['password']) ? $body['password'] : '';
        $result = loginAdmin($pdo, $username, $password);
        sfAdminJson($result, $result['ok'] ? 200 : 401);
    }

    if ($action === 'logout' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);
        logoutAdmin();
        sfAdminJson(['ok' => true, 'csrf_token' => getCsrfToken()]);
    }

    requireAdmin();

    if ($action === 'change_password' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);
        $currentPass = isset($body['current_password']) && is_string($body['current_password']) ? $body['current_password'] : '';
        $newPass = isset($body['new_password']) && is_string($body['new_password']) ? $body['new_password'] : '';
        $result = changeAdminPassword($pdo, $currentPass, $newPass);
        sfAdminJson($result, $result['ok'] ? 200 : 422);
    }

    if ($action === 'device_list' && $method === 'GET') {
        $devices = array_map(
            'sfFormatAdminDevice',
            $pdo->query('SELECT * FROM sf_devices ORDER BY id ASC')->fetchAll()
        );
        sfAdminJson([
            'ok' => true,
            'devices' => $devices,
            'crop_profiles' => sfGetCropProfiles(),
            'logs' => sfFetchAdminLogs($pdo, null, 30),
        ]);
    }

    if ($action === 'device_save' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        $deviceCode = strtoupper(trim((string) ($body['device_code'] ?? '')));
        $deviceName = trim((string) ($body['device_name'] ?? ''));
        $zoneName = trim((string) ($body['zone_name'] ?? ''));
        $locationNote = trim((string) ($body['location_note'] ?? ''));
        $status = trim((string) ($body['status'] ?? 'online'));
        $commProtocol = trim((string) ($body['comm_protocol'] ?? 'wifi_http'));
        $lorawanDevEui = strtoupper(trim((string) ($body['lorawan_dev_eui'] ?? '')));
        $regenerateKey = !empty($body['regenerate_key']);

        if (preg_match('/^[A-Z0-9_-]{3,40}$/', $deviceCode) !== 1) {
            sfAdminJson(['ok' => false, 'error' => 'รหัสอุปกรณ์ต้องเป็น A-Z, 0-9, -, _ ความยาว 3-40 ตัวอักษร'], 422);
        }
        if ($deviceName === '' || $zoneName === '') {
            sfAdminJson(['ok' => false, 'error' => 'กรุณาระบุชื่ออุปกรณ์และชื่อโซน/พื้นที่'], 422);
        }
        if (!in_array($status, ['online', 'offline', 'maintenance'], true)) {
            sfAdminJson(['ok' => false, 'error' => 'สถานะอุปกรณ์ไม่ถูกต้อง'], 422);
        }
        if (!in_array($commProtocol, ['wifi_http', 'lorawan', 'rs485_gateway'], true)) {
            sfAdminJson(['ok' => false, 'error' => 'โปรโตคอลสื่อสารไม่ถูกต้อง'], 422);
        }
        if ($lorawanDevEui !== '' && preg_match('/^[A-F0-9]{8,32}$/', $lorawanDevEui) !== 1) {
            sfAdminJson(['ok' => false, 'error' => 'LoRaWAN DevEUI ต้องเป็นเลขฐานสิบหก (0-9, A-F) ความยาว 8–32 หลัก'], 422);
        }

        if ($id > 0) {
            $existingStmt = $pdo->prepare('SELECT * FROM sf_devices WHERE id = :id LIMIT 1');
            $existingStmt->execute(['id' => $id]);
            $existing = $existingStmt->fetch();
            if ($existing === false) {
                sfAdminJson(['ok' => false, 'error' => 'ไม่พบอุปกรณ์ที่ต้องการแก้ไข'], 404);
            }

            $apiKey = $regenerateKey
                ? 'SF-' . strtoupper(bin2hex(random_bytes(8)))
                : (string) $existing['api_key'];

            $stmt = $pdo->prepare(
                'UPDATE sf_devices
                 SET device_code = :device_code,
                     device_name = :device_name,
                     zone_name = :zone_name,
                     location_note = :location_note,
                     api_key = :api_key,
                     status = :status,
                     comm_protocol = :comm_protocol,
                     lorawan_dev_eui = :lorawan_dev_eui
                 WHERE id = :id'
            );
            $stmt->execute([
                'device_code' => $deviceCode,
                'device_name' => mb_substr($deviceName, 0, 150, 'UTF-8'),
                'zone_name' => mb_substr($zoneName, 0, 150, 'UTF-8'),
                'location_note' => $locationNote !== '' ? mb_substr($locationNote, 0, 255, 'UTF-8') : null,
                'api_key' => $apiKey,
                'status' => $status,
                'comm_protocol' => $commProtocol,
                'lorawan_dev_eui' => $lorawanDevEui !== '' ? $lorawanDevEui : null,
                'id' => $id,
            ]);
            sfLogAdminAction($pdo, $id, 0, 'admin_crud', 1, 'แก้ไขอุปกรณ์ ' . $deviceCode . ($regenerateKey ? ' (รีเซ็ต API Key)' : ''));
        } else {
            $apiKey = 'SF-' . strtoupper(bin2hex(random_bytes(8)));
            $stmt = $pdo->prepare(
                'INSERT INTO sf_devices (device_code, device_name, zone_name, location_note, api_key, status, comm_protocol, lorawan_dev_eui, last_seen_at)
                 VALUES (:device_code, :device_name, :zone_name, :location_note, :api_key, :status, :comm_protocol, :lorawan_dev_eui, NOW())'
            );
            $stmt->execute([
                'device_code' => $deviceCode,
                'device_name' => mb_substr($deviceName, 0, 150, 'UTF-8'),
                'zone_name' => mb_substr($zoneName, 0, 150, 'UTF-8'),
                'location_note' => $locationNote !== '' ? mb_substr($locationNote, 0, 255, 'UTF-8') : null,
                'api_key' => $apiKey,
                'status' => $status,
                'comm_protocol' => $commProtocol,
                'lorawan_dev_eui' => $lorawanDevEui !== '' ? $lorawanDevEui : null,
            ]);
            $id = (int) $pdo->lastInsertId();

            $seedSensorStmt = $pdo->prepare(
                'INSERT IGNORE INTO sf_sensors (device_id, sensor_key, sensor_name, sensor_type, unit, pin_label, min_threshold, max_threshold, valid_min, valid_max, cal_gain, cal_offset, is_active, sort_order)
                 VALUES (:device_id, :sensor_key, :sensor_name, :sensor_type, :unit, :pin_label, :min_t, :max_t, :v_min, :v_max, 1.0000, 0.0000, 1, :sort_order)'
            );
            $defaults = [
                ['temperature_c', 'อุณหภูมิอากาศ', 'temp', '°C', 'GPIO4', 16.0, 26.0, -5.0, 60.0, 1],
                ['air_humidity_pct', 'ความชื้นสัมพัทธ์อากาศ', 'humidity', '%RH', 'GPIO4', 55.0, 80.0, 1.0, 100.0, 2],
                ['soil_moisture_pct', 'ความชื้นดิน', 'soil', '%', 'GPIO34', 50.0, 75.0, 1.0, 100.0, 3],
                ['light_klux', 'ความเข้มแสง', 'light', 'kLux', 'I2C 0x23', 8.0, 38.0, 0.0, 150.0, 4],
            ];
            foreach ($defaults as $d) {
                $seedSensorStmt->execute([
                    'device_id' => $id,
                    'sensor_key' => $d[0],
                    'sensor_name' => $d[1],
                    'sensor_type' => $d[2],
                    'unit' => $d[3],
                    'pin_label' => $d[4],
                    'min_t' => $d[5],
                    'max_t' => $d[6],
                    'v_min' => $d[7],
                    'v_max' => $d[8],
                    'sort_order' => $d[9],
                ]);
            }
            sfLogAdminAction($pdo, $id, 0, 'admin_crud', 1, 'เพิ่มอุปกรณ์ใหม่ ' . $deviceCode);
        }

        $savedStmt = $pdo->prepare('SELECT * FROM sf_devices WHERE id = :id LIMIT 1');
        $savedStmt->execute(['id' => $id]);
        $saved = $savedStmt->fetch();

        sfAdminJson([
            'ok' => true,
            'device' => $saved !== false ? sfFormatAdminDevice($saved) : null,
            'devices' => array_map('sfFormatAdminDevice', $pdo->query('SELECT * FROM sf_devices ORDER BY id ASC')->fetchAll()),
        ]);
    }

    if ($action === 'device_delete' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        if ($id <= 0) {
            sfAdminJson(['ok' => false, 'error' => 'ระบุ ID อุปกรณ์ไม่ถูกต้อง'], 422);
        }

        $total = (int) $pdo->query('SELECT COUNT(*) FROM sf_devices')->fetchColumn();
        if ($total <= 1) {
            sfAdminJson(['ok' => false, 'error' => 'ไม่สามารถลบอุปกรณ์ตัวสุดท้ายของระบบได้'], 422);
        }

        $pdo->prepare('DELETE FROM sf_devices WHERE id = :id')->execute(['id' => $id]);

        sfAdminJson([
            'ok' => true,
            'devices' => array_map('sfFormatAdminDevice', $pdo->query('SELECT * FROM sf_devices ORDER BY id ASC')->fetchAll()),
        ]);
    }

    if ($action === 'safety_save' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $deviceId = sfResolveDeviceId($pdo, $body);
        $interlockEnabled = array_key_exists('interlock_enabled', $body) ? ((int) (bool) $body['interlock_enabled']) : 1;
        $valveDelaySec = isset($body['valve_delay_sec']) && is_numeric($body['valve_delay_sec'])
            ? max(0, min(120, (int) $body['valve_delay_sec']))
            : 25;
        $maxRuntimeMin = isset($body['max_runtime_min']) && is_numeric($body['max_runtime_min'])
            ? max(1, min(180, (int) $body['max_runtime_min']))
            : 15;
        $offlineTimeoutMin = isset($body['offline_timeout_min']) && is_numeric($body['offline_timeout_min'])
            ? max(1, min(1440, (int) $body['offline_timeout_min']))
            : 5;
        $cropKey = isset($body['crop_profile_key']) && is_string($body['crop_profile_key'])
            ? trim($body['crop_profile_key'])
            : 'lettuce_highland';
        $profiles = sfGetCropProfiles();
        if (!array_key_exists($cropKey, $profiles)) {
            $cropKey = 'lettuce_highland';
        }

        $pdo->prepare(
            'UPDATE sf_devices
             SET interlock_enabled = :interlock_enabled,
                 valve_delay_sec = :valve_delay_sec,
                 max_runtime_min = :max_runtime_min,
                 offline_timeout_min = :offline_timeout_min,
                 crop_profile_key = :crop_profile_key
             WHERE id = :id'
        )->execute([
            'interlock_enabled' => $interlockEnabled,
            'valve_delay_sec' => $valveDelaySec,
            'max_runtime_min' => $maxRuntimeMin,
            'offline_timeout_min' => $offlineTimeoutMin,
            'crop_profile_key' => $cropKey,
            'id' => $deviceId,
        ]);

        sfLogAdminAction(
            $pdo,
            $deviceId,
            0,
            'admin_crud',
            1,
            "บันทึก Fail-Safe: Interlock={$interlockEnabled} ({$valveDelaySec}s), MaxRun={$maxRuntimeMin}m, Watchdog={$offlineTimeoutMin}m"
        );

        $devStmt = $pdo->prepare('SELECT * FROM sf_devices WHERE id = :id LIMIT 1');
        $devStmt->execute(['id' => $deviceId]);
        $devRow = $devStmt->fetch();

        sfAdminJson([
            'ok' => true,
            'device' => $devRow !== false ? sfFormatAdminDevice($devRow) : null,
            'active_crop_profile' => sfGetCropProfile($cropKey),
        ]);
    }

    if ($action === 'apply_crop_profile' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $deviceId = sfResolveDeviceId($pdo, $body);
        $cropKey = isset($body['crop_profile_key']) && is_string($body['crop_profile_key']) ? trim($body['crop_profile_key']) : '';
        $profiles = sfGetCropProfiles();
        if (!array_key_exists($cropKey, $profiles)) {
            sfAdminJson(['ok' => false, 'error' => 'ไม่พบโปรไฟล์พืชที่เลือก'], 422);
        }

        $profile = $profiles[$cropKey];
        $pdo->prepare('UPDATE sf_devices SET crop_profile_key = :crop_key WHERE id = :id')
            ->execute(['crop_key' => $cropKey, 'id' => $deviceId]);

        $updSensor = $pdo->prepare(
            'UPDATE sf_sensors SET min_threshold = :min_t, max_threshold = :max_t
             WHERE device_id = :device_id AND sensor_key = :sensor_key'
        );
        $updSwitch = $pdo->prepare(
            "UPDATE sf_switches SET auto_min = :min_t, auto_max = :max_t
             WHERE device_id = :device_id AND control_mode = 'auto' AND auto_sensor_key = :sensor_key"
        );

        foreach ($profile['thresholds'] as $sensorKey => $range) {
            $updSensor->execute([
                'min_t' => $range['min'],
                'max_t' => $range['max'],
                'device_id' => $deviceId,
                'sensor_key' => $sensorKey,
            ]);
            $updSwitch->execute([
                'min_t' => $range['min'],
                'max_t' => $range['max'],
                'device_id' => $deviceId,
                'sensor_key' => $sensorKey,
            ]);
        }

        sfLogAdminAction($pdo, $deviceId, 0, 'admin_crud', 1, 'ปรับใช้โปรไฟล์พืช: ' . $profile['name_th']);

        $devStmt = $pdo->prepare('SELECT * FROM sf_devices WHERE id = :id LIMIT 1');
        $devStmt->execute(['id' => $deviceId]);
        $devRow = $devStmt->fetch();

        sfAdminJson([
            'ok' => true,
            'device' => $devRow !== false ? sfFormatAdminDevice($devRow) : null,
            'active_crop_profile' => $profile,
            'sensors' => sfFetchDeviceSensors($pdo, $deviceId),
            'switches' => sfFetchDeviceSwitches($pdo, $deviceId),
        ]);
    }

    if ($action === 'alert_settings_get' && $method === 'GET') {
        $deviceId = sfResolveDeviceId($pdo, $_GET);
        sfAdminJson([
            'ok' => true,
            'device_id' => $deviceId,
            'settings' => sfFetchAlertSettings($pdo, $deviceId),
            'alerts' => sfFetchDeviceAlerts($pdo, $deviceId, 25),
        ]);
    }

    if ($action === 'alert_settings_save' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $deviceId = sfResolveDeviceId($pdo, $body);
        $tgEnabled = !empty($body['telegram_enabled']) ? 1 : 0;
        $tgToken = trim((string) ($body['telegram_bot_token'] ?? ''));
        $tgChat = trim((string) ($body['telegram_chat_id'] ?? ''));
        $lineEnabled = !empty($body['line_oa_enabled']) ? 1 : 0;
        $lineToken = trim((string) ($body['line_channel_token'] ?? ''));
        $lineTarget = trim((string) ($body['line_target_id'] ?? ''));
        $whEnabled = !empty($body['webhook_enabled']) ? 1 : 0;
        $whUrl = trim((string) ($body['webhook_url'] ?? ''));
        $cooldown = isset($body['alert_cooldown_min']) && is_numeric($body['alert_cooldown_min'])
            ? max(1, min(1440, (int) $body['alert_cooldown_min']))
            : 15;

        if ($whEnabled === 1 && $whUrl !== '') {
            $scheme = strtolower((string) parse_url($whUrl, PHP_URL_SCHEME));
            if ($scheme !== 'http' && $scheme !== 'https') {
                sfAdminJson(['ok' => false, 'error' => 'Webhook URL ต้องขึ้นต้นด้วย http:// หรือ https://'], 422);
            }
        }

        $stmt = $pdo->prepare(
            'INSERT INTO sf_alert_settings
               (device_id, telegram_enabled, telegram_bot_token, telegram_chat_id, line_oa_enabled, line_channel_token, line_target_id, webhook_enabled, webhook_url, alert_cooldown_min)
             VALUES
               (:device_id, :tg_en, :tg_tok, :tg_chat, :line_en, :line_tok, :line_target, :wh_en, :wh_url, :cooldown)
             ON DUPLICATE KEY UPDATE
               telegram_enabled = VALUES(telegram_enabled),
               telegram_bot_token = VALUES(telegram_bot_token),
               telegram_chat_id = VALUES(telegram_chat_id),
               line_oa_enabled = VALUES(line_oa_enabled),
               line_channel_token = VALUES(line_channel_token),
               line_target_id = VALUES(line_target_id),
               webhook_enabled = VALUES(webhook_enabled),
               webhook_url = VALUES(webhook_url),
               alert_cooldown_min = VALUES(alert_cooldown_min)'
        );
        $stmt->execute([
            'device_id' => $deviceId,
            'tg_en' => $tgEnabled,
            'tg_tok' => $tgToken !== '' ? mb_substr($tgToken, 0, 255, 'UTF-8') : null,
            'tg_chat' => $tgChat !== '' ? mb_substr($tgChat, 0, 120, 'UTF-8') : null,
            'line_en' => $lineEnabled,
            'line_tok' => $lineToken !== '' ? mb_substr($lineToken, 0, 255, 'UTF-8') : null,
            'line_target' => $lineTarget !== '' ? mb_substr($lineTarget, 0, 120, 'UTF-8') : null,
            'wh_en' => $whEnabled,
            'wh_url' => $whUrl !== '' ? mb_substr($whUrl, 0, 255, 'UTF-8') : null,
            'cooldown' => $cooldown,
        ]);

        sfLogAdminAction($pdo, $deviceId, 0, 'admin_crud', 1, 'บันทึกตั้งค่าการแจ้งเตือน (Telegram/LINE/Webhook)');

        sfAdminJson([
            'ok' => true,
            'settings' => sfFetchAlertSettings($pdo, $deviceId),
        ]);
    }

    if ($action === 'alert_test' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $deviceId = sfResolveDeviceId($pdo, $body);
        $res = sfDispatchAlert(
            $pdo,
            $deviceId,
            'info',
            'test_alert',
            'ทดสอบการแจ้งเตือนจากระบบ Omkoi Smart Farm (' . date('Y-m-d H:i:s') . ')',
            true
        );

        sfAdminJson([
            'ok' => true,
            'result' => $res,
            'alerts' => sfFetchDeviceAlerts($pdo, $deviceId, 25),
        ]);
    }

    if ($action === 'alert_ack' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $deviceId = sfResolveDeviceId($pdo, $body);
        if (!empty($body['ack_all'])) {
            $pdo->prepare('UPDATE sf_alerts SET is_acknowledged = 1 WHERE device_id = :device_id')
                ->execute(['device_id' => $deviceId]);
        } else {
            $alertId = isset($body['alert_id']) && is_numeric($body['alert_id']) ? (int) $body['alert_id'] : 0;
            if ($alertId <= 0) {
                sfAdminJson(['ok' => false, 'error' => 'ระบุ alert_id ไม่ถูกต้อง'], 422);
            }
            $pdo->prepare('UPDATE sf_alerts SET is_acknowledged = 1 WHERE id = :id')
                ->execute(['id' => $alertId]);
        }

        sfAdminJson([
            'ok' => true,
            'alerts' => sfFetchDeviceAlerts($pdo, $deviceId, 25),
        ]);
    }

    if ($action === 'calibration_logs' && $method === 'GET') {
        $deviceId = sfResolveDeviceId($pdo, $_GET);
        $stmt = $pdo->prepare(
            'SELECT c.*, s.sensor_key, s.sensor_name, s.unit
             FROM sf_calibration_logs c
             JOIN sf_sensors s ON s.id = c.sensor_id
             WHERE s.device_id = :device_id
             ORDER BY c.created_at DESC, c.id DESC
             LIMIT 30'
        );
        $stmt->execute(['device_id' => $deviceId]);

        $logs = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'sensor_id' => (int) $row['sensor_id'],
                'sensor_key' => (string) $row['sensor_key'],
                'sensor_name' => (string) $row['sensor_name'],
                'unit' => (string) $row['unit'],
                'old_gain' => (float) $row['old_gain'],
                'old_offset' => (float) $row['old_offset'],
                'new_gain' => (float) $row['new_gain'],
                'new_offset' => (float) $row['new_offset'],
                'calibrated_by' => (string) $row['calibrated_by'],
                'note' => $row['note'] !== null ? (string) $row['note'] : '',
                'created_at' => (string) $row['created_at'],
            ];
        }, $stmt->fetchAll());

        sfAdminJson(['ok' => true, 'logs' => $logs]);
    }

    if ($action === 'sensor_list' && $method === 'GET') {
        $deviceId = sfResolveDeviceId($pdo, $_GET);
        sfAdminJson([
            'ok' => true,
            'device_id' => $deviceId,
            'sensors' => sfFetchDeviceSensors($pdo, $deviceId),
        ]);
    }

    if ($action === 'sensor_save' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $admin = getCurrentAdmin();
        $adminUser = $admin !== null ? $admin['username'] : 'admin';

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        $deviceId = sfResolveDeviceId($pdo, $body);
        $sensorKey = strtolower(trim((string) ($body['sensor_key'] ?? '')));
        $sensorName = trim((string) ($body['sensor_name'] ?? ''));
        $sensorType = trim((string) ($body['sensor_type'] ?? 'custom'));
        $unit = trim((string) ($body['unit'] ?? ''));
        $pinLabel = trim((string) ($body['pin_label'] ?? ''));
        $minThreshold = isset($body['min_threshold']) && is_numeric($body['min_threshold']) ? round((float) $body['min_threshold'], 2) : 0.0;
        $maxThreshold = isset($body['max_threshold']) && is_numeric($body['max_threshold']) ? round((float) $body['max_threshold'], 2) : 100.0;
        $validMin = isset($body['valid_min']) && $body['valid_min'] !== '' && is_numeric($body['valid_min']) ? round((float) $body['valid_min'], 2) : null;
        $validMax = isset($body['valid_max']) && $body['valid_max'] !== '' && is_numeric($body['valid_max']) ? round((float) $body['valid_max'], 2) : null;
        $calGain = isset($body['cal_gain']) && is_numeric($body['cal_gain']) ? round((float) $body['cal_gain'], 4) : 1.0;
        $calOffset = isset($body['cal_offset']) && is_numeric($body['cal_offset']) ? round((float) $body['cal_offset'], 4) : 0.0;
        $calNote = trim((string) ($body['cal_note'] ?? ''));
        $isActive = array_key_exists('is_active', $body) ? ((int) (bool) $body['is_active']) : 1;
        $sortOrder = isset($body['sort_order']) && is_numeric($body['sort_order']) ? (int) $body['sort_order'] : 10;

        if (preg_match('/^[a-z][a-z0-9_]{1,59}$/', $sensorKey) !== 1) {
            sfAdminJson(['ok' => false, 'error' => 'รหัสเซนเซอร์ (sensor_key) ต้องขึ้นต้นด้วย a-z และใช้เฉพาะ a-z, 0-9, _'], 422);
        }
        if ($sensorName === '') {
            sfAdminJson(['ok' => false, 'error' => 'กรุณาระบุชื่อเซนเซอร์'], 422);
        }
        if (!in_array($sensorType, ['temp', 'humidity', 'soil', 'soil_deep', 'light', 'ph', 'ec', 'leaf_wetness', 'rssi', 'custom'], true)) {
            sfAdminJson(['ok' => false, 'error' => 'ประเภทเซนเซอร์ไม่ถูกต้อง'], 422);
        }
        if ($minThreshold >= $maxThreshold) {
            sfAdminJson(['ok' => false, 'error' => 'เกณฑ์ต่ำสุดต้องน้อยกว่าเกณฑ์สูงสุด'], 422);
        }
        if ($validMin !== null && $validMax !== null && $validMin >= $validMax) {
            sfAdminJson(['ok' => false, 'error' => 'ช่วงกายภาพต่ำสุด (valid_min) ต้องน้อยกว่าสูงสุด (valid_max)'], 422);
        }

        if ($id > 0) {
            $oldStmt = $pdo->prepare('SELECT cal_gain, cal_offset FROM sf_sensors WHERE id = :id AND device_id = :device_id LIMIT 1');
            $oldStmt->execute(['id' => $id, 'device_id' => $deviceId]);
            $oldRow = $oldStmt->fetch();
            if ($oldRow === false) {
                sfAdminJson(['ok' => false, 'error' => 'ไม่พบเซนเซอร์ที่ต้องการแก้ไข'], 404);
            }

            $oldGain = (float) $oldRow['cal_gain'];
            $oldOffset = (float) $oldRow['cal_offset'];
            $calChanged = (abs($oldGain - $calGain) > 0.00001) || (abs($oldOffset - $calOffset) > 0.00001) || $calNote !== '';

            $stmt = $pdo->prepare(
                'UPDATE sf_sensors
                 SET sensor_key = :sensor_key,
                     sensor_name = :sensor_name,
                     sensor_type = :sensor_type,
                     unit = :unit,
                     pin_label = :pin_label,
                     min_threshold = :min_threshold,
                     max_threshold = :max_threshold,
                     valid_min = :valid_min,
                     valid_max = :valid_max,
                     fault_status = \'ok\',
                     cal_gain = :cal_gain,
                     cal_offset = :cal_offset,
                     last_calibrated_at = CASE WHEN :cal_changed = 1 THEN NOW() ELSE last_calibrated_at END,
                     calibrated_by = CASE WHEN :cal_changed_by = 1 THEN :calibrated_by ELSE calibrated_by END,
                     is_active = :is_active,
                     sort_order = :sort_order
                 WHERE id = :id AND device_id = :device_id'
            );
            $stmt->execute([
                'sensor_key' => $sensorKey,
                'sensor_name' => mb_substr($sensorName, 0, 120, 'UTF-8'),
                'sensor_type' => $sensorType,
                'unit' => mb_substr($unit, 0, 32, 'UTF-8'),
                'pin_label' => mb_substr($pinLabel, 0, 64, 'UTF-8'),
                'min_threshold' => $minThreshold,
                'max_threshold' => $maxThreshold,
                'valid_min' => $validMin,
                'valid_max' => $validMax,
                'cal_gain' => $calGain,
                'cal_offset' => $calOffset,
                'cal_changed' => $calChanged ? 1 : 0,
                'cal_changed_by' => $calChanged ? 1 : 0,
                'calibrated_by' => $adminUser,
                'is_active' => $isActive,
                'sort_order' => $sortOrder,
                'id' => $id,
                'device_id' => $deviceId,
            ]);

            if ($calChanged) {
                $pdo->prepare(
                    'INSERT INTO sf_calibration_logs (sensor_id, old_gain, old_offset, new_gain, new_offset, calibrated_by, note)
                     VALUES (:sensor_id, :old_gain, :old_offset, :new_gain, :new_offset, :calibrated_by, :note)'
                )->execute([
                    'sensor_id' => $id,
                    'old_gain' => $oldGain,
                    'old_offset' => $oldOffset,
                    'new_gain' => $calGain,
                    'new_offset' => $calOffset,
                    'calibrated_by' => $adminUser,
                    'note' => $calNote !== '' ? mb_substr($calNote, 0, 255, 'UTF-8') : null,
                ]);
            }

            sfLogAdminAction($pdo, $deviceId, 0, 'admin_crud', $isActive, "แก้ไขเซนเซอร์ {$sensorName} ({$sensorKey})");
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO sf_sensors
                   (device_id, sensor_key, sensor_name, sensor_type, unit, pin_label, min_threshold, max_threshold, valid_min, valid_max, fault_status, cal_gain, cal_offset, last_calibrated_at, calibrated_by, is_active, sort_order)
                 VALUES
                   (:device_id, :sensor_key, :sensor_name, :sensor_type, :unit, :pin_label, :min_threshold, :max_threshold, :valid_min, :valid_max, \'ok\', :cal_gain, :cal_offset, NOW(), :calibrated_by, :is_active, :sort_order)'
            );
            $stmt->execute([
                'device_id' => $deviceId,
                'sensor_key' => $sensorKey,
                'sensor_name' => mb_substr($sensorName, 0, 120, 'UTF-8'),
                'sensor_type' => $sensorType,
                'unit' => mb_substr($unit, 0, 32, 'UTF-8'),
                'pin_label' => mb_substr($pinLabel, 0, 64, 'UTF-8'),
                'min_threshold' => $minThreshold,
                'max_threshold' => $maxThreshold,
                'valid_min' => $validMin,
                'valid_max' => $validMax,
                'cal_gain' => $calGain,
                'cal_offset' => $calOffset,
                'calibrated_by' => $adminUser,
                'is_active' => $isActive,
                'sort_order' => $sortOrder,
            ]);
            $id = (int) $pdo->lastInsertId();
            sfLogAdminAction($pdo, $deviceId, 0, 'admin_crud', $isActive, "เพิ่มเซนเซอร์ {$sensorName} ({$sensorKey})");
        }

        $savedStmt = $pdo->prepare('SELECT * FROM sf_sensors WHERE id = :id LIMIT 1');
        $savedStmt->execute(['id' => $id]);
        $saved = $savedStmt->fetch();

        sfAdminJson([
            'ok' => true,
            'sensor' => $saved !== false ? sfFormatAdminSensor($saved) : null,
            'sensors' => sfFetchDeviceSensors($pdo, $deviceId),
        ]);
    }

    if ($action === 'sensor_delete' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        if ($id <= 0) {
            sfAdminJson(['ok' => false, 'error' => 'ระบุ ID เซนเซอร์ไม่ถูกต้อง'], 422);
        }

        $rowStmt = $pdo->prepare('SELECT device_id, sensor_name, sensor_key FROM sf_sensors WHERE id = :id LIMIT 1');
        $rowStmt->execute(['id' => $id]);
        $row = $rowStmt->fetch();
        if ($row === false) {
            sfAdminJson(['ok' => false, 'error' => 'ไม่พบเซนเซอร์ที่ต้องการลบ'], 404);
        }

        $deviceId = (int) $row['device_id'];
        $pdo->prepare('DELETE FROM sf_sensors WHERE id = :id')->execute(['id' => $id]);
        sfLogAdminAction($pdo, $deviceId, 0, 'admin_crud', 0, "ลบเซนเซอร์ {$row['sensor_name']} ({$row['sensor_key']})");

        sfAdminJson([
            'ok' => true,
            'sensors' => sfFetchDeviceSensors($pdo, $deviceId),
        ]);
    }

    if ($action === 'switch_list' && $method === 'GET') {
        $deviceId = sfResolveDeviceId($pdo, $_GET);
        sfAdminJson([
            'ok' => true,
            'device_id' => $deviceId,
            'switches' => sfFetchDeviceSwitches($pdo, $deviceId),
        ]);
    }

    if ($action === 'switch_save' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        $deviceId = sfResolveDeviceId($pdo, $body);
        $channelNo = filter_var($body['channel_no'] ?? null, FILTER_VALIDATE_INT);
        $switchName = trim((string) ($body['switch_name'] ?? ''));
        $loadType = trim((string) ($body['load_type'] ?? 'Relay Output'));
        $gpioPin = trim((string) ($body['gpio_pin'] ?? ''));
        $switchRole = trim((string) ($body['switch_role'] ?? 'other'));
        $vpdGuardEnabled = !empty($body['vpd_guard_enabled']) ? 1 : 0;
        $controlMode = trim((string) ($body['control_mode'] ?? 'manual'));
        $autoSensorKey = strtolower(trim((string) ($body['auto_sensor_key'] ?? 'soil_moisture_pct')));
        $autoMin = isset($body['auto_min']) && is_numeric($body['auto_min']) ? round((float) $body['auto_min'], 2) : 40.0;
        $autoMax = isset($body['auto_max']) && is_numeric($body['auto_max']) ? round((float) $body['auto_max'], 2) : 70.0;
        $timerStart = sfNormalizeTime($body['timer_start'] ?? null);
        $timerEnd = sfNormalizeTime($body['timer_end'] ?? null);
        $isActive = array_key_exists('is_active', $body) ? ((int) (bool) $body['is_active']) : 1;

        if ($channelNo === false || $channelNo < 1 || $channelNo > 16) {
            sfAdminJson(['ok' => false, 'error' => 'หมายเลขช่องรีเลย์ (channel_no) ต้องอยู่ระหว่าง 1–16'], 422);
        }
        if ($switchName === '') {
            sfAdminJson(['ok' => false, 'error' => 'กรุณาระบุชื่อสวิตช์/อุปกรณ์ควบคุม'], 422);
        }
        if (!in_array($switchRole, ['pump', 'valve', 'fan', 'mist', 'other'], true)) {
            sfAdminJson(['ok' => false, 'error' => 'บทบาทอุปกรณ์ (switch_role) ไม่ถูกต้อง'], 422);
        }
        if (!in_array($controlMode, ['manual', 'auto', 'timer'], true)) {
            sfAdminJson(['ok' => false, 'error' => 'โหมดควบคุมไม่ถูกต้อง'], 422);
        }
        if ($autoMin >= $autoMax) {
            sfAdminJson(['ok' => false, 'error' => 'ค่าต่ำสุด (Min) ต้องน้อยกว่าค่าสูงสุด (Max)'], 422);
        }
        if ($controlMode === 'timer' && ($timerStart === null || $timerEnd === null)) {
            sfAdminJson(['ok' => false, 'error' => 'กรุณาระบุเวลาเริ่มต้นและเวลาสิ้นสุดสำหรับโหมดตั้งเวลา'], 422);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE sf_switches
                 SET channel_no = :channel_no,
                     switch_name = :switch_name,
                     load_type = :load_type,
                     gpio_pin = :gpio_pin,
                     switch_role = :switch_role,
                     vpd_guard_enabled = :vpd_guard_enabled,
                     control_mode = :control_mode,
                     auto_sensor_key = :auto_sensor_key,
                     auto_min = :auto_min,
                     auto_max = :auto_max,
                     timer_start = :timer_start,
                     timer_end = :timer_end,
                     is_active = :is_active
                 WHERE id = :id AND device_id = :device_id'
            );
            $stmt->execute([
                'channel_no' => $channelNo,
                'switch_name' => mb_substr($switchName, 0, 120, 'UTF-8'),
                'load_type' => mb_substr($loadType, 0, 120, 'UTF-8'),
                'gpio_pin' => mb_substr($gpioPin, 0, 32, 'UTF-8'),
                'switch_role' => $switchRole,
                'vpd_guard_enabled' => $vpdGuardEnabled,
                'control_mode' => $controlMode,
                'auto_sensor_key' => mb_substr($autoSensorKey, 0, 60, 'UTF-8'),
                'auto_min' => $autoMin,
                'auto_max' => $autoMax,
                'timer_start' => $timerStart,
                'timer_end' => $timerEnd,
                'is_active' => $isActive,
                'id' => $id,
                'device_id' => $deviceId,
            ]);
            sfLogAdminAction($pdo, $deviceId, $channelNo, 'admin_crud', $isActive, "แก้ไขรีเลย์ Ch{$channelNo}: {$switchName} ({$switchRole}/{$controlMode})");
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO sf_switches
                   (device_id, channel_no, switch_name, load_type, gpio_pin, switch_role, control_mode, is_on, vpd_guard_enabled, auto_sensor_key, auto_min, auto_max, timer_start, timer_end, is_active)
                 VALUES
                   (:device_id, :channel_no, :switch_name, :load_type, :gpio_pin, :switch_role, :control_mode, 0, :vpd_guard_enabled, :auto_sensor_key, :auto_min, :auto_max, :timer_start, :timer_end, :is_active)'
            );
            $stmt->execute([
                'device_id' => $deviceId,
                'channel_no' => $channelNo,
                'switch_name' => mb_substr($switchName, 0, 120, 'UTF-8'),
                'load_type' => mb_substr($loadType, 0, 120, 'UTF-8'),
                'gpio_pin' => mb_substr($gpioPin, 0, 32, 'UTF-8'),
                'switch_role' => $switchRole,
                'control_mode' => $controlMode,
                'vpd_guard_enabled' => $vpdGuardEnabled,
                'auto_sensor_key' => mb_substr($autoSensorKey, 0, 60, 'UTF-8'),
                'auto_min' => $autoMin,
                'auto_max' => $autoMax,
                'timer_start' => $timerStart,
                'timer_end' => $timerEnd,
                'is_active' => $isActive,
            ]);
            $id = (int) $pdo->lastInsertId();
            sfLogAdminAction($pdo, $deviceId, $channelNo, 'admin_crud', $isActive, "เพิ่มรีเลย์ Ch{$channelNo}: {$switchName}");
        }

        $savedStmt = $pdo->prepare('SELECT * FROM sf_switches WHERE id = :id LIMIT 1');
        $savedStmt->execute(['id' => $id]);
        $saved = $savedStmt->fetch();

        sfAdminJson([
            'ok' => true,
            'switch' => $saved !== false ? sfFormatAdminSwitch($saved) : null,
            'switches' => sfFetchDeviceSwitches($pdo, $deviceId),
        ]);
    }

    if ($action === 'switch_delete' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        if ($id <= 0) {
            sfAdminJson(['ok' => false, 'error' => 'ระบุ ID รีเลย์ไม่ถูกต้อง'], 422);
        }

        $rowStmt = $pdo->prepare('SELECT device_id, channel_no, switch_name FROM sf_switches WHERE id = :id LIMIT 1');
        $rowStmt->execute(['id' => $id]);
        $row = $rowStmt->fetch();
        if ($row === false) {
            sfAdminJson(['ok' => false, 'error' => 'ไม่พบรีเลย์ที่ต้องการลบ'], 404);
        }

        $deviceId = (int) $row['device_id'];
        $pdo->prepare('DELETE FROM sf_switches WHERE id = :id')->execute(['id' => $id]);
        sfLogAdminAction($pdo, $deviceId, (int) $row['channel_no'], 'admin_crud', 0, "ลบรีเลย์ Ch{$row['channel_no']}: {$row['switch_name']}");

        sfAdminJson([
            'ok' => true,
            'switches' => sfFetchDeviceSwitches($pdo, $deviceId),
        ]);
    }

    if ($action === 'switch_toggle' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $deviceId = sfResolveDeviceId($pdo, $body);
        $channelNo = filter_var($body['channel_no'] ?? null, FILTER_VALIDATE_INT);
        $isOnRaw = $body['is_on'] ?? null;

        if ($channelNo === false || $channelNo < 1 || $channelNo > 16) {
            sfAdminJson(['ok' => false, 'error' => 'หมายเลขช่องรีเลย์ไม่ถูกต้อง'], 422);
        }
        if (!is_bool($isOnRaw) && $isOnRaw !== 0 && $isOnRaw !== 1 && $isOnRaw !== '0' && $isOnRaw !== '1') {
            sfAdminJson(['ok' => false, 'error' => 'สถานะ is_on ไม่ถูกต้อง'], 422);
        }
        $newState = (int) (bool) $isOnRaw;

        $devStmt = $pdo->prepare('SELECT interlock_enabled, valve_delay_sec FROM sf_devices WHERE id = :id LIMIT 1');
        $devStmt->execute(['id' => $deviceId]);
        $devMeta = $devStmt->fetch() ?: ['interlock_enabled' => 1, 'valve_delay_sec' => 25];
        $interlockEnabled = (int) ($devMeta['interlock_enabled'] ?? 1) === 1;

        $checkStmt = $pdo->prepare('SELECT * FROM sf_switches WHERE device_id = :device_id AND channel_no = :channel_no LIMIT 1');
        $checkStmt->execute(['device_id' => $deviceId, 'channel_no' => $channelNo]);
        $existing = $checkStmt->fetch();
        if ($existing === false) {
            sfAdminJson(['ok' => false, 'error' => 'ไม่พบช่องรีเลย์ที่ระบุ'], 404);
        }

        $role = (string) ($existing['switch_role'] ?? 'other');
        $interlockNote = null;

        if ($interlockEnabled) {
            if ($role === 'pump' && $newState === 1) {
                $openValvesStmt = $pdo->prepare(
                    "SELECT id FROM sf_switches WHERE device_id = :device_id AND is_active = 1 AND switch_role = 'valve' AND is_on = 1"
                );
                $openValvesStmt->execute(['device_id' => $deviceId]);
                if ($openValvesStmt->fetchColumn() === false) {
                    $primaryValveStmt = $pdo->prepare(
                        "SELECT id, channel_no, switch_name FROM sf_switches
                         WHERE device_id = :device_id AND is_active = 1 AND switch_role = 'valve'
                         ORDER BY channel_no ASC LIMIT 1"
                    );
                    $primaryValveStmt->execute(['device_id' => $deviceId]);
                    $primaryValve = $primaryValveStmt->fetch();
                    if ($primaryValve !== false) {
                        $pdo->prepare('UPDATE sf_switches SET is_on = 1, activated_at = NOW() WHERE id = :id')
                            ->execute(['id' => (int) $primaryValve['id']]);
                        $interlockNote = "Interlock: เปิด {$primaryValve['switch_name']} อัตโนมัติก่อนเริ่มปั๊มน้ำ (หน่วงวาล์ว {$devMeta['valve_delay_sec']}s)";
                        sfLogAdminAction($pdo, $deviceId, (int) $primaryValve['channel_no'], 'failsafe_interlock', 1, $interlockNote);
                    }
                }
            } elseif ($role === 'valve' && $newState === 0) {
                $otherOpenValves = $pdo->prepare(
                    "SELECT COUNT(*) FROM sf_switches
                     WHERE device_id = :device_id AND is_active = 1 AND switch_role = 'valve' AND is_on = 1 AND id != :id"
                );
                $otherOpenValves->execute(['device_id' => $deviceId, 'id' => (int) $existing['id']]);
                if ((int) $otherOpenValves->fetchColumn() === 0) {
                    $runningPumps = $pdo->prepare(
                        "SELECT id, channel_no, switch_name FROM sf_switches
                         WHERE device_id = :device_id AND is_active = 1 AND switch_role = 'pump' AND is_on = 1"
                    );
                    $runningPumps->execute(['device_id' => $deviceId]);
                    foreach ($runningPumps->fetchAll() as $pump) {
                        $pdo->prepare('UPDATE sf_switches SET is_on = 0, activated_at = NULL WHERE id = :id')
                            ->execute(['id' => (int) $pump['id']]);
                        $interlockNote = "Interlock: หยุด {$pump['switch_name']} อัตโนมัติก่อนปิดวาล์วตัวสุดท้าย";
                        sfLogAdminAction($pdo, $deviceId, (int) $pump['channel_no'], 'failsafe_interlock', 0, $interlockNote);
                    }
                }
            }
        }

        if ($newState === 1) {
            $pdo->prepare("UPDATE sf_switches SET is_on = 1, activated_at = NOW(), control_mode = 'manual' WHERE id = :id")
                ->execute(['id' => (int) $existing['id']]);
        } else {
            $pdo->prepare("UPDATE sf_switches SET is_on = 0, activated_at = NULL, control_mode = 'manual' WHERE id = :id")
                ->execute(['id' => (int) $existing['id']]);
        }

        $note = $newState === 1 ? 'ผู้ดูแลสั่งเปิดด้วยตนเอง' : 'ผู้ดูแลสั่งปิดด้วยตนเอง';
        sfLogAdminAction($pdo, $deviceId, $channelNo, 'web_manual', $newState, $note);

        $freshStmt = $pdo->prepare('SELECT * FROM sf_switches WHERE id = :id LIMIT 1');
        $freshStmt->execute(['id' => (int) $existing['id']]);
        $fresh = $freshStmt->fetch();

        sfAdminJson([
            'ok' => true,
            'interlock_note' => $interlockNote,
            'switch' => $fresh !== false ? sfFormatAdminSwitch($fresh) : null,
            'switches' => sfFetchDeviceSwitches($pdo, $deviceId),
            'logs' => sfFetchAdminLogs($pdo, $deviceId, 20),
        ]);
    }

    if ($action === 'snapshot_list' && $method === 'GET') {
        $deviceId = sfResolveDeviceId($pdo, $_GET);
        sfAdminJson([
            'ok' => true,
            'device_id' => $deviceId,
            'snapshots' => sfFetchDeviceSnapshots($pdo, $deviceId, 20),
        ]);
    }

    if ($action === 'snapshot_upload' && $method === 'POST') {
        sfRequireCsrf($_POST);

        $deviceId = sfResolveDeviceId($pdo, $_POST);
        $caption = trim((string) ($_POST['caption'] ?? ''));

        if (!isset($_FILES['photo']) || !is_array($_FILES['photo']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            sfAdminJson(['ok' => false, 'error' => 'กรุณาเลือกไฟล์ภาพที่ต้องการอัปโหลด (JPG/PNG/WebP ไม่เกิน 5MB)'], 422);
        }

        $file = $_FILES['photo'];
        if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            sfAdminJson(['ok' => false, 'error' => 'ขนาดไฟล์ภาพต้องไม่เกิน 5 MB'], 422);
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mime) || !array_key_exists($mime, $extMap)) {
            sfAdminJson(['ok' => false, 'error' => 'รองรับเฉพาะไฟล์ภาพ JPG, PNG หรือ WebP เท่านั้น'], 422);
        }

        $uploadDir = dirname(__DIR__) . '/uploads/snapshots';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            sfAdminJson(['ok' => false, 'error' => 'ไม่สามารถสร้างโฟลเดอร์จัดเก็บภาพได้'], 500);
        }

        $filename = 'snap_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];
        $destPath = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            sfAdminJson(['ok' => false, 'error' => 'บันทึกไฟล์ภาพไม่สำเร็จ'], 500);
        }

        $latestStmt = $pdo->prepare(
            'SELECT temperature_c, soil_moisture_pct, vpd_kpa
             FROM sf_sensor_readings
             WHERE device_id = :device_id
             ORDER BY recorded_at DESC, id DESC LIMIT 1'
        );
        $latestStmt->execute(['device_id' => $deviceId]);
        $latest = $latestStmt->fetch();

        $relPath = 'uploads/snapshots/' . $filename;
        $insStmt = $pdo->prepare(
            'INSERT INTO sf_snapshots (device_id, image_path, caption, temp_c, soil_pct, vpd_kpa)
             VALUES (:device_id, :image_path, :caption, :temp_c, :soil_pct, :vpd_kpa)'
        );
        $insStmt->execute([
            'device_id' => $deviceId,
            'image_path' => $relPath,
            'caption' => mb_substr($caption !== '' ? $caption : 'ภาพถ่ายแปลงเกษตร', 0, 255, 'UTF-8'),
            'temp_c' => $latest !== false ? (float) $latest['temperature_c'] : null,
            'soil_pct' => $latest !== false ? (float) $latest['soil_moisture_pct'] : null,
            'vpd_kpa' => ($latest !== false && $latest['vpd_kpa'] !== null) ? (float) $latest['vpd_kpa'] : null,
        ]);
        $snapId = (int) $pdo->lastInsertId();

        sfLogAdminAction($pdo, $deviceId, 0, 'admin_crud', 1, 'อัปโหลดภาพถ่ายแปลง: ' . ($caption !== '' ? $caption : $filename));

        $snapStmt = $pdo->prepare('SELECT * FROM sf_snapshots WHERE id = :id LIMIT 1');
        $snapStmt->execute(['id' => $snapId]);
        $snapRow = $snapStmt->fetch();

        sfAdminJson([
            'ok' => true,
            'snapshot' => $snapRow !== false ? [
                'id' => (int) $snapRow['id'],
                'device_id' => (int) $snapRow['device_id'],
                'image_path' => (string) $snapRow['image_path'],
                'caption' => (string) $snapRow['caption'],
                'temp_c' => $snapRow['temp_c'] !== null ? (float) $snapRow['temp_c'] : null,
                'soil_pct' => $snapRow['soil_pct'] !== null ? (float) $snapRow['soil_pct'] : null,
                'vpd_kpa' => $snapRow['vpd_kpa'] !== null ? (float) $snapRow['vpd_kpa'] : null,
                'captured_at' => (string) $snapRow['captured_at'],
            ] : null,
            'snapshots' => sfFetchDeviceSnapshots($pdo, $deviceId, 20),
        ]);
    }

    if ($action === 'snapshot_delete' && $method === 'POST') {
        $body = sfAdminReadJson();
        sfRequireCsrf($body);

        $id = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
        if ($id <= 0) {
            sfAdminJson(['ok' => false, 'error' => 'ระบุ ID ภาพถ่ายไม่ถูกต้อง'], 422);
        }

        $rowStmt = $pdo->prepare('SELECT device_id, image_path FROM sf_snapshots WHERE id = :id LIMIT 1');
        $rowStmt->execute(['id' => $id]);
        $row = $rowStmt->fetch();
        if ($row === false) {
            sfAdminJson(['ok' => false, 'error' => 'ไม่พบภาพถ่ายที่ต้องการลบ'], 404);
        }

        $deviceId = (int) $row['device_id'];
        $relPath = (string) $row['image_path'];
        $pdo->prepare('DELETE FROM sf_snapshots WHERE id = :id')->execute(['id' => $id]);

        if (str_starts_with($relPath, 'uploads/snapshots/') && !str_contains($relPath, '..')) {
            $fullPath = dirname(__DIR__) . '/' . $relPath;
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        sfLogAdminAction($pdo, $deviceId, 0, 'admin_crud', 0, 'ลบภาพถ่ายแปลง #' . $id);

        sfAdminJson([
            'ok' => true,
            'snapshots' => sfFetchDeviceSnapshots($pdo, $deviceId, 20),
        ]);
    }

    sfAdminJson(['ok' => false, 'error' => 'Unknown action or HTTP method'], 400);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        sfAdminJson(['ok' => false, 'error' => 'ข้อมูลซ้ำกับที่มีอยู่แล้ว (เช่น รหัสอุปกรณ์, sensor_key หรือช่องรีเลย์ซ้ำ)'], 409);
    }
    error_log('Standalone SmartFarm admin API PDO error: ' . $exception->getMessage());
    sfAdminJson(['ok' => false, 'error' => 'เกิดข้อผิดพลาดฐานข้อมูล'], 500);
} catch (Throwable $exception) {
    error_log('Standalone SmartFarm admin API error: ' . $exception->getMessage());
    sfAdminJson(['ok' => false, 'error' => 'เกิดข้อผิดพลาดภายในระบบ'], 500);
}
