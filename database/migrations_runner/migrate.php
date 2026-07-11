<?php
// database/migrations_runner/migrate.php
//
// PHASE B26 — lightweight migration tracking, added because Phase A
// introduced database/migrations/*.sql but no tracking mechanism; those
// files were applied manually. This script is CLI-only (see the guard
// immediately below) — it is never reachable over HTTP and never runs
// automatically on a request, per Phase B26's requirements.
//
// Usage (from the project root):
//   php database/migrations_runner/migrate.php            # apply pending migrations
//   php database/migrations_runner/migrate.php --dry-run   # show what would run, apply nothing
//   php database/migrations_runner/migrate.php --status     # list applied vs pending, apply nothing
//
// Design notes:
//   - Migration files are matched by database/migrations/*.sql,
//     excluding *_rollback.sql. Filenames are timestamp-prefixed
//     (YYYY_MM_DD_HHMMSS_description.sql), so a plain sort() is
//     chronological.
//   - Each migration is executed via the `mysql` CLI client (shelled
//     out via proc_open, not PDO). This is a deliberate choice, not an
//     oversight: Phase A's migration uses `DELIMITER $$ ... $$
//     DELIMITER ;` blocks to define temporary stored procedures for
//     idempotent ALTER TABLE / ADD COLUMN logic. PDO has no concept of
//     the DELIMITER meta-command (it is a mysql-client-only construct)
//     and cannot execute such a file correctly; the mysql client can,
//     because it's the same tool this project's migrations were
//     authored and manually tested against.
//   - MySQL DDL statements (CREATE TABLE, ALTER TABLE, etc.) cause an
//     implicit commit and are not transactional in MySQL regardless of
//     client — this runner does not claim otherwise. Each migration
//     file is responsible for being safe to interrupt/re-run, which is
//     exactly what the idempotent IF-NOT-EXISTS-style pattern in
//     database/migrations/2026_07_11_000001_phase_a_stabilization.sql
//     already guarantees.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain');
    die("This tool is CLI-only and cannot be run over HTTP.\n");
}

require_once __DIR__ . '/../../config.php';

$migrationsDir = realpath(__DIR__ . '/../migrations');
$dryRun = in_array('--dry-run', $argv, true);
$statusOnly = in_array('--status', $argv, true);

function find_mysql_client(): ?string {
    // Same auto-detection approach used by scripts/dev.js — avoids
    // hardcoding a Laragon MySQL point-release version that will
    // eventually change.
    $laragonMysqlDir = 'C:/laragon/bin/mysql';
    if (!is_dir($laragonMysqlDir)) return null;
    foreach (scandir($laragonMysqlDir) as $entry) {
        if (str_starts_with($entry, 'mysql-')) {
            $candidate = "$laragonMysqlDir/$entry/bin/mysql.exe";
            if (file_exists($candidate)) return $candidate;
        }
    }
    return null;
}

function run_sql_file(string $mysqlBin, string $file): array {
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $cmd = [$mysqlBin, '-h', DB_HOST, '-u', DB_USER, '-p' . DB_PASS, DB_NAME];
    $process = proc_open($cmd, $descriptors, $pipes);
    if (!is_resource($process)) {
        return [false, 'Could not start mysql client process.'];
    }

    fwrite($pipes[0], file_get_contents($file));
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    // mysql CLI prints a harmless "[Warning] Using a password on the
    // command line interface can be insecure." notice to stderr even
    // on success — don't treat that alone as failure.
    $realError = trim(preg_replace('/^mysql: \[Warning\].*$/m', '', $stderr));

    if ($exitCode !== 0 || $realError !== '') {
        return [false, $realError !== '' ? $realError : "mysql exited with code $exitCode"];
    }
    return [true, $stdout];
}

// ── Ensure the tracking table exists ────────────────────────────────
$pdo->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL UNIQUE,
        applied_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// One-time backfill: Phase A's migration was applied manually before
// this tracking table existed. Record it as already-applied so this
// runner doesn't try to re-run it (harmless if it did — the file is
// idempotent — but tracking should reflect reality).
$phaseAFile = '2026_07_11_000001_phase_a_stabilization.sql';
$stmt = $pdo->prepare("SELECT COUNT(*) FROM schema_migrations WHERE migration = ?");
$stmt->execute([$phaseAFile]);
if ($stmt->fetchColumn() == 0 && file_exists($migrationsDir . '/' . $phaseAFile)) {
    $pdo->prepare("INSERT INTO schema_migrations (migration, applied_at) VALUES (?, NOW())")
        ->execute([$phaseAFile]);
    echo "[backfill] Recorded $phaseAFile as already applied (was run manually during Phase A).\n";
}

// ── Discover migration files ────────────────────────────────────────
$files = glob($migrationsDir . '/*.sql');
$files = array_values(array_filter($files, fn($f) => !str_ends_with($f, '_rollback.sql')));
sort($files);

$appliedStmt = $pdo->query("SELECT migration FROM schema_migrations");
$applied = $appliedStmt->fetchAll(PDO::FETCH_COLUMN);

echo "Vertex Group migration runner\n";
echo str_repeat('-', 40) . "\n";

if (empty($files)) {
    echo "No migration files found in $migrationsDir\n";
    exit(0);
}

$pending = [];
foreach ($files as $file) {
    $name = basename($file);
    $isApplied = in_array($name, $applied, true);
    echo ($isApplied ? "[applied] " : "[pending] ") . $name . "\n";
    if (!$isApplied) $pending[] = $file;
}

if ($statusOnly) {
    echo str_repeat('-', 40) . "\n";
    echo count($pending) . " pending, " . count($applied) . " applied.\n";
    exit(0);
}

if (empty($pending)) {
    echo "\nNothing to do — all migrations already applied.\n";
    exit(0);
}

if ($dryRun) {
    echo "\nDry run — would apply " . count($pending) . " migration(s). Nothing executed.\n";
    exit(0);
}

$mysqlBin = find_mysql_client();
if (!$mysqlBin) {
    fwrite(STDERR, "\nCould not locate the mysql client under C:/laragon/bin/mysql — aborting.\n");
    exit(1);
}

echo "\nApplying " . count($pending) . " migration(s)...\n";
foreach ($pending as $file) {
    $name = basename($file);
    echo "  -> $name ... ";
    [$ok, $output] = run_sql_file($mysqlBin, $file);
    if (!$ok) {
        echo "FAILED\n\n$output\n";
        fwrite(STDERR, "\nMigration $name failed. Stopping — no further migrations were attempted.\n");
        exit(1);
    }
    $pdo->prepare("INSERT INTO schema_migrations (migration, applied_at) VALUES (?, NOW())")
        ->execute([$name]);
    echo "OK\n";
}

echo "\nAll migrations applied successfully.\n";
