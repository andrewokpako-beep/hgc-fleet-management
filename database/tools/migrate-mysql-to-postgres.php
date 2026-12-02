<?php
declare(strict_types=1);

// CLI-only, empty-target MySQL -> PostgreSQL migration helper.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../../config/config.php';

function ident(string $name): string { return '"' . str_replace('"', '""', $name) . '"'; }
function env_required(string $key): string { $value = getenv($key); if ($value === false || $value === '') throw new RuntimeException("Set {$key} before running this migration."); return $value; }

$apply = in_array('--apply', $argv, true);
$mysqlDsn = getenv('FLEET_MYSQL_DSN') ?: 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
$mysqlUser = getenv('FLEET_MYSQL_USER') ?: (DB_DRIVER === 'mysql' ? DB_USER : '');
$mysqlPass = getenv('FLEET_MYSQL_PASSWORD');
if ($mysqlPass === false && DB_DRIVER === 'mysql') $mysqlPass = DB_PASS;
if ($mysqlUser === '') throw new RuntimeException('Set FLEET_MYSQL_USER and FLEET_MYSQL_PASSWORD for the MySQL source.');
$pgDsn = 'pgsql:host=' . env_required('FLEET_PG_HOST') . ';port=' . (getenv('FLEET_PG_PORT') ?: '5432') . ';dbname=' . (getenv('FLEET_PG_DATABASE') ?: 'postgres') . ';sslmode=' . (getenv('FLEET_PG_SSLMODE') ?: 'require');
$pgUser = env_required('FLEET_PG_USER');
$pgPass = env_required('FLEET_PG_PASSWORD');
$opts = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false];
$source = new PDO($mysqlDsn, $mysqlUser, (string)$mysqlPass, $opts);
$target = new PDO($pgDsn, $pgUser, $pgPass, $opts);
$tables = $target->query("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE' ORDER BY table_name")->fetchAll(PDO::FETCH_COLUMN);
if (!$tables) throw new RuntimeException('No public tables found. Apply database/migrations/postgres/001_initial_schema.sql first.');
$existingRows = 0;
foreach ($tables as $table) $existingRows += (int)$target->query('SELECT COUNT(*) FROM public.' . ident((string)$table))->fetchColumn();
if ($apply && $existingRows > 0) throw new RuntimeException('Refusing to import into a non-empty PostgreSQL database. Use a new empty database; this tool never truncates a target.');
$sourceTables = array_map('strval', $source->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
$missing = array_values(array_diff($tables, $sourceTables));
if ($missing) throw new RuntimeException('MySQL source is missing tables from the PostgreSQL baseline: ' . implode(', ', $missing));

$target->beginTransaction();
try {
    $target->exec('SET CONSTRAINTS ALL DEFERRED');
    $total = 0;
    foreach ($tables as $table) {
        $columns = $target->query("SELECT column_name FROM information_schema.columns WHERE table_schema='public' AND table_name=" . $target->quote((string)$table) . ' ORDER BY ordinal_position')->fetchAll(PDO::FETCH_COLUMN);
        if (!$columns) continue;
        $columnSql = implode(',', array_map(fn($c)=>ident((string)$c), $columns));
        $marks = implode(',', array_fill(0, count($columns), '?'));
        $insert = $target->prepare('INSERT INTO public.' . ident((string)$table) . ' (' . $columnSql . ') VALUES (' . $marks . ')');
        $read = $source->query('SELECT ' . implode(',', array_map(fn($c)=>'`' . str_replace('`','``',(string)$c) . '`', $columns)) . ' FROM `' . str_replace('`','``',(string)$table) . '`');
        $count = 0;
        while ($row = $read->fetch(PDO::FETCH_NUM)) { $insert->execute($row); $count++; }
        $total += $count;
        if ($apply && in_array('id', $columns, true)) {
            $seqQuery = $target->prepare('SELECT pg_get_serial_sequence(?, ?)');
            $seqQuery->execute([(string)$table, 'id']);
            $sequence = $seqQuery->fetchColumn();
            if ($sequence) $target->exec('SELECT setval(' . $target->quote((string)$sequence) . ', COALESCE((SELECT MAX(' . ident('id') . ') FROM public.' . ident((string)$table) . '),1), EXISTS(SELECT 1 FROM public.' . ident((string)$table) . '))');
        }
        echo sprintf("%-48s %d rows\n", $table, $count);
    }
    if ($apply) $target->commit(); else $target->rollBack();
    echo ($apply ? 'Imported ' : 'Dry run validated ') . $total . ' rows across ' . count($tables) . ' tables.\n';
    if (!$apply) echo "No PostgreSQL data was changed. Re-run with --apply to import into a new empty target.\n";
} catch (Throwable $e) { if ($target->inTransaction()) $target->rollBack(); throw $e; }
