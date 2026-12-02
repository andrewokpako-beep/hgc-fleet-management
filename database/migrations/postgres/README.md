# PostgreSQL setup on Supabase

Use a new empty Supabase database. Apply `001_initial_schema.sql` once in Supabase SQL Editor; it contains the current FleetDesk schema and no application data. Do not apply the MySQL migration files in `database/migrations/` to PostgreSQL.

After the baseline is installed, use `connection-setup.php` to test and save the app's PostgreSQL connection, or set the server-side `DB_DRIVER=pgsql`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `DB_SSLMODE=require` variables in Railway. Keep the password private. The application uses a PDO compatibility adapter for legacy MySQL SQL while preserving MySQL as a supported backend.

To migrate existing MySQL records, use the CLI-only tool documented in `database/README-postgres-migration.md`. It defaults to a dry run and refuses to import into a PostgreSQL database that already contains rows. Compare the dry-run report, then use `--apply` against the intended empty Supabase database.

The repository's runtime SQL conversion has been reviewed and is selectable. Live Supabase behavior still depends on installing the schema, migrating the data, and validating the real deployment connection and key workflows. Do not enable outbound Google Sheets sync until the imported data and application reports have been checked.
