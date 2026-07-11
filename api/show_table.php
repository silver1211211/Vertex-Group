<?php
// PHASE A12: this endpoint dumps the full database schema (every table
// and column name) and had NO authentication at all — publicly
// reachable recon for an attacker. It is not called by any page in the
// app (confirmed: zero references anywhere in api/, admin/, or user/).
// Gated behind admin authentication rather than deleted, in case it's
// still useful for local development.
require_once __DIR__ . '/../config.php';
require_admin();
global $pdo;

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$schema = [];
foreach ($tables as $table) {
    $cols = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
    $schema[$table] = array_column($cols, 'Field');
}
header('Content-Type: application/json');
echo json_encode($schema, JSON_PRETTY_PRINT);