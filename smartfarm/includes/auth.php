<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function sfStartSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function getCsrfToken(): string
{
    sfStartSession();
    if (empty($_SESSION['sf_standalone_csrf']) || !is_string($_SESSION['sf_standalone_csrf'])) {
        $_SESSION['sf_standalone_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['sf_standalone_csrf'];
}

function verifyCsrf(array $body = []): bool
{
    sfStartSession();
    $sessionToken = $_SESSION['sf_standalone_csrf'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? '');
    if (!is_string($provided) || $provided === '') {
        return false;
    }

    return hash_equals($sessionToken, $provided);
}

function isAdminLoggedIn(): bool
{
    sfStartSession();
    return isset($_SESSION['sf_admin_user'])
        && is_array($_SESSION['sf_admin_user'])
        && isset($_SESSION['sf_admin_user']['id'], $_SESSION['sf_admin_user']['username']);
}

function getCurrentAdmin(): ?array
{
    if (!isAdminLoggedIn()) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['sf_admin_user']['id'],
        'username' => (string) $_SESSION['sf_admin_user']['username'],
        'display_name' => (string) ($_SESSION['sf_admin_user']['display_name'] ?? $_SESSION['sf_admin_user']['username']),
    ];
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'กรุณาเข้าสู่ระบบผู้ดูแลก่อนดำเนินการ'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function loginAdmin(PDO $pdo, string $username, string $password): array
{
    sfStartSession();
    $trimmedUser = trim($username);
    if ($trimmedUser === '' || $password === '') {
        return ['ok' => false, 'error' => 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน'];
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash, display_name FROM sf_admin_users WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $trimmedUser]);
    $user = $stmt->fetch();

    if ($user === false) {
        return ['ok' => false, 'error' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'];
    }

    $envOverride = sfGetEnv('SMARTFARM_ADMIN_PASS');
    $valid = password_verify($password, (string) $user['password_hash']);
    if (!$valid && $trimmedUser === 'admin' && $envOverride !== null && $envOverride !== '' && hash_equals($envOverride, $password)) {
        $valid = true;
    }

    if (!$valid) {
        return ['ok' => false, 'error' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'];
    }

    session_regenerate_id(true);
    $_SESSION['sf_admin_user'] = [
        'id' => (int) $user['id'],
        'username' => (string) $user['username'],
        'display_name' => (string) $user['display_name'],
    ];
    $_SESSION['sf_standalone_csrf'] = bin2hex(random_bytes(32));

    return [
        'ok' => true,
        'admin' => getCurrentAdmin(),
        'csrf_token' => $_SESSION['sf_standalone_csrf'],
    ];
}

function logoutAdmin(): void
{
    sfStartSession();
    unset($_SESSION['sf_admin_user']);
    session_regenerate_id(true);
    $_SESSION['sf_standalone_csrf'] = bin2hex(random_bytes(32));
}

function changeAdminPassword(PDO $pdo, string $currentPassword, string $newPassword): array
{
    $admin = getCurrentAdmin();
    if ($admin === null) {
        return ['ok' => false, 'error' => 'ยังไม่ได้เข้าสู่ระบบ'];
    }

    if (mb_strlen($newPassword, 'UTF-8') < 8) {
        return ['ok' => false, 'error' => 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร'];
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM sf_admin_users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $admin['id']]);
    $row = $stmt->fetch();
    if ($row === false) {
        return ['ok' => false, 'error' => 'ไม่พบบัญชีผู้ดูแลระบบ'];
    }

    $envOverride = sfGetEnv('SMARTFARM_ADMIN_PASS');
    $validCurrent = password_verify($currentPassword, (string) $row['password_hash']);
    if (!$validCurrent && $row['username'] === 'admin' && $envOverride !== null && $envOverride !== '' && hash_equals($envOverride, $currentPassword)) {
        $validCurrent = true;
    }

    if (!$validCurrent) {
        return ['ok' => false, 'error' => 'รหัสผ่านปัจจุบันไม่ถูกต้อง'];
    }

    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
    $updateStmt = $pdo->prepare('UPDATE sf_admin_users SET password_hash = :hash WHERE id = :id');
    $updateStmt->execute([
        'hash' => $newHash,
        'id' => $admin['id'],
    ]);

    return ['ok' => true];
}
