<?php
declare(strict_types=1);

function dbEnvValue(string $key, string $default = ''): string
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null) {
        return $default;
    }
    $trimmed = trim((string) $value);
    return $trimmed !== '' ? $trimmed : $default;
}

function dbResolveSslCaPath(): ?string
{
    $candidates = [
        __DIR__ . '/certs/cacert.pem',
        '/etc/ssl/certs/ca-certificates.crt',
        '/etc/pki/tls/certs/ca-bundle.crt',
    ];
    foreach ($candidates as $path) {
        if (is_file($path) && is_readable($path)) {
            return $path;
        }
    }
    return null;
}

function getDatabaseConnection(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = dbEnvValue('DB_HOST', '127.0.0.1');
    $port = dbEnvValue('DB_PORT', '3306');
    $database = dbEnvValue('DB_NAME', 'portfolio_db');
    $username = dbEnvValue('DB_USER', 'root');
    $password = dbEnvValue('DB_PASSWORD', '');
    $sslRaw = strtolower(dbEnvValue('DB_SSL', ''));

    if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        throw new InvalidArgumentException('DB_PORT must be a valid TCP port number.');
    }

    $useSsl = false;
    if ($sslRaw !== '') {
        $useSsl = in_array($sslRaw, ['1', 'true', 'yes', 'on', 'required'], true);
    } elseif ($port === '4000' || stripos($host, 'tidbcloud.com') !== false) {
        $useSsl = true;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];

    if ($useSsl) {
        $caPath = dbResolveSslCaPath();
        if ($caPath === null) {
            throw new RuntimeException('SSL is enabled for database connection, but no readable CA certificate bundle was found.');
        }
        $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, (int) $port, $database);
    $connection = new PDO($dsn, $username, $password, $options);

    return $connection;
}
