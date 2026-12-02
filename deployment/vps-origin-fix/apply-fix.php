<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = dirname(__DIR__, 2);
$target = $root.'/includes/certificate-auth.php';
if (!is_file($target) || !is_readable($target) || !is_writable($target)) {
    fwrite(STDERR, "Cannot read and write includes/certificate-auth.php. Run this installer from the FleetDesk deployment folder with suitable file permissions.\n");
    exit(1);
}

$source = file_get_contents($target);
if (!is_string($source)) {
    fwrite(STDERR, "Could not read includes/certificate-auth.php.\n");
    exit(1);
}

$include = "require_once __DIR__.'/../deployment/vps-origin-fix/same-origin-post.php';";
if (!str_contains($source, $include)) {
    $bootstrap = "require_once __DIR__.'/bootstrap.php';";
    $at = strpos($source, $bootstrap);
    if ($at === false) {
        fwrite(STDERR, "Expected bootstrap include not found; no changes were made.\n");
        exit(1);
    }
    $insertAt = $at + strlen($bootstrap);
    $source = substr($source, 0, $insertAt)."\n".$include.substr($source, $insertAt);
}

$tokens = token_get_all($source);
$offsets = [];
$offset = 0;
$tokenCount = count($tokens);
for ($i = 0; $i < $tokenCount; $i++) {
    $offsets[$i] = $offset;
    $token = $tokens[$i];
    $offset += strlen(is_array($token) ? $token[1] : $token);
}
$functionStart = null;
$functionEnd = null;
for ($i = 0; $i < $tokenCount; $i++) {
    $token = $tokens[$i];
    if (is_array($token) && $token[0] === T_FUNCTION) {
        $j = $i + 1;
        while ($j < $tokenCount && is_array($tokens[$j]) && in_array($tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) $j++;
        if ($j < $tokenCount && is_array($tokens[$j]) && $tokens[$j][0] === T_STRING && $tokens[$j][1] === 'fleet_cert_require_same_origin_post') {
            $functionStart = $offsets[$i];
            $depth = 0;
            $opened = false;
            for ($k = $j + 1; $k < $tokenCount; $k++) {
                $part = $tokens[$k];
                $partText = is_array($part) ? $part[1] : $part;
                if ($partText === '{') { $depth++; $opened = true; }
                elseif ($partText === '}' && $opened && --$depth === 0) {
                    $functionEnd = $offsets[$k] + strlen($partText);
                    break 2;
                }
            }
        }
    }
}

if ($functionStart === null || $functionEnd === null) {
    fwrite(STDERR, "Could not locate the same-origin function safely; no changes were made.\n");
    exit(1);
}

$replacement = "function fleet_cert_require_same_origin_post(): void\n{\n    if (!fleet_cert_same_origin_post_allowed()) {\n        json_response(['ok'=>false,'message'=>'Request was not accepted. Open the page from this FleetDesk site.'],405);\n    }\n}";
$source = substr_replace($source, $replacement, $functionStart, $functionEnd - $functionStart);
$backup = $target.'.bak-origin-fix-'.date('Ymd-His');
if (!copy($target, $backup)) {
    fwrite(STDERR, "Could not create backup at {$backup}; no changes were made.\n");
    exit(1);
}
if (file_put_contents($target, $source, LOCK_EX) === false) {
    fwrite(STDERR, "Could not update includes/certificate-auth.php. Restore from {$backup} if needed.\n");
    exit(1);
}

echo "Origin validation updated. Backup created: {$backup}\n";
echo "Allowed browser origin: ".(getenv('FLEET_PUBLIC_ORIGIN') ?: 'https://princeserver.tail51bb0d.ts.net:10000')."\n";
