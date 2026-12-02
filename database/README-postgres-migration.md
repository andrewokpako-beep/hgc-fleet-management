# MySQL to Supabase PostgreSQL migration

## What's included

- `migrations/postgres/001_initial_schema.sql` is a PostgreSQL baseline generated from the current local MySQL schema snapshot. It creates the 49 current application tables and their indexes, checks, foreign keys, and timestamp update triggers. It contains no fleet or user data.
- `tools/generate-postgres-baseline.py` regenerates the baseline from a schema-only MySQL dump.
- `tools/migrate-mysql-to-postgres.php` copies rows from the configured MySQL database into a PostgreSQL database.
- `connection-setup.php` now offers MySQL and PostgreSQL connection testing/saving, including PostgreSQL SSL mode.

## Required order

1. Create a new Supabase project and use its PostgreSQL connection details. Keep database credentials in server-side secrets only.
2. Apply `migrations/postgres/001_initial_schema.sql` to the empty Supabase database using Supabase SQL Editor or `psql`.
3. Ensure the app host has PHP `pdo_pgsql` installed (and `pdo_mysql` if you want to keep MySQL selectable). For Railway Railpack, set `RAILPACK_PHP_EXTENSIONS=pdo_pgsql`. After migration, set server-side variables `DB_DRIVER=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_NAME=postgres`, `DB_USER`, `DB_PASS`, and `DB_SSLMODE=require`. Never commit database credentials to GitHub.
4. Run the data-copy tool from a trusted CLI environment with MySQL source and Supabase target credentials set as environment variables. It refuses to write to a target containing any rows.
5. Start with its dry-run mode (the default). Review every table count and resolve any type/data errors. Back up both databases.
6. Re-run with `--apply` only after confirming the destination is the intended empty project.
7. Compare row counts and key reports in both databases before changing production traffic.

Example PowerShell environment setup (do not paste real credentials into shared logs):

```powershell
$env:FLEET_MYSQL_USER = '...'
$env:FLEET_MYSQL_PASSWORD = '...'
$env:FLEET_PG_HOST = 'aws-0-region.pooler.supabase.com'
$env:FLEET_PG_PORT = '5432'
$env:FLEET_PG_DATABASE = 'postgres'
$env:FLEET_PG_USER = 'postgres.project-ref'
$env:FLEET_PG_PASSWORD = '...'
$env:FLEET_PG_SSLMODE = 'require'
C:\xampp\php\php.exe database\tools\migrate-mysql-to-postgres.php
C:\xampp\php\php.exe database\tools\migrate-mysql-to-postgres.php --apply
```

Use Supabase's recommended connection mode for the app host. A long-running Railway PHP service generally uses the direct or session-pooler connection; transaction poolers are intended for short-lived/serverless patterns and have prepared-statement limitations. Always require TLS/SSL.

## Runtime compatibility and activation

The active PHP application now uses `includes/database-compat.php` through `FleetPDO` to translate the remaining legacy MySQL query forms in PostgreSQL mode. Driver-specific queries such as the setup connection check, source observation JSON search, and audit history are handled explicitly. MySQL remains supported.

Install `migrations/postgres/001_initial_schema.sql` before selecting PostgreSQL. A successful connection test checks connectivity and that FleetDesk schema exists; it does not copy MySQL data. Use the CLI migration tool above for the one-time data copy, then compare row counts and important reports before moving Railway production traffic. The current runtime conversion has not been exercised against your live Supabase database yet; that requires the database password and deployed environment credentials.

## Migration safety

- Source MySQL is read-only for this tool.
- Dry run is default and rolls back the PostgreSQL transaction after checking all inserts.
- `--apply` refuses any target with existing table rows; it never truncates data.
- The script preserves explicit primary keys and resets PostgreSQL identity sequences.
- Do not enable outbound sheet sync during a database migration; this tool does not access Google Sheets.
