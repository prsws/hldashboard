<?php
declare(strict_types=1);

/**
 * @file render-section.php
 * @description Renders a dashboard tile grid for a given section from SQLite (HTMX fragment).
 *
 * Usage:
 *   php/render-section.php?section=local
 *
 * Output:
 *   <div class="tile-grid">...</div>
 */

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

// Enable error display for debugging (remove after fixing)
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/load-env.php';
loadEnv();

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function placeholder(string $message, int $httpCode = 200): void
{
    http_response_code($httpCode);
    echo '<div class="tile-grid">';
    echo '<div class="tile tile-placeholder"><span class="tile-label">' . h($message) . '</span></div>';
    echo '</div>';
    exit;
}

$section = $_GET['section'] ?? '';
if (!is_string($section)) {
    placeholder('Invalid section', 400);
}

$section = trim($section);

$allowedSections = ['local', 'cloud', 'nodes', 'apps'];
if (!in_array($section, $allowedSections, true)) {
    placeholder('Invalid section', 400);
}

$dbPath = getProjectPath('data/hldashboard.db');

// Debug: log the resolved path
error_log("render-section.php: Attempting to open database at {$dbPath}");
error_log("render-section.php: Database file exists: " . (file_exists($dbPath) ? 'YES' : 'NO'));
error_log("render-section.php: Database is readable: " . (is_readable($dbPath) ? 'YES' : 'NO'));
error_log("render-section.php: Project root: " . getProjectRoot());
error_log("render-section.php: DOCUMENT_ROOT: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'NOT SET'));

if (!is_file($dbPath)) {
    error_log("render-section.php: Database not found at {$dbPath}");
    placeholder('Database not found: ' . $dbPath, 500);
}

try {
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $stmt = $pdo->prepare(
        'SELECT id, name, description, icon, href, ping_ip, wol
         FROM tiles
         WHERE enabled = 1 AND section = :section
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([':section' => $section]);
    $tiles = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('render-section.php ERROR: ' . $e->getMessage());
    error_log('render-section.php ERROR FILE: ' . $e->getFile());
    error_log('render-section.php ERROR LINE: ' . $e->getLine());
    error_log('render-section.php ERROR TRACE: ' . $e->getTraceAsString());

    // Show error in response for debugging (remove in production)
    placeholder('Failed to load tiles: ' . $e->getMessage(), 500);
}

echo '<div class="tile-grid">';

if (!$tiles) {
    echo '<div class="tile tile-placeholder"><span class="tile-label">No tiles configured</span></div>';
    echo '</div>';
    exit;
}

foreach ($tiles as $t) {
    $name = isset($t['name']) && is_string($t['name']) ? trim($t['name']) : '';
    $desc = isset($t['description']) && is_string($t['description']) ? trim($t['description']) : '';
    $icon = isset($t['icon']) && is_string($t['icon']) ? trim($t['icon']) : '';
    $href = isset($t['href']) && is_string($t['href']) ? trim($t['href']) : '';
    $pingIp = isset($t['ping_ip']) && is_string($t['ping_ip']) ? trim($t['ping_ip']) : '';
    $wol = isset($t['wol']) ? (int)$t['wol'] : 0;

    // Safety: keep anchor valid even if empty. (Optional: render a <div> instead.)
    $hrefAttr = $href !== '' ? $href : '#';

    // A tile is "clickable" only if href is provided.
    $isClickable = ($href !== '' && $href !== '#');

    echo '<a'
        . ' href="' . h($hrefAttr) . '"'
        . ($isClickable ? ' target="_blank" rel="noopener noreferrer"' : '')
        . ' class="tile"'
        . ' data-status="unknown"'
        . '>';

    echo '<div>';
    if ($icon !== '') {
        echo '<img src="' . h($icon) . '" alt="" class="tile-image">';
    }
    echo '<span class="tile-label">' . h($name !== '' ? $name : 'Unnamed') . '</span>';
    echo '</div>';

    echo '<span class="tile-desc">' . h($desc) . '</span>';

    if ($pingIp !== '') {
        // ping.php already validates allowed ranges; we still escape for HTML safety.
        echo '<div class="tile-status-indicator"'
            . ' hx-get="php/ping.php?ip=' . h($pingIp) . '"'
            . ' hx-trigger="load, every 60s"'
            . ' hx-swap="innerHTML"'
            . '>'
            . '<span class="status-dot"></span> <span class="status-text">Unknown</span>'
            . '</div>';
    } else {
        // Optional: if WOL is enabled but no ping_ip, you might want a UI affordance later.
        // For now, we simply render no indicator.
        if ($wol === 1) {
            // Intentionally no output (placeholder for future WOL button/indicator).
        }
    }

    echo '</a>';
}

echo '</div>';