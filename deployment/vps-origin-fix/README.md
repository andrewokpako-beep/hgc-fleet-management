# FleetDesk VPS same-origin request fix

This fix addresses the shared `Request was not accepted. Open the page from this FleetDesk site.` response on authenticated POST actions.

## What changed

- `includes/certificate-auth.php` now validates POST requests against a small exact-origin allow-list rather than comparing the browser origin to the web server's internal `HTTP_HOST`. That comparison can fail when a reverse proxy changes the upstream host.
- The check still requires a browser `Origin` (or `Referer` fallback) matching an allowed origin and rejects requests from other sites. It no longer depends on `X-Requested-With`, which some proxies remove.
- `allowed-origins.php` includes the current VPS origin and local XAMPP origins.

## Deploy

The installer updates only the shared origin-check function in `includes/certificate-auth.php`; it does not replace the rest of that file. Before writing, it creates a timestamped backup alongside the target file.

From Windows PowerShell, upload this folder to the VPS:

```powershell
scp -r C:\xampp\htdocs\fleet-management\deployment\vps-origin-fix sever@100.72.190.41:/tmp/
```

In the SSH session, run:

```sh
sudo mkdir -p /var/www/fleet-management/deployment
sudo cp -a /tmp/vps-origin-fix /var/www/fleet-management/deployment/
sudo php /var/www/fleet-management/deployment/vps-origin-fix/apply-fix.php
```

The installer requires write permission to `includes/certificate-auth.php`; running it with `sudo` provides that if needed. It prints the backup filename when successful.

The allowed public origin is currently:

`https://princeserver.tail51bb0d.ts.net:10000`

It must match the address users type into the browser, including scheme and port. If the VPS URL changes, update the fallback in `allowed-origins.php` or set the PHP/web-server environment variable `FLEET_PUBLIC_ORIGIN` to the new origin. Do not include a path such as `/index.php`.

After installation, sign in again if needed and retry the action. No database migration or application restart is required.
