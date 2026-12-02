# Set up a separate Google OAuth client for local XAMPP

Use this when local FleetDesk sign-in is unavailable and the authenticated Settings page cannot be opened. This utility is CLI-only; web requests to it return 404. It saves settings to the database configured by this project and encrypts the client secret using FleetDesk's secure storage outside the web directory.

## Google Cloud Console values

Create a **Web application** OAuth client. For the local URL `http://localhost/fleet-management`, enter:

- **Authorized JavaScript origin:** `http://localhost`
- **Authorized redirect URI:** `http://localhost/fleet-management/api/google-auth.php?action=callback`

The origin has no path. The redirect URI must match exactly, including `?action=callback`. If you use `127.0.0.1` instead of `localhost`, use that host consistently in the app and OAuth callback.

## Save credentials into the local app

Open PowerShell and run:

```powershell
cd C:\xampp\htdocs\fleet-management
php .\deployment\local-google-auth-setup.php
```

Enter the OAuth client ID, then the secret in the hidden PowerShell prompt. Use the callback above. For a personal Google account, answer **No** to Workspace-domain restriction. The utility enables Google sign-in in this local database; it does not change the VPS database or Google Sheet.

Then sign in at `http://localhost/fleet-management/login.php`. The Google account must already have a FleetDesk role. If it is the App Controller account, its authenticator OTP is still required for elevated controls.

Do not paste the client secret into chat or add it to source control.
