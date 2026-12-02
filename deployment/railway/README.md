# Railway deployment and Supabase connection

## Connect this app to Supabase

FleetDesk now includes a PostgreSQL runtime compatibility adapter and a PostgreSQL baseline schema. A successful connection check confirms the host, username, password, TLS, network path, and installed FleetDesk schema are reachable. It does not migrate data; migrate and compare records before directing a production deployment to Supabase.

After applying the PostgreSQL schema and migrating data, set these in the Railway service's **Variables** tab (never in GitHub):

- `DB_DRIVER=pgsql`
- `DB_HOST` = Supabase database hostname or pooler hostname
- `DB_PORT=5432` (use the port shown for your chosen Supabase connection method)
- `DB_NAME=postgres`
- `DB_USER` = the database username shown by Supabase (pooler usernames can include the project reference)
- `DB_PASS` = database password
- `DB_SSLMODE=require`
- `RAILPACK_PHP_EXTENSIONS=pdo_pgsql` (installs the PHP PostgreSQL PDO driver required by this app)

Supabase dashboard → **Connect** → choose Direct or Session Pooler, then copy the connection details. Railway services are long-running; use the Supabase option that matches your network and IPv4 availability. Supabase direct connections may require IPv6 support or its IPv4 add-on. Keep TLS enabled.

## Keep secure files private

Do not commit the local `secure/` contents. They contain signing/encryption keys, OAuth credentials, a Google service-account credential, and certificate documents. The repository ignores all files in `secure/`; only its protective `.htaccess`, deny page, and this instruction file are tracked.

For Railway, create and attach a persistent volume to the web service, for example mounted at `/data/fleet-secure`, then set:

- `FLEET_SECURE_DIR=/data/fleet-secure`
- `FLEET_GOOGLE_CREDENTIALS_FILE=/data/fleet-secure/google-service-account.json`

Copy the required credentials to that private volume using Railway's secure file access/upload flow. Avoid deploying credentials inside the web root. The path fallback uses the project `secure/` directory on local XAMPP, preserves `C:\xampp\secure\fleet` as a fallback, and uses a private sibling fallback on Railway when no secure path variable is set.

The setup wizard also needs its generated verifier file at `config/connection-setup.key`; after configuring the service, remove that verifier from production to lock the setup page. Keep its original key private.

## Deploy from GitHub

In Railway, open the service → **Settings** → **Service Source** → **Connect Repo**, select `andrewokpako-beep/hgc-fleet-management`, and choose the branch you intend to deploy. Railway can build and deploy commits pushed to its connected branch when autodeploy is enabled.
