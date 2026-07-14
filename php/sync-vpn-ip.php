<?php
declare(strict_types=1);
require_once __DIR__ . '/load-env.php';
loadEnv(__DIR__ . '/.env');
/**
 * @file sync-vpn-ip.php
 * @description HTMX endpoint that updates the MIAB custom DNS A record for vpn.prsws.net
 *              to match the current WAN IP. First fetches the WAN IP from a configurable
 *              provider, then PUTs it to the MIAB DNS API. Returns plain text status.
 *
 * NOTE: MIAB endpoint/record are still hardcoded for now (per your request to wait on #1 tweaks).
 */

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/load-env.php';
loadEnv(__DIR__ . '/../.env');
// --- Step 1: Get current WAN IP ---

$wanIpUrl = getenv('WAN_IP_URL') ?: '';
$userAgent = getenv('DASHBOARD_USER_AGENT') ?: '';

$ch = curl_init($wanIpUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 5,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
    CURLOPT_USERAGENT      => $userAgent,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 3,
]);

$wanBody = curl_exec($ch);
$wanCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

if ($wanBody === false || $wanCode < 200 || $wanCode >= 300) {
    http_response_code(502);
    echo '❌ Failed to fetch WAN IP';
    exit;
}

$wanIp = trim($wanBody);

if (filter_var($wanIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
    http_response_code(502);
    echo '❌ Invalid WAN IP';
    exit;
}

// --- Step 2: PUT the WAN IP to MIAB DNS API ---

$url  = 'https://mail.prsws.com/admin/dns/custom/vpn.prsws.net/A';
$user = getenv('MIAB_USER') ?: '';
$pass = getenv('MIAB_PASS') ?: '';

if ($user === '' || $pass === '') {
    http_response_code(500);
    echo '❌ Missing MIAB credentials';
    exit;
}

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST  => 'PUT',
    CURLOPT_POSTFIELDS     => $wanIp,
    CURLOPT_TIMEOUT        => 8,
    CURLOPT_CONNECTTIMEOUT => 4,
    CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
    CURLOPT_USERPWD        => $user . ':' . $pass,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 3,
    CURLOPT_USERAGENT      => $userAgent,
]);

$putBody = curl_exec($ch);
$putCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

if ($putBody === false || $putCode < 200 || $putCode >= 300) {
    http_response_code(502);
    echo '❌ DNS update failed (HTTP ' . $putCode . ')';
    exit;
}

echo '✅ Synced to ' . $wanIp;