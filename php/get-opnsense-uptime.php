<?php
declare(strict_types=1);

/**
 * @file get-opnsense-uptime.php
 * @description HTMX endpoint that fetches the OPNsense system uptime via its REST API
 *              (/api/diagnostics/system/system_time). Returns plain text suitable for
 *              direct innerHTML swap. Implements a SQLite cache (default 10 seconds)
 *              to reduce API load when polled frequently. Loads configuration from ../.env
 *              (project root) and/or process environment variables.
 *
 * Expected output example: 1 day, 00:19:24
 */

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

function loadEnvFile(string $envFile): void
{
    if (!is_file($envFile)) {
        throw new RuntimeException('Missing .env file');
    }
    if (!is_readable($envFile)) {
        throw new RuntimeException('.env file is not readable');
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException('Failed to read .env file');
    }

    foreach ($lines as $i => $line) {
        $raw = $line;
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $pos = strpos($line, '=');
        if ($pos === false) {
            throw new RuntimeException('Invalid .env line ' . ($i + 1));
        }

        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));

        if ($key === '') {
            throw new RuntimeException('Invalid .env key on line ' . ($i + 1));
        }

        $val = stripInlineCommentIfUnquoted($val);
        $val = stripOptionalQuotes($val);

        // Server wins: do not override existing values.
        if (getenv($key) !== false || array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER)) {
            continue;
        }

        putenv($key . '=' . $val);
        $_ENV[$key] = $val;
        $_SERVER[$key] = $_SERVER[$key] ?? $val;
    }
}

function stripOptionalQuotes(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return $value;
    }

    $first = $value[0];
    $last = $value[strlen($value) - 1];

    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
        return substr($value, 1, -1);
    }

    return $value;
}

function stripInlineCommentIfUnquoted(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return $value;
    }

    $first = $value[0];
    if ($first === '"' || $first === "'") {
        return $value; // quoted: keep # as part of the value
    }

    $hashPos = strpos($value, ' #');
    if ($hashPos === false) {
        $hashPos = strpos($value, "\t#");
    }
    if ($hashPos === false) {
        return $value;
    }

    return rtrim(substr($value, 0, $hashPos));
}

function requireEnv(string $name): string
{
    $v = getenv($name);
    if (!is_string($v) || $v === '') {
        throw new RuntimeException('Missing required environment variable: ' . $name);
    }
    return $v;
}

try {
//    loadEnvFile(__DIR__ . '/../.env');
    // Load shared path functions
    require_once __DIR__ . '/load-env.php';
    loadEnvFile(__DIR__ . '/../.env');

    $opnsenseBaseUrl = rtrim(requireEnv('OPNSENSE_BASE_URL'), '/');
    $opnsensePath = getenv('OPNSENSE_SYSTEM_TIME_PATH');
    $opnsensePath = is_string($opnsensePath) && $opnsensePath !== '' ? $opnsensePath : '/api/diagnostics/system/system_time';
    $opnsensePath = '/' . ltrim($opnsensePath, '/');

    $opnsenseUrl = $opnsenseBaseUrl . $opnsensePath;

    $apiKey = requireEnv('OPNSENSE_API_KEY');
    $apiSecret = requireEnv('OPNSENSE_API_SECRET');

    $ttlRaw = getenv('OPNSENSE_UPTIME_CACHE_TTL_SECONDS');
    $cacheTtlSeconds = is_string($ttlRaw) && $ttlRaw !== '' ? (int)$ttlRaw : 10;
    if ($cacheTtlSeconds < 0) {
        $cacheTtlSeconds = 0;
    }

//    $dataDir = __DIR__; // . '/../data';
//    $cacheDbPath = $dataDir . '/hldashboard_cache.db';
    $cacheDbPath = getProjectPath('php/hldashboard_cache.db');
    $dataDir = dirname($cacheDbPath);

    if (!is_dir($dataDir)) {
        if (!mkdir($dataDir, 0770, true) && !is_dir($dataDir)) {
            throw new RuntimeException('Failed to create cache directory');
        }
    }

    $cacheKey = 'opnsense_uptime';
    $now = time();

    $cachedValue = null;
    $cachedFresh = false;
    $db = null;

    if (is_writable($dataDir)) {
        $db = new SQLite3($cacheDbPath);
        $db->busyTimeout(200);
        $db->exec('CREATE TABLE IF NOT EXISTS cache (k TEXT PRIMARY KEY, v TEXT NOT NULL, updated_at INTEGER NOT NULL)');

        $stmt = $db->prepare('SELECT v, updated_at FROM cache WHERE k = :k');
        $stmt->bindValue(':k', $cacheKey, SQLITE3_TEXT);
        $res = $stmt->execute();

        if ($res !== false) {
            $row = $res->fetchArray(SQLITE3_ASSOC);
            if (is_array($row)) {
                $cachedValue = isset($row['v']) && is_string($row['v']) ? $row['v'] : null;
                $updatedAt = isset($row['updated_at']) ? (int)$row['updated_at'] : 0;

                if (is_string($cachedValue) && $cachedValue !== '' && ($now - $updatedAt) <= $cacheTtlSeconds) {
                    $cachedFresh = true;
                }
            }
        }
    }

    if ($cachedFresh && is_string($cachedValue)) {
        echo $cachedValue;
        exit;
    }

    $ch = curl_init($opnsenseUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $apiKey . ':' . $apiSecret,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_NOSIGNAL => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);

    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($body === false || $code < 200 || $code >= 300) {
        if (is_string($cachedValue) && $cachedValue !== '') {
            echo $cachedValue;
            exit;
        }
        http_response_code(502);
        echo 'unknown';
        exit;
    }

    $data = json_decode($body, true);
    $uptime = is_array($data) ? ($data['uptime'] ?? null) : null;

    if (!is_string($uptime) || $uptime === '') {
        if (is_string($cachedValue) && $cachedValue !== '') {
            echo $cachedValue;
            exit;
        }
        http_response_code(502);
        echo 'unknown';
        exit;
    }

    if ($db instanceof SQLite3) {
        $stmt = $db->prepare(
            'INSERT INTO cache(k, v, updated_at) VALUES(:k, :v, :t)
             ON CONFLICT(k) DO UPDATE SET v=excluded.v, updated_at=excluded.updated_at'
        );
        $stmt->bindValue(':k', $cacheKey, SQLITE3_TEXT);
        $stmt->bindValue(':v', $uptime, SQLITE3_TEXT);
        $stmt->bindValue(':t', $now, SQLITE3_INTEGER);
        $stmt->execute();
    }

    echo $uptime;
} catch (Throwable $e) {
    error_log('get-opnsense-uptime.php: ' . $e->getMessage());
    http_response_code(500);
    echo 'unknown';
}