<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/crop_profiles.php';
require_once __DIR__ . '/../includes/alerts.php';

sfStartSession();

function sfJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sfReadJson(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        sfJson(['ok' => false, 'error' => 'Invalid JSON payload'], 400);
    }
    return $decoded;
}

function sfFormatPublicDevice(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'device_code' => (string) $row['device_code'],
        'device_name' => (string) $row['device_name'],
        'zone_name' => (string) $row['zone_name'],
        'location_note' => $row['location_note'] !== null ? (string) $row['location_note'] : null,
        'status' => (string) $row['status'],
        'comm_protocol' => (string) ($row['comm_protocol'] ?? 'wifi_http'),
        'lorawan_dev_eui' => isset($row['lorawan_dev_eui']) && $row['lorawan_dev_eui'] !== null ? (string) $row['lorawan_dev_eui'] : null,
        'interlock_enabled' => (int) ($row['interlock_enabled'] ?? 1),
        'valve_delay_sec' => (int) ($row['valve_delay_sec'] ?? 25),
        'max_runtime_min' => (int) ($row['max_runtime_min'] ?? 15),
        'offline_timeout_min' => (int) ($row['offline_timeout_min'] ?? 5),
        'crop_profile_key' => (string) ($row['crop_profile_key'] ?? 'lettuce_highland'),
        'last_seen_at' => $row['last_seen_at'] !== null ? (string) $row['last_seen_at'] : null,
        'created_at' => (string) $row['created_at'],
    ];
}

function sfFormatReading(array $row): array
{
    $values = [];
    if (isset($row['values_json']) && is_string($row['values_json']) && $row['values_json'] !== '') {
        $decoded = json_decode($row['values_json'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $k => $v) {
                if (is_numeric($v)) {
                    $values[(string) $k] = round((float) $v, 2);
                }
            }
        }
    }

    $core = [
        'temperature_c' => (float) $row['temperature_c'],
        'air_humidity_pct' => (float) $row['air_humidity_pct'],
        'soil_moisture_pct' => (float) $row['soil_moisture_pct'],
        'light_klux' => (float) $row['light_klux'],
    ];
    foreach ($core as $k => $v) {
        if (!array_key_exists($k, $values)) {
            $values[$k] = $v;
        }
    }

    return [
        'id' => (int) $row['id'],
        'device_id' => (int) $row['device_id'],
        'temperature_c' => $core['temperature_c'],
        'air_humidity_pct' => $core['air_humidity_pct'],
        'soil_moisture_pct' => $core['soil_moisture_pct'],
        'light_klux' => $core['light_klux'],
        'vpd_kpa' => $row['vpd_kpa'] !== null ? (float) $row['vpd_kpa'] : null,
        'values' => $values,
        'source' => isset($row['source']) ? (string) $row['source'] : 'esp32',
        'recorded_at' => (string) $row['recorded_at'],
    ];
}

function sfFormatSensor(array $row, ?array $latestValues = null): array
{
    $key = (string) $row['sensor_key'];
    $min = (float) $row['min_threshold'];
    $max = (float) $row['max_threshold'];
    $faultStatus = (string) ($row['fault_status'] ?? 'ok');
    $val = ($latestValues !== null && array_key_exists($key, $latestValues)) ? (float) $latestValues[$key] : null;

    $status = 'unknown';
    if ($faultStatus === 'fault') {
        $status = 'fault';
    } elseif ($val !== null) {
        if ($val < $min) {
            $status = 'low';
        } elseif ($val > $max) {
            $status = 'high';
        } else {
            $status = 'ok';
        }
    }

    return [
        'id' => (int) $row['id'],
        'device_id' => (int) $row['device_id'],
        'sensor_key' => $key,
        'sensor_name' => (string) $row['sensor_name'],
        'sensor_type' => (string) $row['sensor_type'],
        'unit' => (string) $row['unit'],
        'pin_label' => (string) $row['pin_label'],
        'min_threshold' => $min,
        'max_threshold' => $max,
        'valid_min' => $row['valid_min'] !== null ? (float) $row['valid_min'] : null,
        'valid_max' => $row['valid_max'] !== null ? (float) $row['valid_max'] : null,
        'fault_status' => $faultStatus,
        'cal_gain' => (float) $row['cal_gain'],
        'cal_offset' => (float) $row['cal_offset'],
        'last_calibrated_at' => $row['last_calibrated_at'] !== null ? (string) $row['last_calibrated_at'] : null,
        'calibrated_by' => $row['calibrated_by'] !== null ? (string) $row['calibrated_by'] : null,
        'is_active' => (int) $row['is_active'],
        'sort_order' => (int) $row['sort_order'],
        'latest_value' => $val,
        'status' => $status,
    ];
}

function sfFormatSwitch(array $row): array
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

function sfFetchPublicLogs(PDO $pdo, int $deviceId, int $limit = 15): array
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

    return array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'device_id' => (int) $row['device_id'],
            'channel_no' => (int) $row['channel_no'],
            'switch_name' => isset($row['switch_name']) && $row['switch_name'] !== null
                ? (string) $row['switch_name']
                : ((int) $row['channel_no'] === 0 ? 'ระบบ/อุปกรณ์' : 'Channel ' . (int) $row['channel_no']),
            'action_source' => (string) $row['action_source'],
            'new_state' => (int) $row['new_state'],
            'note' => $row['note'] !== null ? (string) $row['note'] : null,
            'created_at' => (string) $row['created_at'],
        ];
    }, $stmt->fetchAll());
}

function sfFetchPublicAlerts(PDO $pdo, int $deviceId, int $limit = 10): array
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

function sfFetchPublicSnapshots(PDO $pdo, int $deviceId, int $limit = 12): array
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

function sfFindDevice(PDO $pdo, string $deviceCode): ?array
{
    if ($deviceCode !== '') {
        $stmt = $pdo->prepare('SELECT * FROM sf_devices WHERE device_code = :code LIMIT 1');
        $stmt->execute(['code' => $deviceCode]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    $row = $pdo->query('SELECT * FROM sf_devices ORDER BY id ASC LIMIT 1')->fetch();
    return $row !== false ? $row : null;
}

$action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $pdo = sfGetPdo();
} catch (Throwable $exception) {
    error_log('Standalone SmartFarm public API DB error: ' . $exception->getMessage());
    sfJson(['ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้'], 503);
}

try {
    if ($action === 'watchdog' && $method === 'GET') {
        $summary = sfRunWatchdog($pdo, null);
        sfJson(['ok' => true, 'watchdog' => $summary]);
    }

    if ($action === 'state' && $method === 'GET') {
        $requestedCode = isset($_GET['device']) && is_string($_GET['device']) ? trim($_GET['device']) : '';

        $device = sfFindDevice($pdo, $requestedCode);
        if ($device === null && $requestedCode !== '') {
            sfJson(['ok' => false, 'error' => 'ไม่พบอุปกรณ์ที่ระบุ'], 404);
        }
        if ($device === null) {
            sfJson(['ok' => false, 'error' => 'ยังไม่มีอุปกรณ์ในระบบ'], 404);
        }

        $deviceId = (int) $device['id'];
        sfRunWatchdog($pdo, $deviceId);

        // Reload device after watchdog check
        $devReload = $pdo->prepare('SELECT * FROM sf_devices WHERE id = :id LIMIT 1');
        $devReload->execute(['id' => $deviceId]);
        $device = $devReload->fetch() ?: $device;

        $allDevices = array_map(
            'sfFormatPublicDevice',
            $pdo->query('SELECT * FROM sf_devices ORDER BY id ASC')->fetchAll()
        );

        $histStmt = $pdo->prepare(
            'SELECT * FROM sf_sensor_readings
             WHERE device_id = :device_id
             ORDER BY recorded_at DESC, id DESC
             LIMIT 24'
        );
        $histStmt->execute(['device_id' => $deviceId]);
        $history = array_map('sfFormatReading', array_reverse($histStmt->fetchAll()));
        $latest = $history !== [] ? $history[count($history) - 1] : null;
        $latestValues = $latest !== null ? $latest['values'] : null;

        $sensorStmt = $pdo->prepare(
            'SELECT * FROM sf_sensors
             WHERE device_id = :device_id AND is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $sensorStmt->execute(['device_id' => $deviceId]);
        $sensors = array_map(
            static fn(array $row): array => sfFormatSensor($row, $latestValues),
            $sensorStmt->fetchAll()
        );

        $swStmt = $pdo->prepare(
            'SELECT * FROM sf_switches
             WHERE device_id = :device_id AND is_active = 1
             ORDER BY channel_no ASC'
        );
        $swStmt->execute(['device_id' => $deviceId]);
        $switches = array_map('sfFormatSwitch', $swStmt->fetchAll());

        $vpd = null;
        $coffeeRustRisk = null;
        if ($latest !== null) {
            $latestTemp = $latest['values']['temperature_c'] ?? $latest['temperature_c'];
            $vpd = sfComputeVpd(
                $latestTemp,
                $latest['values']['air_humidity_pct'] ?? $latest['air_humidity_pct']
            );
            if (array_key_exists('leaf_wetness_pct', $latest['values'])) {
                $coffeeRustRisk = sfComputeCoffeeRustRisk(
                    (float) $latest['values']['leaf_wetness_pct'],
                    (float) $latestTemp
                );
            }
        }

        $cropKey = (string) ($device['crop_profile_key'] ?? 'lettuce_highland');
        $formattedDevice = sfFormatPublicDevice($device);

        sfJson([
            'ok' => true,
            'devices' => $allDevices,
            'device' => $formattedDevice,
            'sensors' => $sensors,
            'latest' => $latest,
            'vpd' => $vpd,
            'coffee_rust_risk' => $coffeeRustRisk,
            'history' => $history,
            'switches' => $switches,
            'logs' => sfFetchPublicLogs($pdo, $deviceId, 15),
            'alerts' => sfFetchPublicAlerts($pdo, $deviceId, 10),
            'snapshots' => sfFetchPublicSnapshots($pdo, $deviceId, 12),
            'crop_profiles' => sfGetCropProfiles(),
            'active_crop_profile' => sfGetCropProfile($cropKey),
            'safety' => [
                'interlock_enabled' => $formattedDevice['interlock_enabled'],
                'valve_delay_sec' => $formattedDevice['valve_delay_sec'],
                'max_runtime_min' => $formattedDevice['max_runtime_min'],
                'offline_timeout_min' => $formattedDevice['offline_timeout_min'],
                'crop_profile_key' => $formattedDevice['crop_profile_key'],
            ],
            'is_admin' => isAdminLoggedIn(),
            'csrf_token' => getCsrfToken(),
        ]);
    }

    if ($action === 'export_csv' && $method === 'GET') {
        $requestedCode = isset($_GET['device']) && is_string($_GET['device']) ? trim($_GET['device']) : 'OMKOI-GH01';
        $device = sfFindDevice($pdo, $requestedCode);
        if ($device === null) {
            sfJson(['ok' => false, 'error' => 'ไม่พบอุปกรณ์ที่ระบุ'], 404);
        }

        $deviceId = (int) $device['id'];
        $sensorStmt = $pdo->prepare(
            'SELECT sensor_key, sensor_name, unit FROM sf_sensors WHERE device_id = :device_id ORDER BY sort_order ASC, id ASC'
        );
        $sensorStmt->execute(['device_id' => $deviceId]);
        $sensorDefs = $sensorStmt->fetchAll();

        $sensorKeys = [];
        $headers = ['recorded_at', 'device_code', 'source', 'vpd_kpa'];
        foreach ($sensorDefs as $sd) {
            $k = (string) $sd['sensor_key'];
            $sensorKeys[] = $k;
            $headers[] = $k . ($sd['unit'] !== '' ? ' (' . $sd['unit'] . ')' : '');
        }
        if ($sensorKeys === []) {
            $sensorKeys = ['temperature_c', 'air_humidity_pct', 'soil_moisture_pct', 'light_klux'];
            $headers = array_merge($headers, $sensorKeys);
        }

        $stmt = $pdo->prepare(
            'SELECT * FROM sf_sensor_readings
             WHERE device_id = :device_id
             ORDER BY recorded_at DESC, id DESC
             LIMIT 500'
        );
        $stmt->execute(['device_id' => $deviceId]);
        $rows = $stmt->fetchAll();

        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $device['device_code']) ?: 'smartfarm';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="smartfarm-' . $safeCode . '.csv"');
        header('Cache-Control: no-store');

        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                $formatted = sfFormatReading($row);
                $line = [
                    $formatted['recorded_at'],
                    $device['device_code'],
                    $formatted['source'],
                    $formatted['vpd_kpa'] ?? '',
                ];
                foreach ($sensorKeys as $key) {
                    $line[] = $formatted['values'][$key] ?? '';
                }
                fputcsv($out, $line);
            }
            fclose($out);
        }
        exit;
    }

    if ($action === 'ingest' && $method === 'POST') {
        $body = sfReadJson();
        $deviceCode = isset($body['device_code']) && is_string($body['device_code']) && trim($body['device_code']) !== ''
            ? trim($body['device_code'])
            : 'OMKOI-GH01';

        $device = sfFindDevice($pdo, $deviceCode);
        if ($device === null) {
            sfJson(['ok' => false, 'error' => 'ไม่พบอุปกรณ์ที่ระบุ'], 404);
        }

        $providedKey = isset($body['api_key']) && is_string($body['api_key']) ? trim($body['api_key']) : '';
        $hasValidApiKey = $providedKey !== '' && hash_equals((string) $device['api_key'], $providedKey);
        $hasAdminCsrf = isAdminLoggedIn() && verifyCsrf($body);

        if (!$hasValidApiKey && !$hasAdminCsrf) {
            sfJson(['ok' => false, 'error' => 'ไม่ได้รับอนุญาต (ต้องใช้ API Key หรือสิทธิ์ผู้ดูแลระบบ)'], 403);
        }

        $source = $hasValidApiKey ? 'esp32' : 'web_sim';
        $deviceId = (int) $device['id'];
        $interlockEnabled = (int) ($device['interlock_enabled'] ?? 1) === 1;
        $valveDelaySec = (int) ($device['valve_delay_sec'] ?? 25);

        $sensorStmt = $pdo->prepare(
            'SELECT * FROM sf_sensors WHERE device_id = :device_id AND is_active = 1 ORDER BY sort_order ASC, id ASC'
        );
        $sensorStmt->execute(['device_id' => $deviceId]);
        $activeSensors = $sensorStmt->fetchAll();

        $rawValues = [];
        if (isset($body['values']) && is_array($body['values'])) {
            foreach ($body['values'] as $k => $v) {
                if (is_numeric($v)) {
                    $rawValues[(string) $k] = (float) $v;
                }
            }
        }
        foreach ($body as $k => $v) {
            if (in_array($k, ['device_code', 'api_key', 'csrf_token', 'values'], true)) {
                continue;
            }
            if (is_numeric($v)) {
                $rawValues[(string) $k] = (float) $v;
            }
        }

        if ($rawValues === []) {
            sfJson(['ok' => false, 'error' => 'กรุณาส่งค่าเซนเซอร์อย่างน้อย 1 รายการ'], 422);
        }

        $sensorMetaByKey = [];
        $calibrated = [];
        $faultedKeys = [];
        $updateFaultStmt = $pdo->prepare('UPDATE sf_sensors SET fault_status = :fault_status WHERE id = :id');

        foreach ($activeSensors as $s) {
            $key = (string) $s['sensor_key'];
            $sensorMetaByKey[$key] = $s;
            if (array_key_exists($key, $rawValues)) {
                $gain = (float) $s['cal_gain'];
                $offset = (float) $s['cal_offset'];
                $val = round(($rawValues[$key] * $gain) + $offset, 2);
                $calibrated[$key] = $val;

                $vMin = $s['valid_min'] !== null ? (float) $s['valid_min'] : null;
                $vMax = $s['valid_max'] !== null ? (float) $s['valid_max'] : null;
                $isOutOfRange = ($vMin !== null && $val < $vMin) || ($vMax !== null && $val > $vMax);

                if ($isOutOfRange) {
                    $faultedKeys[] = $key;
                    $updateFaultStmt->execute(['fault_status' => 'fault', 'id' => (int) $s['id']]);
                    $msg = "{$device['device_code']}: เซนเซอร์ {$s['sensor_name']} ({$key}) อ่านค่าผิดปกติ {$val} {$s['unit']} นอกช่วงกายภาพ ({$vMin}..{$vMax}) — ระงับระบบอัตโนมัติชั่วคราว";
                    $pdo->prepare(
                        "INSERT INTO sf_control_logs (device_id, channel_no, action_source, new_state, note)
                         VALUES (:device_id, 0, 'sensor_fault', 0, :note)"
                    )->execute([
                        'device_id' => $deviceId,
                        'note' => mb_substr($msg, 0, 255, 'UTF-8'),
                    ]);
                    sfDispatchAlert($pdo, $deviceId, 'critical', 'sensor_fault_' . $key, $msg);
                } elseif ((string) ($s['fault_status'] ?? 'ok') === 'fault') {
                    $updateFaultStmt->execute(['fault_status' => 'ok', 'id' => (int) $s['id']]);
                }
            }
        }
        foreach ($rawValues as $k => $v) {
            if (!array_key_exists($k, $calibrated)) {
                $calibrated[$k] = round($v, 2);
            }
        }

        $temp = $calibrated['temperature_c'] ?? 0.0;
        $humidity = $calibrated['air_humidity_pct'] ?? 0.0;
        $soil = $calibrated['soil_moisture_pct'] ?? 0.0;
        $light = $calibrated['light_klux'] ?? 0.0;

        $vpd = array_key_exists('temperature_c', $calibrated)
            && array_key_exists('air_humidity_pct', $calibrated)
            && !in_array('temperature_c', $faultedKeys, true)
            && !in_array('air_humidity_pct', $faultedKeys, true)
            ? sfComputeVpd($temp, $humidity)
            : null;
        $vpdKpa = $vpd !== null ? $vpd['kpa'] : null;

        $insertStmt = $pdo->prepare(
            'INSERT INTO sf_sensor_readings
               (device_id, temperature_c, air_humidity_pct, soil_moisture_pct, light_klux, vpd_kpa, values_json, source)
             VALUES
               (:device_id, :temp, :humidity, :soil, :light, :vpd_kpa, :values_json, :source)'
        );
        $insertStmt->execute([
            'device_id' => $deviceId,
            'temp' => $temp,
            'humidity' => $humidity,
            'soil' => $soil,
            'light' => $light,
            'vpd_kpa' => $vpdKpa,
            'values_json' => json_encode($calibrated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'source' => $source,
        ]);
        $readingId = (int) $pdo->lastInsertId();

        $pdo->prepare("UPDATE sf_devices SET status = 'online', last_seen_at = NOW() WHERE id = :id")
            ->execute(['id' => $deviceId]);

        if ($vpd !== null && $vpd['kpa'] > 1.6) {
            sfDispatchAlert(
                $pdo,
                $deviceId,
                'warning',
                'vpd_critical',
                "{$device['device_code']}: ค่า VPD สูงระดับวิกฤต ({$vpd['kpa']} kPa) อากาศแห้งและพืชคายน้ำสูง (Temp {$temp}°C, RH {$humidity}%)"
            );
        }

        $coffeeRustRisk = null;
        if (array_key_exists('leaf_wetness_pct', $calibrated) && !in_array('leaf_wetness_pct', $faultedKeys, true)) {
            $coffeeRustRisk = sfComputeCoffeeRustRisk(
                $calibrated['leaf_wetness_pct'],
                array_key_exists('temperature_c', $calibrated) ? $temp : null
            );
            if ($coffeeRustRisk !== null && $coffeeRustRisk['level'] === 'high') {
                sfDispatchAlert(
                    $pdo,
                    $deviceId,
                    'warning',
                    'coffee_rust_risk',
                    "{$device['device_code']}: {$coffeeRustRisk['label_th']} (ความเปียกใบ {$coffeeRustRisk['leaf_wetness_pct']}%, อุณหภูมิ {$coffeeRustRisk['temp_c']}°C)"
                );
            }
        }

        // Evaluate auto, timer, sensor-fault, VPD-guard, and pump-valve interlock
        $nowTime = date('H:i:s');
        $swStmt = $pdo->prepare(
            'SELECT * FROM sf_switches WHERE device_id = :device_id AND is_active = 1 ORDER BY channel_no ASC'
        );
        $swStmt->execute(['device_id' => $deviceId]);
        $switchRows = $swStmt->fetchAll();

        $plans = [];
        foreach ($switchRows as $sw) {
            $ch = (int) $sw['channel_no'];
            $mode = (string) $sw['control_mode'];
            $role = (string) ($sw['switch_role'] ?? 'other');
            $vpdGuard = (int) ($sw['vpd_guard_enabled'] ?? 0) === 1;
            $currentState = (int) $sw['is_on'];
            $desiredState = $currentState;
            $actionSource = null;
            $note = null;

            if ($mode === 'auto') {
                $sensorKey = (string) ($sw['auto_sensor_key'] ?? 'soil_moisture_pct');
                if (in_array($sensorKey, $faultedKeys, true)) {
                    if ($currentState === 1) {
                        $desiredState = 0;
                        $actionSource = 'sensor_fault';
                        $note = "หยุดอัตโนมัติ: เซนเซอร์ {$sensorKey} ผิดปกติ";
                    }
                } elseif (array_key_exists($sensorKey, $calibrated)) {
                    $val = $calibrated[$sensorKey];
                    $minVal = (float) $sw['auto_min'];
                    $maxVal = (float) $sw['auto_max'];
                    $sensorType = isset($sensorMetaByKey[$sensorKey])
                        ? (string) $sensorMetaByKey[$sensorKey]['sensor_type']
                        : (str_contains($sensorKey, 'soil') || str_contains($sensorKey, 'humid') ? 'soil' : 'temp');
                    $sensorLabel = isset($sensorMetaByKey[$sensorKey])
                        ? (string) $sensorMetaByKey[$sensorKey]['sensor_name']
                        : $sensorKey;

                    if ($sensorType === 'soil' || $sensorType === 'humidity') {
                        if ($val < $minVal) {
                            $desiredState = 1;
                            $note = "อัตโนมัติ: {$sensorLabel} ({$val}) ต่ำกว่าเกณฑ์ {$minVal}";
                        } elseif ($val >= $maxVal) {
                            $desiredState = 0;
                            $note = "อัตโนมัติ: {$sensorLabel} ({$val}) ถึงเกณฑ์หยุด {$maxVal}";
                        }
                    } else {
                        if ($val > $maxVal) {
                            $desiredState = 1;
                            $note = "อัตโนมัติ: {$sensorLabel} ({$val}) สูงกว่าเกณฑ์ {$maxVal}";
                        } elseif ($val <= $minVal) {
                            $desiredState = 0;
                            $note = "อัตโนมัติ: {$sensorLabel} ({$val}) ลดลงถึงเกณฑ์หยุด {$minVal}";
                        }
                    }
                    $actionSource = 'auto_rule';
                }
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

            // VPD-Aware Guard (< 0.4 kPa -> mist OFF, fan ON)
            if ($vpd !== null && $vpd['kpa'] < 0.4 && $vpdGuard) {
                if ($role === 'mist' && $desiredState === 1) {
                    $desiredState = 0;
                    $actionSource = 'vpd_guard';
                    $note = "VPD Guard ({$vpd['kpa']} kPa < 0.4): หยุดพ่นหมอกป้องกันเชื้อรา";
                } elseif ($role === 'fan' && $desiredState === 0) {
                    $desiredState = 1;
                    $actionSource = 'vpd_guard';
                    $note = "VPD Guard ({$vpd['kpa']} kPa < 0.4): เปิดพัดลมระบายความชื้น";
                }
            }

            $plans[$ch] = [
                'row' => $sw,
                'role' => $role,
                'current' => $currentState,
                'desired' => $desiredState,
                'source' => $actionSource,
                'note' => $note,
            ];
        }

        // Pump–Valve Interlock: pump must NEVER run if all valves are closed
        if ($interlockEnabled) {
            $hasValves = false;
            $anyValveDesiredOn = false;
            foreach ($plans as $plan) {
                if ($plan['role'] === 'valve') {
                    $hasValves = true;
                    if ($plan['desired'] === 1) {
                        $anyValveDesiredOn = true;
                    }
                }
            }
            if ($hasValves && !$anyValveDesiredOn) {
                foreach ($plans as $ch => $plan) {
                    if ($plan['role'] === 'pump' && $plan['desired'] === 1) {
                        $plans[$ch]['desired'] = 0;
                        $plans[$ch]['source'] = 'failsafe_interlock';
                        $plans[$ch]['note'] = 'Interlock Fail-Safe: ระงับการเปิดปั๊มน้ำเนื่องจากวาล์วทุกโซนปิดอยู่';
                        if ($plan['current'] === 1) {
                            sfDispatchAlert($pdo, $deviceId, 'warning', 'failsafe_interlock', "{$device['device_code']}: {$plans[$ch]['note']}");
                        }
                    }
                }
            }
        }

        $updateOnStmt = $pdo->prepare('UPDATE sf_switches SET is_on = 1, activated_at = NOW() WHERE id = :id');
        $updateOffStmt = $pdo->prepare('UPDATE sf_switches SET is_on = 0, activated_at = NULL WHERE id = :id');
        $insertLogStmt = $pdo->prepare(
            'INSERT INTO sf_control_logs (device_id, channel_no, action_source, new_state, note)
             VALUES (:device_id, :channel_no, :action_source, :new_state, :note)'
        );

        foreach ($plans as $ch => $plan) {
            if ($plan['desired'] !== $plan['current'] && $plan['source'] !== null) {
                if ($plan['desired'] === 1) {
                    $updateOnStmt->execute(['id' => (int) $plan['row']['id']]);
                } else {
                    $updateOffStmt->execute(['id' => (int) $plan['row']['id']]);
                }
                $insertLogStmt->execute([
                    'device_id' => $deviceId,
                    'channel_no' => $ch,
                    'action_source' => $plan['source'],
                    'new_state' => $plan['desired'],
                    'note' => mb_substr((string) $plan['note'], 0, 255, 'UTF-8'),
                ]);
            }
        }

        $readingStmt = $pdo->prepare('SELECT * FROM sf_sensor_readings WHERE id = :id LIMIT 1');
        $readingStmt->execute(['id' => $readingId]);
        $readingRow = $readingStmt->fetch();

        $freshSwStmt = $pdo->prepare(
            'SELECT * FROM sf_switches WHERE device_id = :device_id AND is_active = 1 ORDER BY channel_no ASC'
        );
        $freshSwStmt->execute(['device_id' => $deviceId]);
        $freshSwitches = array_map('sfFormatSwitch', $freshSwStmt->fetchAll());

        $relays = [];
        foreach ($freshSwitches as $sw) {
            $relays[(string) $sw['channel_no']] = $sw['is_on'];
        }

        sfJson([
            'ok' => true,
            'reading' => $readingRow !== false ? sfFormatReading($readingRow) : null,
            'vpd' => $vpd,
            'coffee_rust_risk' => $coffeeRustRisk,
            'calibrated_values' => $calibrated,
            'faulted_sensors' => $faultedKeys,
            'interlock_delay_sec' => $interlockEnabled ? $valveDelaySec : 0,
            'relays' => $relays,
            'switches' => $freshSwitches,
            'logs' => sfFetchPublicLogs($pdo, $deviceId, 15),
        ]);
    }

    sfJson(['ok' => false, 'error' => 'Unknown action or HTTP method'], 400);
} catch (Throwable $exception) {
    error_log('Standalone SmartFarm public API error: ' . $exception->getMessage());
    sfJson(['ok' => false, 'error' => 'เกิดข้อผิดพลาดภายในระบบ'], 500);
}
