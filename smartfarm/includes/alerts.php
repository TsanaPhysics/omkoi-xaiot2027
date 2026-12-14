<?php

declare(strict_types=1);

function sfSendHttpPost(string $url, array $headers, string $body, int $timeoutSec = 4): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'error' => 'curl_unavailable'];
    }

    $parts = parse_url($url);
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'http' && $scheme !== 'https') {
        return ['ok' => false, 'status' => 0, 'error' => 'invalid_scheme'];
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'curl_init_failed'];
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => $timeoutSec,
        CURLOPT_TIMEOUT => $timeoutSec,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    curl_exec($ch);
    $errno = curl_errno($ch);
    $errMsg = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno !== 0) {
        return ['ok' => false, 'status' => $status, 'error' => 'curl_' . $errno . ':' . substr($errMsg, 0, 40)];
    }

    $ok = $status >= 200 && $status < 300;
    return [
        'ok' => $ok,
        'status' => $status,
        'error' => $ok ? null : 'http_' . $status,
    ];
}

function sfDispatchAlert(
    PDO $pdo,
    int $deviceId,
    string $severity,
    string $alertType,
    string $message,
    bool $bypassCooldown = false
): array {
    try {
        if (!in_array($severity, ['info', 'warning', 'critical'], true)) {
            $severity = 'warning';
        }

        $setStmt = $pdo->prepare('SELECT * FROM sf_alert_settings WHERE device_id = :device_id LIMIT 1');
        $setStmt->execute(['device_id' => $deviceId]);
        $settings = $setStmt->fetch();

        $cooldownMin = ($settings !== false && isset($settings['alert_cooldown_min']))
            ? max(1, (int) $settings['alert_cooldown_min'])
            : 15;

        if (!$bypassCooldown) {
            $recentStmt = $pdo->prepare(
                'SELECT id FROM sf_alerts
                 WHERE device_id = :device_id
                   AND alert_type = :alert_type
                   AND created_at >= (NOW() - INTERVAL :cooldown MINUTE)
                 LIMIT 1'
            );
            $recentStmt->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
            $recentStmt->bindValue(':alert_type', $alertType, PDO::PARAM_STR);
            $recentStmt->bindValue(':cooldown', $cooldownMin, PDO::PARAM_INT);
            $recentStmt->execute();
            if ($recentStmt->fetchColumn() !== false) {
                return ['ok' => true, 'throttled' => true, 'delivery_status' => 'throttled'];
            }
        }

        $channels = [];
        $sevTag = strtoupper($severity);
        $formattedText = "[Omkoi Smart Farm · {$sevTag}] {$message}";

        if ($settings !== false) {
            if (!empty($settings['telegram_enabled']) && !empty($settings['telegram_bot_token']) && !empty($settings['telegram_chat_id'])) {
                $tgUrl = 'https://api.telegram.org/bot' . rawurlencode((string) $settings['telegram_bot_token']) . '/sendMessage';
                $tgBody = json_encode([
                    'chat_id' => (string) $settings['telegram_chat_id'],
                    'text' => $formattedText,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $res = sfSendHttpPost($tgUrl, ['Content-Type: application/json'], (string) $tgBody, 4);
                $channels[] = $res['ok'] ? 'telegram:ok' : 'telegram:err(' . ($res['error'] ?? 'fail') . ')';
            }

            if (!empty($settings['line_oa_enabled']) && !empty($settings['line_channel_token']) && !empty($settings['line_target_id'])) {
                $lineBody = json_encode([
                    'to' => (string) $settings['line_target_id'],
                    'messages' => [
                        ['type' => 'text', 'text' => $formattedText],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $res = sfSendHttpPost(
                    'https://api.line.me/v2/bot/message/push',
                    [
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . (string) $settings['line_channel_token'],
                    ],
                    (string) $lineBody,
                    4
                );
                $channels[] = $res['ok'] ? 'line:ok' : 'line:err(' . ($res['error'] ?? 'fail') . ')';
            }

            if (!empty($settings['webhook_enabled']) && !empty($settings['webhook_url'])) {
                $whBody = json_encode([
                    'device_id' => $deviceId,
                    'severity' => $severity,
                    'alert_type' => $alertType,
                    'message' => $message,
                    'timestamp' => date(DATE_ATOM),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $res = sfSendHttpPost(
                    (string) $settings['webhook_url'],
                    ['Content-Type: application/json'],
                    (string) $whBody,
                    4
                );
                $channels[] = $res['ok'] ? 'webhook:ok' : 'webhook:err(' . ($res['error'] ?? 'fail') . ')';
            }
        }

        $deliveryStatus = $channels !== [] ? mb_substr(implode(', ', $channels), 0, 120, 'UTF-8') : 'in-app only';

        $insStmt = $pdo->prepare(
            'INSERT INTO sf_alerts (device_id, severity, alert_type, message, delivery_status, is_acknowledged)
             VALUES (:device_id, :severity, :alert_type, :message, :delivery_status, 0)'
        );
        $insStmt->execute([
            'device_id' => $deviceId,
            'severity' => $severity,
            'alert_type' => mb_substr($alertType, 0, 40, 'UTF-8'),
            'message' => $message,
            'delivery_status' => $deliveryStatus,
        ]);

        return [
            'ok' => true,
            'throttled' => false,
            'alert_id' => (int) $pdo->lastInsertId(),
            'delivery_status' => $deliveryStatus,
        ];
    } catch (Throwable $e) {
        error_log('sfDispatchAlert error: ' . $e->getMessage());
        return ['ok' => false, 'throttled' => false, 'delivery_status' => 'error'];
    }
}

function sfRunWatchdog(PDO $pdo, ?int $deviceId = null): array
{
    $summary = [
        'checked_devices' => 0,
        'offline_triggered' => 0,
        'runtime_shutoffs' => 0,
    ];

    try {
        if ($deviceId !== null) {
            $devStmt = $pdo->prepare('SELECT * FROM sf_devices WHERE id = :id');
            $devStmt->execute(['id' => $deviceId]);
            $devices = $devStmt->fetchAll();
        } else {
            $devices = $pdo->query('SELECT * FROM sf_devices ORDER BY id ASC')->fetchAll();
        }

        $nowTs = time();

        foreach ($devices as $dev) {
            $summary['checked_devices']++;
            $devId = (int) $dev['id'];
            $devCode = (string) $dev['device_code'];
            $offlineTimeoutMin = max(1, (int) ($dev['offline_timeout_min'] ?? 5));
            $maxRuntimeMin = max(1, (int) ($dev['max_runtime_min'] ?? 15));

            // 1. Offline Watchdog
            if ((string) $dev['status'] === 'online' && !empty($dev['last_seen_at'])) {
                $lastSeenTs = strtotime((string) $dev['last_seen_at']);
                if ($lastSeenTs !== false && ($nowTs - $lastSeenTs) > ($offlineTimeoutMin * 60)) {
                    $pdo->prepare("UPDATE sf_devices SET status = 'offline' WHERE id = :id")
                        ->execute(['id' => $devId]);
                    sfDispatchAlert(
                        $pdo,
                        $devId,
                        'critical',
                        'offline_watchdog',
                        "อุปกรณ์ {$devCode} ขาดการติดต่อเกิน {$offlineTimeoutMin} นาที (ล่าสุด: {$dev['last_seen_at']})"
                    );
                    $summary['offline_triggered']++;
                }
            }

            // 2. Max Run-Time Fail-Safe for pump & valve switches
            $swStmt = $pdo->prepare(
                "SELECT * FROM sf_switches
                 WHERE device_id = :device_id
                   AND is_on = 1
                   AND switch_role IN ('pump', 'valve')
                   AND activated_at IS NOT NULL"
            );
            $swStmt->execute(['device_id' => $devId]);
            $runningSwitches = $swStmt->fetchAll();

            foreach ($runningSwitches as $sw) {
                $actTs = strtotime((string) $sw['activated_at']);
                if ($actTs !== false && ($nowTs - $actTs) > ($maxRuntimeMin * 60)) {
                    $pdo->prepare('UPDATE sf_switches SET is_on = 0, activated_at = NULL WHERE id = :id')
                        ->execute(['id' => (int) $sw['id']]);
                    $note = "Fail-Safe ตัดการทำงานอัตโนมัติ: {$sw['switch_name']} เปิดต่อเนื่องเกิน {$maxRuntimeMin} นาที";
                    $pdo->prepare(
                        "INSERT INTO sf_control_logs (device_id, channel_no, action_source, new_state, note)
                         VALUES (:device_id, :channel_no, 'failsafe_runtime', 0, :note)"
                    )->execute([
                        'device_id' => $devId,
                        'channel_no' => (int) $sw['channel_no'],
                        'note' => mb_substr($note, 0, 255, 'UTF-8'),
                    ]);
                    sfDispatchAlert($pdo, $devId, 'critical', 'failsafe_runtime', "{$devCode}: {$note}");
                    $summary['runtime_shutoffs']++;
                }
            }
        }
    } catch (Throwable $e) {
        error_log('sfRunWatchdog error: ' . $e->getMessage());
    }

    return $summary;
}
