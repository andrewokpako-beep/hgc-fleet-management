<?php

define('APP_NAME', 'Fleet Management System');

// Prefer an explicitly configured private directory. Local XAMPP installs can
// use the project secure/ folder (ignored by Git); retain legacy and private
// sibling fallbacks for existing installations and hosted deployments.
$fleetLegacySecureDir = 'C:/xampp/secure/fleet';
$fleetProjectSecureDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'secure';
$fleetPrivateSiblingDir = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'fleet-management-private';
$fleetOnRailway = getenv('RAILWAY_ENVIRONMENT') !== false || getenv('RAILWAY_PROJECT_ID') !== false;
$fleetDefaultSecureDir = !$fleetOnRailway && is_dir($fleetProjectSecureDir)
    ? $fleetProjectSecureDir
    : (is_dir($fleetLegacySecureDir) ? $fleetLegacySecureDir : $fleetPrivateSiblingDir);
$fleetSecureDir = getenv('FLEET_SECURE_DIR') ?: $fleetDefaultSecureDir;
define('GOOGLE_CREDENTIALS_FILE', getenv('FLEET_GOOGLE_CREDENTIALS_FILE') ?: rtrim($fleetSecureDir, '/\\') . DIRECTORY_SEPARATOR . 'google-service-account.json');

// Connection setup writes credentials beside the secure Google credential
// files, outside the public application directory. Existing installations
// continue to use the defaults below until that file is created.
$fleetRuntimeConfigFile = getenv('FLEET_RUNTIME_CONFIG_FILE') ?: dirname(GOOGLE_CREDENTIALS_FILE) . DIRECTORY_SEPARATOR . 'fleet-runtime.php';
$fleetRuntimeConfig = is_file($fleetRuntimeConfigFile) ? require $fleetRuntimeConfigFile : [];
if (!is_array($fleetRuntimeConfig)) $fleetRuntimeConfig = [];
define('DB_HOST', (string)(getenv('DB_HOST') ?: ($fleetRuntimeConfig['DB_HOST'] ?? 'localhost')));
define('DB_NAME', (string)(getenv('DB_NAME') ?: ($fleetRuntimeConfig['DB_NAME'] ?? 'fleet_management')));
define('DB_USER', (string)(getenv('DB_USER') ?: ($fleetRuntimeConfig['DB_USER'] ?? 'root')));
define('DB_PASS', (string)(getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($fleetRuntimeConfig['DB_PASS'] ?? '')));
define('DB_DRIVER', strtolower((string)(getenv('DB_DRIVER') ?: ($fleetRuntimeConfig['DB_DRIVER'] ?? 'mysql'))));
define('DB_PORT', (int)(getenv('DB_PORT') ?: ($fleetRuntimeConfig['DB_PORT'] ?? (DB_DRIVER === 'pgsql' ? 5432 : 3306))));
define('DB_SSLMODE', (string)(getenv('DB_SSLMODE') ?: ($fleetRuntimeConfig['DB_SSLMODE'] ?? (DB_DRIVER === 'pgsql' ? 'require' : ''))));

// Consolidated Trucks
define(
    'SHEET_CONSOLIDATED_ID',
    '1zB43VCc59TjxPVNdIIH3SFygjPNnVejH2oFB6WzKvcU'
);

// Ngwerere / 21 Miles Trucks
define(
    'SHEET_NGWERERE_21MILES_ID',
    '1bkJ2BxFxl7e0xm4KPv8vgA14N5kY1NWae58Sm085Tg8'
);

// Fleet certificate expiry register (write access is used only by the
// certificate approval sync; source spreadsheet connections remain read-only).
define(
    'SHEET_CERTIFICATE_REGISTER_ID',
    '1T3AfEdskuCcVRShzzTnfdBwZUj3xDxGWIL-BP28q3do'
);

date_default_timezone_set('Africa/Lusaka');
