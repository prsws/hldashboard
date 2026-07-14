<?php

/**
 * Get the project root directory.
 * Works both in CLI and web server contexts.
 */
function getProjectRoot(): string {
    static $projectRoot = null;

    if ($projectRoot !== null) {
        return $projectRoot;
    }

    // Web server context: use DOCUMENT_ROOT
    if (isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== '') {
        $projectRoot = realpath($_SERVER['DOCUMENT_ROOT']);
        return $projectRoot;
    }

    // CLI context: walk up from __DIR__ to find project markers
    $dir = __DIR__;
    for ($i = 0; $i < 5; $i++) {
        if (file_exists($dir . '/index.html') || file_exists($dir . '/.env.example')) {
            $projectRoot = realpath($dir);
            return $projectRoot;
        }
        $parentDir = dirname($dir);
        if ($parentDir === $dir) {
            break;
        }
        $dir = $parentDir;
    }

    // Fallback: assume script is in php/ subdirectory
    $projectRoot = realpath(__DIR__ . '/..');
    return $projectRoot;
}

/**
 * Get the absolute path to a project file/directory.
 *
 * @param string $relativePath Path relative to project root (e.g., 'data/hldashboard.db')
 * @return string Absolute path
 */
function getProjectPath(string $relativePath): string {
    return getProjectRoot() . '/' . ltrim($relativePath, '/');
}

function loadEnv($envPath = null) {
    // If no path provided, auto-detect
    if ($envPath === null) {
        $envPath = getProjectPath('.env');
    }

    if (!file_exists($envPath)) {
        error_log("load-env.php: No .env file found at {$envPath}");
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || $line[0] === '#') {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = substr($line, 7);
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);

        $name = trim($name);
        $value = trim($value);

        // Remove quotes if present
        if (
            ($value[0] === '"' && str_ends_with($value, '"')) ||
            ($value[0] === "'" && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        // Don't override existing environment variables
        if (getenv($name) === false) {
            putenv("$name=$value");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}