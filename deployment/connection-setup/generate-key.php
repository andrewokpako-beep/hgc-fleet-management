<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../../config/config.php';
$path = getenv('FLEET_CONNECTION_SETUP_KEY_FILE') ?: dirname(__DIR__, 2) . '/config/connection-setup.key';
$keyDir = dirname($path);
if (!is_dir($keyDir) || !is_writable($keyDir)) { fwrite(STDERR, "The application's config folder must be writable.\n"); exit(1); }
$token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
if (file_put_contents($path, hash('sha256', $token), LOCK_EX) === false) { fwrite(STDERR, "Could not write setup-key file.\n"); exit(1); }
@chmod($path, 0600);
fwrite(STDOUT, "FleetDesk setup key (copy it now):\n" . $token . "\n\nEnter the key at /connection-setup.php. Upload this verifier file to the same config folder on production:\n" . $path . "\nThe file contains only a SHA-256 hash of the random key.\n");
