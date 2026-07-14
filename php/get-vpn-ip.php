<?php
declare(strict_types=1);

/**
 * @file get-vpn-ip.php
 * @description HTMX endpoint that fetches the VPN server's public IPv4 address by
 *              querying the Mail-in-a-Box (MIAB) custom DNS API for the A record of
 *              vpn.prsws.net. Uses Basic Auth with credentials from environment variables
 *              or hardcoded fallback. Returns plain text suitable for direct innerHTML swap.
 *              Returns "unknown" on any failure or if the response is not a valid IPv4.
 *
 * @version 1.0 — 2026-02-15
 * @author  Claude (Anthropic AI Assistant) — Development
 * @author  José F. Reyes Santana — Inspiration, design, and additional editing
 *
 * Expected output example: 72.50.80.49
 */

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/load-env.php';
loadEnv(__DIR__ . '/../.env');

$url = getenv('MIAB_DDNS_URL') ?: '';


// Prefer environment variables so you don't hardcode credentials in the file.
// Set these in your web server / service config.
$user = getenv('MIAB_USER') ?: '';
$pass = getenv('MIAB_PASS') ?: '';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_CONNECTTIMEOUT => 4,

    CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
    CURLOPT_USERPWD => $user . ':' . $pass,

    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 3,

    // Some endpoints behave better with a UA set
    CURLOPT_USERAGENT => 'CasaDeltaDashboard/1.0 (+https://example.invalid)',
]);

$body = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

if ($body === false || $code < 200 || $code >= 300) {
    http_response_code(502);
    echo 'unknown';
    exit;
}

$data = json_decode($body, true);
if (!is_array($data) || !isset($data[0]) || !is_array($data[0])) {
    http_response_code(502);
    echo 'unknown';
    exit;
}

$value = $data[0]['value'] ?? null;
if (!is_string($value) || $value === '') {
    http_response_code(502);
    echo 'unknown';
    exit;
}

$ip = trim($value);
if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
    http_response_code(502);
    echo 'unknown';
    exit;
}

echo $ip;
