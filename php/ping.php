<?php
declare(strict_types=1);

/**
 * @file ping.php
 * @description HTMX endpoint that performs an ICMP ping against a given private IPv4
 *              address and returns an HTML fragment with emoji status indicators
 *              (🟢 ▲ Up / 🔴 ▼ Down). Only accepts RFC1918 and link-local addresses
 *              for safety. Detects the OS (macOS/FreeBSD vs Linux) to use the correct
 *              ping timeout flag. Emits an HX-Trigger response header ("pingResult")
 *              so the client-side JS can update the parent tile's data-status attribute
 *              for CSS-driven border coloring.
 *
 * @version 1.1 — 2026-02-16
 * @author  Claude (Anthropic AI Assistant) — Development
 * @author  José F. Reyes Santana — Inspiration, design, and additional editing
 *
 * Usage: php/ping.php?ip=192.168.1.6
 */

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

$ip = $_GET['ip'] ?? '';

// Validate: must be a valid IPv4 address
if (!is_string($ip) || $ip === '' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
    http_response_code(400);
    echo '<span class="status-text">⚠️ Invalid</span>';
    exit;
}

// Safety: only allow private/local RFC1918 + link-local ranges
// 10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16, 169.254.0.0/16
if (
    !str_starts_with($ip, '10.') &&
    !str_starts_with($ip, '192.168.') &&
    !str_starts_with($ip, '169.254.') &&
    !preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $ip)
) {
    http_response_code(403);
    echo '<span class="status-text">⚠️ Denied</span>';
    exit;
}

// Detect OS for correct ping flags
// macOS/FreeBSD: ping -c 1 -W 2000 (timeout in ms)
// Linux: ping -c 1 -W 2 (timeout in seconds)
$os = PHP_OS_FAMILY;

if ($os === 'Darwin' || $os === 'BSD') {
    // macOS and FreeBSD: -W is in milliseconds
    $cmd = sprintf('ping -c 1 -W 2000 %s 2>&1', escapeshellarg($ip));
} else {
    // Linux and others: -W is in seconds
    $cmd = sprintf('ping -c 1 -W 2 %s 2>&1', escapeshellarg($ip));
}

$output = [];
$exitCode = -1;
exec($cmd, $output, $exitCode);

$isUp = ($exitCode === 0);
$status = $isUp ? 'up' : 'down';
$emoji = $isUp ? '🟢 ▲' : '🔴 ▼';
$label = $isUp ? 'Up' : 'Down';

// Send HX-Trigger header so the client can update the parent tile's data-status
// We use a custom event that carries the status value
header('HX-Trigger: {"pingResult": {"ip": "' . $ip . '", "status": "' . $status . '"}}');

echo '<span class="status-text">' . $emoji . ' ' . $label . '</span>';