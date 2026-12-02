# PostgreSQL setup on Supabase

Use a new empty database/project for the initial import. First apply `database/migrations/postgres/001_initial_schema.sql`, then run the CLI data migration described in `database/README-postgres-migration.md`.

The app setup page can test and store a PostgreSQL connection and requires an SSL mode. It is not yet safe to switch production FleetDesk to PostgreSQL: MySQL-only runtime queries are still being converted. Continue to select MySQL for the active app until that compatibility work is complete.
