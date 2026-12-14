<?php

function getDatabaseEnv(string $name): ?string
{
    $value = getenv($name);
    if ($value !== false) {
        return $value;
    }

    if (array_key_exists($name, $_ENV) && is_string($_ENV[$name])) {
        return $_ENV[$name];
    }

    if (array_key_exists($name, $_SERVER) && is_string($_SERVER[$name])) {
        return $_SERVER[$name];
    }

    return null;
}

function isLocalXamppHost(): bool
{
    $candidates = [];
    if (isset($_SERVER['SERVER_NAME']) && is_string($_SERVER['SERVER_NAME'])) {
        $candidates[] = $_SERVER['SERVER_NAME'];
    }
    if (isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])) {
        $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']);
        if (is_string($host)) {
            $candidates[] = $host;
        }
    }

    foreach ($candidates as $host) {
        $normalized = strtolower(trim($host));
        if ($normalized === 'localhost' || $normalized === '127.0.0.1') {
            return true;
        }
    }

    return false;
}

function hasExplicitDatabaseEnv(): bool
{
    $dsn = getDatabaseEnv('SMARTFARM_DB_DSN');
    $user = getDatabaseEnv('SMARTFARM_DB_USER');
    $password = getDatabaseEnv('SMARTFARM_DB_PASSWORD');

    return $dsn !== null && trim($dsn) !== ''
        && $user !== null && trim($user) !== ''
        && $password !== null;
}

function isDatabaseConfigured(): bool
{
    return hasExplicitDatabaseEnv() || isLocalXamppHost();
}

function getDatabaseConnection(): PDO
{
    if (hasExplicitDatabaseEnv()) {
        $dsn = trim((string) getDatabaseEnv('SMARTFARM_DB_DSN'));
        $user = trim((string) getDatabaseEnv('SMARTFARM_DB_USER'));
        $password = (string) getDatabaseEnv('SMARTFARM_DB_PASSWORD');
    } elseif (isLocalXamppHost()) {
        $dsn = 'mysql:host=127.0.0.1;dbname=omkoi_xaiot2027;charset=utf8mb4';
        $user = 'root';
        $password = '';
    } else {
        throw new RuntimeException('Database environment variables are not configured.');
    }

    return new PDO(
        $dsn,
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}
