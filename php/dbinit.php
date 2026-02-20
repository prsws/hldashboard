<?php

// Database configuration
$databasePath = '../data/hldashboard.db';

// Connect to the SQLite database
try {
    $pdo = new PDO('sqlite:' . $databasePath);
} catch (PDOException $e) {
    die("Could not connect to the database: " . $e->getMessage());
}

// Function to execute SQL statements from a file
function runSqlFile($filename, $pdo)
{
    $sql = file_get_contents($filename);
    if ($sql === false) {
        throw new Exception("Failed to read SQL script: " . $filename);
    }

    $statements = explode(';', $sql);

    foreach ($statements as $statement) {
        // Trim whitespace
        $statement = trim($statement);
        if (empty($statement)) continue;

        try {
            $pdo->exec($statement);
        } catch (PDOException $e) {
            die("Failed to execute statement: " . $statement . "\n" . $e->getMessage());
        }
    }
}

// Execute schema.sql
runSqlFile('../data/schema.sql', $pdo);

// Execute seed.example.sql
runSqlFile('../data/seed.casadelta.sql', $pdo);

echo "Database initialized successfully.\n";

?>
