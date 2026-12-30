<?php
declare(strict_types=1);

function inyouEnv(string $key): ?string
{
    $value = getenv($key);
    if ($value === false) {
        return null;
    }
    $value = trim((string)$value);
    return $value === '' ? null : $value;
}

function inyouRuntime(): string
{
    if (inyouEnv('VERCEL') === '1' || inyouEnv('VERCEL_ENV') !== null) {
        return 'vercel';
    }
    return inyouEnv('INY_APP_ENV') ?? 'hostinger';
}

function inyouDatabaseConfig(): array
{
    $pgsql = inyouEnv('INY_DB_DRIVER') === 'pgsql';
    $prefix = $pgsql ? 'INY_PG_' : 'INY_DB_';
    $envConfig = [
        'host' => inyouEnv($prefix . 'HOST'),
        'database' => inyouEnv($prefix . 'NAME'),
        'username' => inyouEnv($prefix . 'USER'),
        'password' => getenv($prefix . 'PASSWORD') ?: null,
        'port' => inyouEnv($prefix . 'PORT') ?? ($pgsql ? '5432' : '3306'),
    ];

    $required = ['host', 'database', 'username', 'password'];
    $hasAnyEnv = false;
    $hasAllEnv = true;
    foreach ($required as $key) {
        if ($envConfig[$key] !== null) {
            $hasAnyEnv = true;
        } else {
            $hasAllEnv = false;
        }
    }

    if (($pgsql || $hasAnyEnv) && !$hasAllEnv) {
        throw new RuntimeException('La configuración de base de datos por variables de entorno está incompleta.');
    }

    if ($hasAllEnv) {
        return $envConfig;
    }

    $privatePath = dirname(__DIR__, 2) . '/inyou-private/db.php';
    if (!is_file($privatePath)) {
        throw new RuntimeException('Configuración de base de datos no disponible.');
    }

    $config = require $privatePath;
    if (!is_array($config)) {
        throw new RuntimeException('Configuración privada de base de datos inválida.');
    }

    foreach ($required as $key) {
        if (!isset($config[$key]) || !is_string($config[$key]) || trim($config[$key]) === '') {
            throw new RuntimeException('Configuración privada de base de datos incompleta.');
        }
    }

    return [
        'host' => trim($config['host']),
        'database' => trim($config['database']),
        'username' => trim($config['username']),
        'password' => $config['password'],
        'port' => isset($config['port']) && (string)$config['port'] !== '' ? (string)$config['port'] : '3306',
    ];
}

function inyouDb(): PDO
{
    $config = inyouDatabaseConfig();
    $driver = inyouEnv('INY_DB_DRIVER') ?? 'mysql';
    $port = filter_var($config['port'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>65535]]);
    if (!$port || !in_array($driver, ['mysql','pgsql'], true)) {
        throw new RuntimeException('Motor o puerto de base de datos inválido.');
    }
    $dsn = $driver . ':host=' . $config['host'] . ';port=' . $port . ';dbname=' . $config['database'];
    $dsn .= $driver === 'pgsql' ? ';sslmode=require' : ';charset=utf8mb4';
    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );
    if ($driver === 'pgsql') {
        $pdo->exec('SET search_path TO inyou');
    }
    return $pdo;
}

function inyouSettingsSql(PDO $pdo, string $sql): string
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
        return $sql;
    }
    return str_replace(
        ['ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', '`'],
        ['ON CONFLICT ("key") DO UPDATE SET "value"=EXCLUDED."value"', '"'],
        $sql
    );
}
