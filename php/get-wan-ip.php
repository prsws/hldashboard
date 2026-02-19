<?php
declare(strict_types=1);

/**
 * @file get-wan-ip.php
 * @description HTMX endpoint that fetches the public WAN IPv4 address by querying
 *              a configurable provider (default ifconfig.me). Forces IPv4 resolution
 *              to avoid returning an IPv6 address on dual-stack hosts. Returns plain text.
 *
 * Expected output example: 203.0.113.42
 */

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

$url = getenv('WAN_IP_URL') ?: 'https://ifconfig.me/ip';
$userAgent = getenv('DASHBOARD_USER_AGENT') ?: 'CasaDeltaDashboard/1.0 (+https://example.invalid)';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 5,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
    CURLOPT_USERAGENT => $userAgent,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 3,
]);

$body = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

if ($body === false || $code < 200 || $code >= 300) {
    http_response_code(502);
    echo 'unknown';
    exit;
}

$ip = trim($body);

if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
    http_response_code(502);
    echo 'unknown';
    exit;
}

echo $ip;