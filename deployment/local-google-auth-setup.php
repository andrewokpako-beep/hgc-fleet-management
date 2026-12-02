<?php
declare(strict_types=1);

// Local XAMPP recovery utility. It deliberately cannot be invoked over HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/google-oauth-settings.php';

function local_oauth_read(string $prompt, string $default = ''): string
{
    fwrite(STDOUT, $prompt . ($default !== '' ? " [{$default}]" : '') . ': ');
    $value = fgets(STDIN);
    if (!is_string($value)) {
        throw new RuntimeException('Could not read input. Run this from an interactive PowerShell window.');
    }
    $value = trim($value);
    return $value === '' ? $default : $value;
}

function local_oauth_read_secret(): string
{
    if (PHP_OS_FAMILY !== 'Windows' || !function_exists('proc_open')) {
        throw new RuntimeException('This recovery utility expects Windows PowerShell so the client secret can be entered without echoing it.');
    }

    $command = '$s=Read-Host -Prompt "OAuth client secret" -AsSecureString;'
        . '$b=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($s);'
        . 'try{[Console]::Out.Write([Runtime.InteropServices.Marshal]::PtrToStringBSTR($b))}'
        . 'finally{[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b)}';
    $pipes = [];
    $process = proc_open(
        ['powershell.exe', '-NoProfile', '-Command', $command],
        [0 => ['file', 'php://stdin', 'r'], 1 => ['pipe', 'w'], 2 => ['file', 'php://stderr', 'w']],
        $pipes
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start PowerShell secure input.');
    }
    $secret = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $exitCode = proc_close($process);
    $secret = is_string($secret) ? trim($secret) : '';
    if ($exitCode !== 0 || $secret === '') {
        throw new RuntimeException('No client secret was entered. Nothing was saved.');
    }
    return $secret;
}

function local_oauth_yes_no(string $prompt, bool $default): bool
{
    $answer = strtolower(local_oauth_read($prompt, $default ? 'y' : 'n'));
    return in_array($answer, ['y', 'yes'], true);
}

try {
    // Confirm the local secure-storage directory is available before asking for credentials.
    fleet_google_oauth_paths();
    $db = fleet_db();
    $saved = $db->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('google_workspace_signin_enabled','google_workspace_domain','google_require_workspace_domain','google_oauth_client_id','google_oauth_redirect_uri')")
        ->fetchAll(PDO::FETCH_KEY_PAIR);

    fwrite(STDOUT, "FleetDesk local Google sign-in setup\nThis updates only the database configured by this XAMPP project.\n\n");
    fwrite(STDOUT, 'Current callback: ' . ($saved['google_oauth_redirect_uri'] ?? '(not set)') . "\n\n");

    $clientId = local_oauth_read('OAuth web client ID');
    $secret = local_oauth_read_secret();
    $redirect = local_oauth_read('OAuth callback URL', 'http://localhost/fleet-management/api/google-auth.php?action=callback');
    $requireDomain = local_oauth_yes_no('Restrict sign-in to a Workspace domain?', false);
    $domain = $requireDomain
        ? strtolower(local_oauth_read('Workspace domain', (string)($saved['google_workspace_domain'] ?? '')))
        : '';

    if ($clientId === '' || !fleet_google_oauth_valid_redirect_uri($redirect)) {
        throw new RuntimeException('Enter a client ID and a valid callback. HTTP callbacks are allowed only for localhost. Nothing was saved.');
    }
    if ($requireDomain && !preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/', $domain)) {
        throw new RuntimeException('Enter a valid Workspace domain. Nothing was saved.');
    }

    // The OAuth secret is encrypted outside the public project directory by the shared helper.
    fleet_google_oauth_secret(true, $secret);
    unset($secret);

    $db->beginTransaction();
    $save = $db->prepare('INSERT INTO system_settings (setting_key, setting_value, description) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), description = VALUES(description)');
    $save->execute(['google_workspace_signin_enabled', '1', 'Enable Google sign-in for this FleetDesk database.']);
    $save->execute(['google_workspace_domain', $domain, 'Optional verified Google Workspace hosted domain.']);
    $save->execute(['google_require_workspace_domain', $requireDomain ? '1' : '0', 'Require a verified Workspace domain on sign-in.']);
    $save->execute(['google_oauth_client_id', $clientId, 'Google OAuth web application client ID.']);
    $save->execute(['google_oauth_redirect_uri', $redirect, 'Exact Google OAuth callback registered in the Cloud Console.']);
    $db->commit();

    fwrite(STDOUT, "\nSaved local Google sign-in settings.\nCallback: {$redirect}\nWorkspace restriction: " . ($requireDomain ? $domain : 'off') . "\n\nYou can now return to http://localhost/fleet-management/login.php and choose Continue with Google.\n");
} catch (Throwable $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Google sign-in setup failed: ' . $error->getMessage() . "\n");
    exit(1);
}
