<?php
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/load-env.php';

echo "=== Dashboard Diagnostic ===\n\n";

echo "PHP Version: " . PHP_VERSION . "\n";
echo "Script: " . __FILE__ . "\n";
echo "Script Dir: " . __DIR__ . "\n\n";

echo "--- Server Variables ---\n";
echo "DOCUMENT_ROOT: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'NOT SET') . "\n";
echo "SCRIPT_FILENAME: " . ($_SERVER['SCRIPT_FILENAME'] ?? 'NOT SET') . "\n";
echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'NOT SET') . "\n\n";

echo "--- Project Paths ---\n";
$projectRoot = getProjectRoot();
echo "Project Root: {$projectRoot}\n";
echo "Project Root Exists: " . (is_dir($projectRoot) ? 'YES' : 'NO') . "\n";
echo "Project Root Readable: " . (is_readable($projectRoot) ? 'YES' : 'NO') . "\n\n";

echo "--- Database ---\n";
$dbPath = getProjectPath('data/hldashboard.db');
echo "Database Path: {$dbPath}\n";
echo "Database Exists: " . (file_exists($dbPath) ? 'YES' : 'NO') . "\n";
echo "Database Readable: " . (is_readable($dbPath) ? 'YES' : 'NO') . "\n";

if (file_exists($dbPath)) {
    echo "Database Size: " . filesize($dbPath) . " bytes\n";
    echo "Database Permissions: " . substr(sprintf('%o', fileperms($dbPath)), -4) . "\n";
    
    try {
        $pdo = new PDO('sqlite:' . $dbPath);
        echo "Database Connection: SUCCESS\n";
        
        $result = $pdo->query("SELECT COUNT(*) as count FROM tiles");
        $row = $result->fetch(PDO::FETCH_ASSOC);
        echo "Total Tiles in DB: " . ($row['count'] ?? 'UNKNOWN') . "\n";
        
        $result = $pdo->query("SELECT section, COUNT(*) as count FROM tiles WHERE enabled = 1 GROUP BY section");
        echo "\nTiles by Section:\n";
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            echo "  {$row['section']}: {$row['count']}\n";
        }
    } catch (Exception $e) {
        echo "Database Connection: FAILED\n";
        echo "Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "\nDatabase file does not exist!\n";
    $dataDir = dirname($dbPath);
    echo "Data directory: {$dataDir}\n";
    echo "Data directory exists: " . (is_dir($dataDir) ? 'YES' : 'NO') . "\n";
    echo "Data directory readable: " . (is_readable($dataDir) ? 'YES' : 'NO') . "\n";
    echo "Data directory writable: " . (is_writable($dataDir) ? 'YES' : 'NO') . "\n";
    
    if (is_dir($dataDir)) {
        echo "\nContents of data directory:\n";
        $files = scandir($dataDir);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                echo "  - {$file}\n";
            }
        }
    }
}

echo "\n--- .env File ---\n";
$envPath = getProjectPath('.env');
echo ".env Path: {$envPath}\n";
echo ".env Exists: " . (file_exists($envPath) ? 'YES' : 'NO') . "\n";
echo ".env Readable: " . (is_readable($envPath) ? 'YES' : 'NO') . "\n\n";

echo "=== End Diagnostic ===\n";
