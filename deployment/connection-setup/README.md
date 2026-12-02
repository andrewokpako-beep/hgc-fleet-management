# FleetDesk connection setup

`/connection-setup.php` is a standalone setup page. It does not require a FleetDesk session, but it is protected by a separate server setup key because it can replace database and Google OAuth credentials.

## Generate the key locally and use it on production

1. From your local FleetDesk folder, run the key generator. On XAMPP PowerShell:

   ```sh
   C:\xampp\php\php.exe deployment\connection-setup\generate-key.php
   ```

2. Keep the generated key. Upload the generated `config/connection-setup.key` verifier file to the same `config` folder in your production FleetDesk installation using your host's File Manager or FTP. The verifier file contains only the hash; the original key is not stored in it.
3. Deploy the updated FleetDesk files and install the FleetDesk schema. Visit `https://your-host/fleet-management/connection-setup.php` and enter the generated key with the production database and OAuth Web client settings. Choose MySQL or PostgreSQL and enter the appropriate host, database, username, password, port, and (for PostgreSQL) SSL mode.
4. Add the callback URL shown on the setup page under Google Cloud Console → OAuth client → **Authorized redirect URIs**. It must match exactly.
5. After setup, delete `config/connection-setup.key` from production to lock the wizard. Keep the local copy private. To change credentials in future, generate a fresh key locally and upload its new verifier file.

The setup page creates a private credential directory outside the app if the web server can write there. Otherwise set `FLEET_SECURE_DIR` in the hosting control panel to a writable private directory outside the document root.

The setup page stores database settings in `fleet-runtime.php` alongside the secure OAuth credential files. The OAuth client secret is encrypted with a random key in that directory. Both files are written with owner-only permissions.

## Database support

The wizard accepts MySQL only. FleetDesk currently has MySQL-specific schema migrations and SQL statements, so selecting PostgreSQL is not a configuration-only change. A PostgreSQL option should be added after a full database-driver and schema migration.
