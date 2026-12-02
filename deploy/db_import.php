<?php
// Wait for the database, then import the seed dump once if the schema is empty.
require __DIR__ . '/db_config.php';

$db   = rasmati_db_config();
$dump = __DIR__ . '/rasmati.sql';
$prefix = $db['prefix'];

function logline(string $m): void
{
    fwrite(STDOUT, '[' . date('H:i:s') . '] ' . $m . PHP_EOL);
}

// Wait for MySQL to accept connections.
$conn = null;
for ($i = 1; $i <= 30; $i++) {
    $conn = @new mysqli($db['host'], $db['user'], $db['pass'], '', (int)$db['port']);
    if (!$conn->connect_errno) {
        break;
    }
    logline("Waiting for database ({$i}/30): {$conn->connect_error}");
    sleep(2);
    $conn = null;
}
if (!$conn) {
    fwrite(STDERR, "Could not connect to the database.\n");
    exit(1);
}
$conn->set_charset('utf8mb4');
logline("Connected to {$db['host']}:{$db['port']}");

// Ensure the database exists.
$name = $conn->real_escape_string($db['name']);
@$conn->query("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
if (!$conn->select_db($db['name'])) {
    fwrite(STDERR, "Cannot select database {$db['name']}: {$conn->error}\n");
    exit(1);
}

$table = $conn->real_escape_string($prefix . 'store');
$res = $conn->query("SHOW TABLES LIKE '{$table}'");
$exists = $res && $res->num_rows > 0;

if ($exists) {
    logline("Schema already present; skipping import.");
    exit(0);
}

if (!is_file($dump)) {
    fwrite(STDERR, "Dump file not found: {$dump}\n");
    exit(1);
}
logline('Importing seed dump...');
$sql = file_get_contents($dump);
if ($sql === false) {
    fwrite(STDERR, "Cannot read dump file.\n");
    exit(1);
}

$ok = $conn->multi_query($sql);
if ($ok) {
    // Drain every result set; next_result() reports statement errors via errno.
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}
if (!$ok || $conn->errno) {
    fwrite(STDERR, "Import failed: {$conn->error}\n");
    exit(1);
}
logline('Import complete.');
